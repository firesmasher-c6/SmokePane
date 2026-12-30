import React, { useEffect, useRef, useState } from 'react';

const DEVICON = 'https://cdn.jsdelivr.net/gh/devicons/devicon@v2.16.0/icons';

// First match wins, tested against the image tag and label, so "javascript" is handled before "java".
const RUNTIMES: [RegExp, string][] = [
    [/node|javascript/, 'nodejs'],
    [/java|temurin|corretto|graalvm|openjdk|zulu/, 'java'],
    [/dotnet|\.net|csharp|c#|aspnet/, 'csharp'],
    [/python/, 'python'],
    [/(^|[^a-z])(go|golang)([^a-z]|$)/, 'go'],
    [/rust/, 'rust'],
    [/(^|[^a-z])bun([^a-z]|$)/, 'bun'],
    [/deno/, 'denojs'],
    [/elixir/, 'elixir'],
    [/erlang/, 'erlang'],
    [/dart/, 'dart'],
    [/(^|[^a-z])lua/, 'lua'],
    [/php/, 'php'],
    [/ruby/, 'ruby'],
    [/mongo/, 'mongodb'],
    [/postgres/, 'postgresql'],
    [/redis/, 'redis'],
    [/mariadb/, 'mariadb'],
    [/debian/, 'debian'],
    [/ubuntu/, 'ubuntu'],
    [/alpine/, 'alpinelinux'],
];

const Logo = ({ label, image }: { label: string; image: string }) => {
    // The last path segment carries the runtime (yolks:java_21); the registry and owner do not.
    const text = `${image.split('/').pop()} ${label}`.toLowerCase();
    const name = RUNTIMES.find(([match]) => match.test(text))?.[1];
    const [failed, setFailed] = useState('');

    return (
        <span className={'di-logo'} aria-hidden>
            {name && failed !== name ? (
                <img src={`${DEVICON}/${name}/${name}-original.svg`} alt={''} onError={() => setFailed(name)} />
            ) : (
                label.charAt(0).toUpperCase()
            )}
        </span>
    );
};

interface Props {
    images: Record<string, string>;
    value: string;
    busy: boolean;
    onChange: (image: string) => void;
}

export default ({ images, value, busy, onChange }: Props) => {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);
    const labels = Object.keys(images);
    const current = labels.find((l) => images[l].toLowerCase() === value.toLowerCase()) || value;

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
                aria-busy={busy}
                aria-label={`Docker image: ${current}`}
                disabled={busy}
                onClick={() => setOpen((o) => !o)}
            >
                <Logo label={current} image={value} />
                <span className={'di-name'}>{current}</span>
                <span className={'di-chevron'} aria-hidden />
            </button>
            {open && (
                <div role={'listbox'} aria-label={'Docker image'} className={'di-list'}>
                    {labels.map((label) => (
                        <button
                            key={label}
                            type={'button'}
                            role={'option'}
                            aria-selected={label === current}
                            className={'di-option'}
                            onClick={() => {
                                close();
                                if (label !== current) onChange(images[label]);
                            }}
                        >
                            <Logo label={label} image={images[label]} />
                            <span className={'di-name'}>{label}</span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
};
