import React, { useEffect, useMemo, useRef, useState } from 'react';
import { useHistory } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import getServers from '@/api/getServers';
import { Server } from '@/api/server/getServer';
import { Folder, History, Key, LayoutGrid, Search, Shield, Terminal, User } from '@/components/smokepane/Icons';

interface Item {
    label: string;
    hint: string;
    icon: typeof User;
    to: string;
}

export default ({ onClose }: { onClose: () => void }) => {
    const history = useHistory();
    const admin = useStoreState((state: ApplicationStore) => state.user.data!.rootAdmin);
    const [query, setQuery] = useState('');
    const [servers, setServers] = useState<Server[]>([]);
    const [index, setIndex] = useState(0);
    const dialog = useRef<HTMLDialogElement>(null);
    const list = useRef<HTMLDivElement>(null);

    useEffect(() => {
        dialog.current?.showModal();
    }, []);

    useEffect(() => {
        let live = true;
        const timer = setTimeout(() => {
            getServers({ query: query.trim() || undefined, type: admin && query.trim() ? 'admin-all' : undefined })
                .then((r) => live && setServers(r.items.slice(0, 8)))
                .catch(() => undefined);
        }, 200);
        return () => {
            live = false;
            clearTimeout(timer);
        };
    }, [query]);

    const items = useMemo(() => {
        const needle = query.trim().toLowerCase();
        const pages: Item[] = [
            { label: 'Dashboard', hint: 'Page', icon: LayoutGrid, to: '/' },
            { label: 'Account', hint: 'Page', icon: User, to: '/account' },
            { label: 'API Credentials', hint: 'Page', icon: Key, to: '/account/api' },
            { label: 'SSH Keys', hint: 'Page', icon: Terminal, to: '/account/ssh' },
            { label: 'Activity', hint: 'Page', icon: History, to: '/account/activity' },
            ...(admin ? [{ label: 'Admin', hint: 'Page', icon: Shield, to: '/admin' }] : []),
        ];
        const found: Item[] = [];
        servers.forEach((s) =>
            found.push(
                { label: `${s.name}: Console`, hint: s.node, icon: Terminal, to: `/server/${s.id}` },
                { label: `${s.name}: Files`, hint: s.node, icon: Folder, to: `/server/${s.id}/files` }
            )
        );
        // The server search also matches UUIDs and addresses, so its results are not filtered again.
        return [...pages.filter((i) => i.label.toLowerCase().includes(needle)), ...found];
    }, [servers, query]);

    useEffect(() => setIndex(0), [query, servers]);
    useEffect(() => {
        list.current?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
    }, [index]);

    const go = (item?: Item) => {
        if (!item) return;
        onClose();
        if (item.to === '/admin') window.location.href = item.to;
        else history.push(item.to);
    };

    return (
        <dialog
            ref={dialog}
            onClose={onClose}
            onClick={(e) => e.target === dialog.current && onClose()}
            className={'!mt-[12vh] !w-[min(36rem,calc(100vw-2rem))] !p-0'}
            aria-label={'Search'}
        >
            <div className={'flex items-center gap-3 border-b border-white/[0.08] px-4'}>
                <Search size={18} className={'text-mute'} />
                <input
                    autoFocus
                    role={'combobox'}
                    aria-label={'Search servers and pages'}
                    aria-expanded
                    aria-autocomplete={'list'}
                    aria-controls={'sp-palette-list'}
                    aria-activedescendant={items[index] ? `sp-palette-${index}` : undefined}
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder={'Search servers and pages…'}
                    className={'!min-h-[3.5rem] !border-0 !bg-transparent !px-0 !shadow-none'}
                    onKeyDown={(e) => {
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            setIndex((i) => Math.max(0, Math.min(items.length - 1, i + 1)));
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            setIndex((i) => Math.max(0, i - 1));
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            go(items[index]);
                        }
                    }}
                />
                <kbd className={'kbd'}>Esc</kbd>
            </div>
            <div ref={list} id={'sp-palette-list'} aria-label={'Results'} role={'listbox'} className={'max-h-[50vh] overflow-y-auto p-2'}>
                {!items.length && <p className={'px-3 py-8 text-center text-sm text-mute'}>Nothing matches “{query}”.</p>}
                {items.map((item, n) => (
                    <button
                        key={item.to}
                        type={'button'}
                        role={'option'}
                        id={`sp-palette-${n}`}
                        tabIndex={-1}
                        aria-selected={n === index}
                        className={'palette-row'}
                        onMouseMove={() => setIndex(n)}
                        onClick={() => go(item)}
                    >
                        <item.icon size={16} className={'shrink-0 text-mute'} />
                        <span className={'min-w-0 flex-1 truncate'}>{item.label}</span>
                        <span className={'text-xs text-mute'}>{item.hint}</span>
                    </button>
                ))}
            </div>
        </dialog>
    );
};
