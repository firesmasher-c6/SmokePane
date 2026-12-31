import React, { useEffect, useState } from 'react';

export interface MenuItem {
    key: string;
    label?: string;
    icon?: string;
    url?: string;
    hidden?: boolean;
}
export interface MenuGroup {
    label: string;
    items: MenuItem[];
}
export interface FooterLink {
    label: string;
    url: string;
    icon?: string;
    style?: 'button';
    color?: string;
}
interface Menu {
    sidebars: { dashboard?: MenuGroup[]; server?: MenuGroup[] };
    footer: { text: string; account: boolean; links: FooterLink[] };
    icons: Record<string, string>;
}

const fallback: Menu = { sidebars: {}, footer: { text: '© {year} {name}', account: true, links: [] }, icons: {} };
let cached: Menu | undefined;

export const useMenu = () => {
    const [menu, setMenu] = useState(cached || fallback);
    useEffect(() => {
        fetch('/smokepane/menu.json', { cache: 'no-store' })
            .then((r) => (r.ok ? r.json() : {}))
            .then((saved) => setMenu((cached = { ...fallback, ...saved })))
            .catch(() => undefined);
    }, []);
    return menu;
};

/** The saved layout, plus any built-in item it does not know about yet. */
export const arrange = (defaults: [string, string[]][], saved?: MenuGroup[]): MenuGroup[] => {
    const base = defaults.map(([label, keys]) => ({ label, items: keys.map((key): MenuItem => ({ key })) }));
    if (!saved?.length) return base;
    const known = new Set(saved.reduce<string[]>((all, g) => all.concat(g.items.map((i) => i.key)), []));
    const out = saved.map((g) => ({ label: g.label, items: [...g.items] }));
    base.forEach((group) => {
        const missing = group.items.filter((i) => !known.has(i.key));
        if (missing.length) (out.find((g) => g.label === group.label) || out[out.length - 1]).items.push(...missing);
    });
    return out;
};

export const MenuIcon = ({ path }: { path: string }) => (
    <svg viewBox={'0 0 24 24'} width={17} height={17} fill={'none'} stroke={'currentColor'} strokeWidth={2} strokeLinecap={'round'} strokeLinejoin={'round'} aria-hidden>
        <path d={path} />
    </svg>
);

export const textOn = (hex: string) => {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
    return 0.299 * r + 0.587 * g + 0.114 * b > 150 ? '#09090b' : '#ffffff';
};

export const MenuLink = ({ item, menu, collapsed }: { item: MenuItem; menu: Menu; collapsed: boolean }) => (
    <a
        href={item.url}
        className={'side-link'}
        title={collapsed ? item.label : undefined}
        {...(item.url?.startsWith('/') ? {} : { target: '_blank', rel: 'noreferrer' })}
    >
        <MenuIcon path={menu.icons[item.icon || 'link'] || ''} /> <span className={'side-text min-w-0 truncate'}>{item.label}</span>
    </a>
);
