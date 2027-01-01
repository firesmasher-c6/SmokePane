import React, { useEffect, useState } from 'react';
import { useLocation } from 'react-router-dom';
import http from '@/api/http';
import { X } from '@/components/smokepane/Icons';
import Markdown from '@/components/smokepane/Markdown';

interface Item {
    id: string;
    key: string;
    title: string;
    message: string;
    type: 'info' | 'success' | 'warning' | 'danger' | 'custom';
    color: string;
    button: string;
    mode: 'forever' | 'snooze' | 'session' | 'sticky';
    link: string;
}

const closedInTab = (key: string) => {
    try {
        return sessionStorage.getItem(`smokepane:closed:${key}`) === '1';
    } catch {
        return false;
    }
};

export default () => {
    const { pathname } = useLocation();
    const [items, setItems] = useState<Item[]>([]);
    const server = pathname.match(/^\/server\/([^/]+)/)?.[1];

    useEffect(() => {
        http.get('/api/client/smokepane/announcements', { params: { server } })
            .then(({ data }) => setItems(data.data.filter((a: Item) => !(a.mode === 'session' && closedInTab(a.key)))))
            .catch(() => undefined);
    }, [pathname]);

    const close = (a: Item) => {
        setItems((all) => all.filter((i) => i.id !== a.id));
        if (a.mode === 'session') {
            try {
                sessionStorage.setItem(`smokepane:closed:${a.key}`, '1');
            } catch {
                /* storage unavailable */
            }
        } else {
            http.post(`/api/client/smokepane/announcements/${a.id}/dismiss`).catch(() => undefined);
        }
    };

    if (!items.length) return null;

    return (
        <div className={'announcements'}>
            {items.map((a) => (
                <div key={a.id} className={'announcement'} data-type={a.type} style={a.color ? ({ '--ann': a.color } as React.CSSProperties) : undefined}>
                    <div className={'min-w-0 flex-1'}>
                        <p className={'font-semibold'}>{a.title}</p>
                        <Markdown source={a.message} />
                        {a.link && (
                            <a href={a.link} target={'_blank'} rel={'noreferrer'} className={'text-sm underline'}>
                                {a.button || 'Read more'}
                            </a>
                        )}
                    </div>
                    {a.mode !== 'sticky' && (
                        <button type={'button'} className={'btn btn-ghost !min-h-9 !px-2'} aria-label={`Dismiss ${a.title}`} onClick={() => close(a)}>
                            <X size={18} />
                        </button>
                    )}
                </div>
            ))}
        </div>
    );
};
