import React, { createRef } from 'react';
import { createPortal } from 'react-dom';

interface Props {
    children: React.ReactNode;
    renderToggle: (onClick: (e: React.MouseEvent<any, MouseEvent>) => void) => React.ReactChild;
}

export const DropdownButtonRow = ({ danger, ...props }: React.ButtonHTMLAttributes<HTMLButtonElement> & { danger?: boolean }) => (
    <button type={'button'} role={'menuitem'} data-danger={danger || undefined} {...props} />
);

// Remembers where the last right click happened, because callers only pass the x coordinate.
const pointer = { y: 0, context: false };
document.addEventListener('contextmenu', (e) => Object.assign(pointer, { y: e.clientY, context: true }), true);
document.addEventListener('pointerdown', (e) => e.button !== 2 && (pointer.context = false), true);

interface State {
    x: number;
    y: number;
    context: boolean;
    visible: boolean;
}

class DropdownMenu extends React.PureComponent<Props, State> {
    root = createRef<HTMLDivElement>();
    menu = createRef<HTMLDivElement>();

    state: State = { x: 0, y: 0, context: false, visible: false };

    componentDidUpdate(_: Readonly<Props>, prev: Readonly<State>) {
        const { visible, x, y, context } = this.state;
        if (!visible) {
            if (prev.visible) this.unlisten();
            return;
        }

        const menu = this.menu.current;
        if (!menu) return;

        const { offsetWidth: w, offsetHeight: h } = menu;
        const left = context ? x : x - w;
        const top = y + h + 8 > window.innerHeight ? y - h : y + (context ? 0 : 4);
        menu.style.left = `${Math.max(8, Math.min(left, window.innerWidth - w - 8))}px`;
        menu.style.top = `${Math.max(8, top)}px`;
        menu.style.visibility = 'visible';

        if (!prev.visible) {
            document.addEventListener('pointerdown', this.away, true);
            document.addEventListener('keydown', this.key);
            window.addEventListener('scroll', this.scrolled, true);
            window.addEventListener('resize', this.close);
        }
        menu.focus({ preventScroll: true });
    }

    componentWillUnmount() {
        this.unlisten();
    }

    unlisten() {
        document.removeEventListener('pointerdown', this.away, true);
        document.removeEventListener('keydown', this.key);
        window.removeEventListener('scroll', this.scrolled, true);
        window.removeEventListener('resize', this.close);
    }

    close = () => this.setState({ visible: false });

    away = (e: Event) => {
        const target = e.target as Node;
        const onToggle = (e as PointerEvent).button !== 2 && this.root.current?.contains(target);
        if (!onToggle && !this.menu.current?.contains(target)) this.close();
    };

    scrolled = (e: Event) => !this.menu.current?.contains(e.target as Node) && this.close();

    key = (e: KeyboardEvent) => {
        if (e.key === 'Escape' || e.key === 'Tab') return this.close();
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        e.preventDefault();
        const all = Array.from(this.menu.current?.querySelectorAll<HTMLElement>('button:not(:disabled)') || []);
        const at = all.indexOf(document.activeElement as HTMLElement);
        const next = at < 0 ? (e.key === 'ArrowDown' ? 0 : all.length - 1) : at + (e.key === 'ArrowDown' ? 1 : -1);
        all[(next + all.length) % all.length]?.focus();
    };

    triggerMenu = (x: number, y: number = pointer.y, context: boolean = pointer.context) =>
        this.setState((s) => ({ x, y, context, visible: context || !s.visible }));

    onClickHandler = (e: React.MouseEvent<any, MouseEvent>) => {
        e.preventDefault();
        e.stopPropagation();
        const rect = e.currentTarget.getBoundingClientRect();
        this.triggerMenu(e.clientX || rect.right, rect.bottom, false);
    };

    render() {
        return (
            <div ref={this.root}>
                {this.props.renderToggle(this.onClickHandler)}
                {this.state.visible &&
                    createPortal(
                        <div
                            ref={this.menu}
                            role={'menu'}
                            tabIndex={-1}
                            className={'ctx'}
                            style={{ visibility: 'hidden', left: 0, top: 0 }}
                            onClick={(e) => {
                                e.stopPropagation();
                                this.close();
                            }}
                            onContextMenu={(e) => {
                                e.preventDefault();
                                e.stopPropagation();
                            }}
                        >
                            {this.props.children}
                        </div>,
                        document.body
                    )}
            </div>
        );
    }
}

export default DropdownMenu;
