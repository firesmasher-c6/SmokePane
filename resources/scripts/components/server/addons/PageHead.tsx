import React from 'react';
import * as I from '@/components/smokepane/Icons';

type IconName = keyof typeof I;

export const PageHead = ({ icon, title, sub, children }: { icon: IconName; title: string; sub: React.ReactNode; children?: React.ReactNode }) => {
    const Icon = I[icon];
    return (
        <header className={'sp-head'}>
            <span className={'sp-tile'}>
                <Icon size={22} />
            </span>
            <div className={'min-w-0 flex-1'}>
                <h2 className={'break-all'}>{title}</h2>
                <p className={'text-sm text-mute'}>{sub}</p>
            </div>
            {children}
        </header>
    );
};

export const Blank = ({ icon, children }: { icon: IconName; children: React.ReactNode }) => {
    const Icon = I[icon];
    return (
        <div className={'sp-blank'}>
            <Icon size={32} />
            <p>{children}</p>
        </div>
    );
};

export const SearchBox = ({ value, label, onChange }: { value: string; label: string; onChange: (v: string) => void }) => (
    <div className={'sp-search'}>
        <I.Search />
        <input type={'search'} value={value} placeholder={label} aria-label={label} onChange={(e) => onChange(e.target.value)} />
    </div>
);
