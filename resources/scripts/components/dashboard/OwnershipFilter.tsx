import React, { useEffect, useRef, useState } from 'react';
import { Check, Filter, Server, Users } from '@/components/smokepane/Icons';

export type Ownership = 'all' | 'own' | 'shared';

const OPTIONS = [
    { value: 'all', label: 'All servers', Icon: Filter },
    { value: 'own', label: 'My servers', Icon: Server },
    { value: 'shared', label: 'Shared with me', Icon: Users },
] as const;

interface Props {
    value: Ownership;
    counts: Record<Ownership, number>;
    onChange: (value: Ownership) => void;
}

export default ({ value, counts, onChange }: Props) => {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);
    const trigger = useRef<HTMLButtonElement>(null);
    const current = OPTIONS.find((o) => o.value === value) || OPTIONS[0];
    const items = () => Array.from(root.current?.querySelectorAll<HTMLButtonElement>('[role="menuitemradio"]') || []);

    useEffect(() => {
        if (!open) return;
        (items().find((el) => el.getAttribute('aria-checked') === 'true') || items()[0])?.focus();
        const outside = (e: Event) => !root.current?.contains(e.target as Node) && setOpen(false);
        document.addEventListener('pointerdown', outside);
        document.addEventListener('focusin', outside);
        return () => {
            document.removeEventListener('pointerdown', outside);
            document.removeEventListener('focusin', outside);
        };
    }, [open]);

    const close = () => {
        setOpen(false);
        trigger.current?.focus();
    };

    const onKeyDown = (e: React.KeyboardEvent) => {
        if (!open) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            return close();
        }
        const list = items();
        const index = list.indexOf(document.activeElement as HTMLButtonElement);
        const next = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: list.length - 1 }[e.key];
        if (next === undefined) return;
        e.preventDefault();
        list[(next + list.length) % list.length]?.focus();
    };

    return (
        <div ref={root} className={'relative z-30'} onKeyDown={onKeyDown}>
            <button
                ref={trigger}
                type={'button'}
                className={'btn btn-ghost btn-sm !min-h-10 border border-white/[0.1] ' + (value !== 'all' ? '!bg-white/[0.12] !text-bone' : '')}
                aria-haspopup={'menu'}
                aria-expanded={open}
                aria-label={`Show: ${current.label}`}
                title={`Show: ${current.label}`}
                onClick={() => setOpen((o) => !o)}
            >
                <current.Icon size={15} />
            </button>
            {open && (
                <div role={'menu'} aria-label={'Servers to show'} className={'sp-owner-menu animate-fade'}>
                    {OPTIONS.map(({ value: option, label, Icon }) => (
                        <button
                            key={option}
                            type={'button'}
                            role={'menuitemradio'}
                            aria-checked={value === option}
                            onClick={() => {
                                onChange(option);
                                close();
                            }}
                        >
                            <Icon size={15} />
                            <span>{label}</span>
                            <small>{counts[option]}</small>
                            <Check size={14} className={value === option ? '' : 'invisible'} />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
};
