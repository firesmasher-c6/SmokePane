import React, { useEffect, useRef, useState } from 'react';

interface Egg {
    id: number;
    name: string;
    images: string[];
}

// Each egg lists several image addresses, best first; a missing one falls through to the next, then to a letter.
const Logo = ({ egg }: { egg: Egg }) => {
    const [index, setIndex] = useState(0);

    return (
        <span className={'di-logo'} aria-hidden>
            {index < egg.images.length ? (
                <img src={egg.images[index]} alt={''} onError={() => setIndex(index + 1)} />
            ) : (
                egg.name.charAt(0).toUpperCase()
            )}
        </span>
    );
};

interface Props {
    eggs: Egg[];
    value: number;
    current: number;
    disabled: boolean;
    onChange: (id: number) => void;
}

export default ({ eggs, value, current, disabled, onChange }: Props) => {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);
    const picked = eggs.find((e) => e.id === value) || eggs[0];
    const label = (egg: Egg) => (egg.id === current ? `${egg.name} (current)` : egg.name);

    const close = () => {
        setOpen(false);
        root.current?.querySelector('button')?.focus();
    };

    useEffect(() => {
        if (!open) return;
        root.current?.querySelector<HTMLButtonElement>('[aria-selected="true"]')?.focus();
        const away = (e: MouseEvent) => !root.current?.contains(e.target as Node) && setOpen(false);
        document.addEventListener('mousedown', away);
        return () => document.removeEventListener('mousedown', away);
    }, [open]);

    const key = (e: React.KeyboardEvent) => {
        if (!open) return;
        const options = Array.from(root.current!.querySelectorAll<HTMLButtonElement>('[role="option"]'));
        const i = options.indexOf(document.activeElement as HTMLButtonElement);
        if (e.key === 'Escape') close();
        else if (e.key === 'Tab') return setOpen(false);
        else if (e.key === 'ArrowDown') options[Math.min(options.length - 1, i + 1)]?.focus();
        else if (e.key === 'ArrowUp') options[Math.max(0, i - 1)]?.focus();
        else if (e.key === 'Home') options[0]?.focus();
        else if (e.key === 'End') options[options.length - 1]?.focus();
        else return;
        e.preventDefault();
    };

    return (
        <div ref={root} className={'di-pick'} onKeyDown={key}>
            <button
                type={'button'}
                className={'di-trigger'}
                aria-haspopup={'listbox'}
                aria-expanded={open}
                aria-label={`Server egg: ${label(picked)}`}
                disabled={disabled}
                onClick={() => setOpen((o) => !o)}
            >
                <Logo key={picked.id} egg={picked} />
                <span className={'di-name'}>{label(picked)}</span>
                <span className={'di-chevron'} aria-hidden />
            </button>
            {open && (
                <div role={'listbox'} aria-label={'Server egg'} className={'di-list'}>
                    {eggs.map((egg) => (
                        <button
                            key={egg.id}
                            type={'button'}
                            role={'option'}
                            aria-selected={egg.id === picked.id}
                            className={'di-option'}
                            onClick={() => {
                                close();
                                onChange(egg.id);
                            }}
                        >
                            <Logo egg={egg} />
                            <span className={'di-name'}>{label(egg)}</span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
};
