import Announcements from '@/components/smokepane/Announcements';
import BrandLogo from '@/components/smokepane/BrandLogo';
import React, { useEffect, useRef, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import http from '@/api/http';
import CommandPalette from '@/components/smokepane/CommandPalette';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import dialog from '@/components/smokepane/dialog';
import { useMenu, MenuIcon, textOn } from '@/components/smokepane/menu';
import { LogOut, Menu, PanelClose, PanelOpen, Search, X } from '@/components/smokepane/Icons';

// The company name set in Admin → Settings.
const useCompanyName = () => useStoreState((state: ApplicationStore) => state.settings.data?.name || 'Pterodactyl');

export const Brand = () => {
    const name = useCompanyName();

    return (
        <Link to={'/'} className={'flex items-center gap-2.5 no-underline'}>
            <BrandLogo size={28} />
            <span className={'brand-text font-display text-lg font-bold tracking-tight'}>{name}</span>
        </Link>
    );
};

const read = () => {
    try {
        return localStorage.getItem('smokepane:sidebar') === 'collapsed';
    } catch {
        return false;
    }
};

export default ({ nav, children }: { nav: (collapsed: boolean) => React.ReactNode; children: React.ReactNode }) => {
    const user = useStoreState((state: ApplicationStore) => state.user.data!);
    const name = useCompanyName();
    const { pathname } = useLocation();
    const menuData = useMenu();
    const { footer } = menuData;
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState(false);
    const [leaving, setLeaving] = useState(false);
    const [collapsed, setCollapsed] = useState(read);

    const drawer = useRef<HTMLElement>(null);

    useEffect(() => {
        if (!open) return;
        const opener = document.activeElement as HTMLElement | null;
        const focusable = () =>
            Array.from(drawer.current?.querySelectorAll<HTMLElement>('a[href], button:not(:disabled), input') || []).filter(
                (el) => el.offsetParent !== null
            );
        // Waits for the drawer to become visible before moving focus into it.
        const timer = setTimeout(() => focusable()[0]?.focus(), 50);
        const key = (e: KeyboardEvent) => {
            // Dialogs opened above the drawer handle their own keys.
            if (document.querySelector('dialog[open]')) return;
            if (e.key === 'Escape') return setOpen(false);
            if (e.key !== 'Tab') return;
            const all = focusable();
            const edge = e.shiftKey ? all[0] : all[all.length - 1];
            if (all.length && (document.activeElement === edge || !drawer.current?.contains(document.activeElement))) {
                e.preventDefault();
                all[e.shiftKey ? all.length - 1 : 0].focus();
            }
        };
        document.addEventListener('keydown', key);
        return () => {
            clearTimeout(timer);
            document.removeEventListener('keydown', key);
            opener?.focus();
        };
    }, [open]);

    const toggle = () =>
        setCollapsed((c) => {
            try {
                localStorage.setItem('smokepane:sidebar', c ? 'expanded' : 'collapsed');
            } catch {
                /* storage unavailable */
            }
            return !c;
        });

    useEffect(() => {
        const key = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setOpen(false);
            if (!(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey) return;
            // Leave editor and terminal shortcuts alone.
            if ((e.target as HTMLElement).closest?.('.CodeMirror, .xterm, input, textarea')) return;
            if (e.key.toLowerCase() === 'b') {
                e.preventDefault();
                toggle();
            } else if (e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setSearch(true);
            }
        };
        document.addEventListener('keydown', key);
        return () => document.removeEventListener('keydown', key);
    }, []);

    useEffect(() => setOpen(false), [pathname]);

    const logout = async () => {
        if (!(await dialog({ title: 'Do you want to log out?', confirm: 'Log out', danger: true }))) return;
        setLeaving(true);
        http.post('/auth/logout').finally(() => {
            window.location.href = '/';
        });
    };

    return (
        <>
        {/* Kept outside the grid: these render wrapper elements that would take a grid cell. */}
        <SpinnerOverlay visible={leaving} fixed />
        {search && <CommandPalette onClose={() => setSearch(false)} />}
        <div className={'app-shell'} data-collapsed={collapsed}>
            <div className={'mobile-bar'}>
                <button type={'button'} className={'btn btn-ghost !min-h-10 !px-2.5'} aria-label={'Open menu'} aria-expanded={open} onClick={() => setOpen(true)}>
                    <Menu size={20} />
                </button>
                <Brand />
            </div>
            {open && <div className={'sidebar-scrim'} aria-hidden onClick={() => setOpen(false)} />}
            <aside ref={drawer} className={'sidebar'} data-open={open} data-collapsed={collapsed}>
                <div className={'side-top flex items-center justify-between px-2'}>
                    <Brand />
                    <button type={'button'} className={'btn btn-ghost !min-h-9 !px-2 lg:hidden'} aria-label={'Close menu'} onClick={() => setOpen(false)}>
                        <X size={18} />
                    </button>
                    <button
                        type={'button'}
                        className={'side-toggle btn btn-ghost !min-h-9 !px-2'}
                        aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                        title={(collapsed ? 'Expand' : 'Collapse') + ' sidebar (Ctrl+B)'}
                        onClick={toggle}
                    >
                        {collapsed ? <PanelOpen size={18} /> : <PanelClose size={18} />}
                    </button>
                </div>
                <div className={'mt-4 px-1'}>
                    <button type={'button'} className={'palette-btn w-full'} onClick={() => setSearch(true)}>
                        <Search size={16} />
                        <span className={'side-text min-w-0 flex-1 truncate text-left'}>Search</span>
                        <kbd className={'kbd side-text ml-auto'}>Ctrl K</kbd>
                    </button>
                </div>
                {nav(collapsed)}
                <div className={'side-foot mt-2 flex items-center gap-3 border-t border-white/[0.08] px-2 pt-3'}>
                    <Link to={'/account'} title={'Account'} className={'flex min-w-0 flex-1 items-center gap-3 text-bone no-underline'}>
                        <span aria-hidden className={'relative flex h-[34px] w-[34px] shrink-0 items-center justify-center overflow-hidden rounded-full bg-bone text-xs font-bold text-night'}>
                            {user.username.charAt(0).toUpperCase()}
                            <img
                                src={'/api/client/smokepane/avatar'}
                                alt={''}
                                className={'absolute inset-0 h-full w-full'}
                                onError={(e) => (e.currentTarget.style.display = 'none')}
                            />
                        </span>
                        <span className={'side-user min-w-0 flex-1'}>
                            <span className={'block truncate text-sm font-medium'}>{user.username}</span>
                            <span className={'block text-xs text-mute'}>{user.rootAdmin ? 'Administrator' : 'Member'}</span>
                        </span>
                    </Link>
                    <button type={'button'} className={'btn btn-ghost !min-h-9 !px-2'} aria-label={'Sign out'} onClick={logout}>
                        <LogOut size={17} />
                    </button>
                </div>
            </aside>
            <div className={'flex min-w-0 flex-col lg:min-h-screen'}>
                <main className={'app-main flex-1'}>
                    <Announcements />
                    {children}
                </main>
                <footer className={'app-footer'}>
                    <span>{footer.text.split('{year}').join(String(new Date().getFullYear())).split('{name}').join(name || '')}</span>
                    {footer.links.map((l) => (
                        <a
                            key={l.label + l.url}
                            href={l.url}
                            className={l.style === 'button' ? 'foot-btn' : undefined}
                            style={l.style === 'button' && l.color ? { background: l.color, color: textOn(l.color) } : undefined}
                            {...(l.url.startsWith('/') ? {} : { target: '_blank', rel: 'noreferrer' })}
                        >
                            {l.icon && menuData.icons[l.icon] && (
                                <span className={'mr-1.5 inline-flex'}>
                                    <MenuIcon path={menuData.icons[l.icon]} />
                                </span>
                            )}
                            {l.label}
                        </a>
                    ))}
                    {footer.account && <Link to={'/account'}>Account</Link>}
                </footer>
            </div>
        </div>
        </>
    );
};
