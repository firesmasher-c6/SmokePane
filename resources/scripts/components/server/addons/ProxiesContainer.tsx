import React, { useEffect, useRef, useState } from 'react';
import http from '@/api/http';
import ask from '@/components/smokepane/dialog';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import EmptyState from '@/components/smokepane/EmptyState';
import { Sitemap, X } from '@/components/smokepane/Icons';
import { explain } from './lib';

interface State {
    available: boolean;
    limit: number;
    zones: string[];
    tunnels: boolean;
    targets: Record<string, string>;
    data: { id: number; domain: string; target: string; ssl: string; renewing?: boolean; ttl?: number; remaining?: number; uptime?: number }[];
}

const SSL: Record<string, string> = { none: 'None', letsencrypt: 'Let’s Encrypt', custom: 'Custom', tunnel: 'Cloudflare' };

const clock = (s: number) => [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map((n) => String(n).padStart(2, '0')).join(':');

const Uptime = ({ seconds }: { seconds: number }) => {
    const [up, setUp] = useState(seconds);

    useEffect(() => {
        const start = Date.now() - seconds * 1000;
        const tick = () => setUp(Math.round((Date.now() - start) / 1000));
        tick();
        const timer = setInterval(tick, 1000);

        return () => clearInterval(timer);
    }, [seconds]);

    return <p className={'mt-1 text-xs tabular-nums text-mute'}>Up {clock(up)}</p>;
};

const Expiry = ({ ttl, remaining }: { ttl: number; remaining: number }) => {
    const [left, setLeft] = useState(remaining);

    useEffect(() => {
        const end = Date.now() + remaining * 1000;
        const tick = () => setLeft(Math.max(0, Math.round((end - Date.now()) / 1000)));
        tick();
        const timer = setInterval(tick, 1000);

        return () => clearInterval(timer);
    }, [remaining]);

    return (
        <div className={'mt-2 max-w-sm'}>
            <div role={'progressbar'} aria-label={'Time until renewal'} aria-valuemin={0} aria-valuemax={ttl} aria-valuenow={left} className={'h-1.5 overflow-hidden rounded-full bg-white/10'}>
                <div className={'h-full rounded-full bg-green-500'} style={{ width: `${Math.min(100, (left / ttl) * 100)}%` }} />
            </div>
            <p className={'mt-1 text-xs tabular-nums text-mute'}>{left ? `New link in ${clock(left)}` : 'Renewing…'}</p>
        </div>
    );
};

const Form = ({ state, url, done, close }: { state: State; url: string; done: (s: State) => void; close: () => void }) => {
    const ref = useRef<HTMLDialogElement>(null);
    const [form, setForm] = useState({ domain: '', allocation: Object.keys(state.targets)[0] || '', ssl: state.tunnels ? 'tunnel' : 'none', cert: '', key: '' });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const set = (name: string) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) =>
        setForm({ ...form, [name]: e.target.value });

    useEffect(() => {
        ref.current?.showModal();
    }, []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        http.post(url, { ...form, allocation: Number(form.allocation) }, { timeout: 200000 })
            .then(({ data }) => {
                done(data);
                close();
            })
            .catch((err) => {
                setError(explain(err));
                setBusy(false);
            });
    };

    return (
        <dialog ref={ref} className={'install-modal'} aria-labelledby={'proxy-title'} onCancel={(e) => (e.preventDefault(), !busy && close())}>
            <div className={'flex items-start justify-between gap-3'}>
                <h2 id={'proxy-title'}>Create proxy</h2>
                <button type={'button'} className={'btn btn-ghost btn-sm !px-2'} aria-label={'Close'} disabled={busy} onClick={close}>
                    <X />
                </button>
            </div>
            <form className={'mt-4 space-y-4'} onSubmit={submit}>
                {state.tunnels && (
                    <p className={'text-sm text-mute'}>You get a random address. It changes after restarts and is for testing only.</p>
                )}
                {form.ssl !== 'tunnel' && (
                    <>
                <label className={'block'}>
                    Domain
                    <input required value={form.domain} onChange={set('domain')} placeholder={'map.example.com'} disabled={busy} />
                    {!!state.zones.length && <small className={'text-mute'}>Or pick a free name under {state.zones.join(', ')}.</small>}
                </label>
                    </>
                )}
                <label className={'block'}>
                    Target
                    <select value={form.allocation} onChange={set('allocation')} disabled={busy}>
                        {Object.entries(state.targets).map(([id, label]) => (
                            <option key={id} value={id}>
                                {label}
                            </option>
                        ))}
                    </select>
                </label>
                {form.ssl !== 'tunnel' && (
                <label className={'block'}>
                    SSL type
                    <select value={form.ssl} onChange={set('ssl')} disabled={busy}>
                        {Object.entries(SSL).filter(([value]) => value !== 'tunnel').map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </label>
                )}
                {form.ssl === 'custom' && (
                    <>
                        <label className={'block'}>
                            Certificate (PEM)
                            <textarea required rows={4} value={form.cert} onChange={set('cert')} disabled={busy} />
                        </label>
                        <label className={'block'}>
                            Private key (PEM)
                            <textarea required rows={4} value={form.key} onChange={set('key')} disabled={busy} />
                        </label>
                    </>
                )}
                {error && (
                    <p role={'alert'} className={'break-words text-sm text-red-300'}>
                        {error}
                    </p>
                )}
                <button type={'submit'} className={'btn btn-primary w-full'} disabled={busy}>
                    {busy ? 'Creating…' : 'Create proxy'}
                </button>
            </form>
        </dialog>
    );
};

export default () => {
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/proxies`;
    const [state, setState] = useState<State>();
    const [creating, setCreating] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        http.get(url)
            .then(({ data }) => setState(data))
            .catch((e) => setError(explain(e)));
    }, [url]);

    const temporary = !!state?.data.some((p) => p.ssl === 'tunnel');
    useEffect(() => {
        if (!temporary) return;
        const timer = setInterval(() => http.get(url).then(({ data }) => setState(data)).catch(() => undefined), 15000);

        return () => clearInterval(timer);
    }, [url, temporary]);

    const remove = (id: number, domain: string) =>
        ask({ title: `Delete ${domain}?`, confirm: 'Delete', danger: true }).then((ok) => {
            if (!ok) return;
            setError('');
            http.delete(`${url}/${id}`, { timeout: 200000 })
                .then(({ data }) => setState(data))
                .catch((e) => setError(explain(e)));
        });

    const renew = (id: number) =>
        ask({ title: 'Get a new link?', confirm: 'New link' }).then((ok) => {
            if (!ok) return;
            setError('');
            http.post(`${url}/${id}/renew`)
                .then(({ data }) => setState(data))
                .catch((e) => setError(explain(e)));
        });

    const full = !!state && state.data.length >= state.limit;
    const create = state?.available && !full && (
        <Can action={'allocation.create'}>
            <button type={'button'} className={'btn btn-primary'} onClick={() => setCreating(true)}>
                Create proxy
            </button>
        </Can>
    );

    return (
        <ServerContentBlock title={'Reverse Proxy'}>
            {error && (
                <p role={'alert'} className={'mb-3 text-sm text-red-300'}>
                    {error}
                </p>
            )}
            {!state ? (
                !error && <Spinner centered />
            ) : !state.data.length ? (
                <div className={'flex flex-col items-center gap-3'}>
                    <EmptyState icon={'Sitemap'}>
                        {state.available ? (state.tunnels ? 'Add a link to open this server’s web page.' : 'Add a reverse proxy to use a custom domain for this server.') : 'Reverse proxies are not set up on this node.'}
                    </EmptyState>
                    {state.available && <p className={'text-sm text-mute'}>0 of {state.limit} proxies used</p>}
                    {create}
                </div>
            ) : (
                <>
                    <div className={'mb-3 flex items-center justify-between gap-3'}>
                        <p className={'text-sm text-mute'}>
                            {state.data.length} of {state.limit} proxies used
                        </p>
                        {create}
                    </div>
                    <ul className={'glass divide-y divide-white/[0.07] overflow-hidden rounded-panel'}>
                        {state.data.map((p) => (
                            <li key={p.id} className={'flex items-center gap-4 px-4 py-4'}>
                                <Sitemap size={20} />
                                <div className={'min-w-0 flex-1'}>
                                    <a href={`${p.ssl === 'none' ? 'http' : 'https'}://${p.domain}`} target={'_blank'} rel={'noreferrer'} className={'block truncate font-medium'}>
                                        {p.domain}
                                    </a>
                                    <p className={'truncate text-sm text-mute'}>
                                        {p.target} · {p.ssl === 'tunnel' ? 'Temporary link' : `SSL: ${SSL[p.ssl]}`}
                                    </p>
                                    {p.renewing ? (
                                        <p className={'mt-1 text-xs text-mute'}>Getting a new link…</p>
                                    ) : (
                                        <>
                                            {!!p.uptime && <Uptime seconds={p.uptime} />}
                                            {!!p.ttl && <Expiry ttl={p.ttl} remaining={p.remaining || 0} />}
                                        </>
                                    )}
                                </div>
                                {p.ssl === 'tunnel' && state.tunnels && (
                                    <Can action={'allocation.create'}>
                                        <button type={'button'} className={'btn btn-sm'} disabled={p.renewing} onClick={() => renew(p.id)}>
                                            New link
                                        </button>
                                    </Can>
                                )}
                                <Can action={'allocation.delete'}>
                                    <button type={'button'} className={'btn btn-sm text-red-300'} onClick={() => remove(p.id, p.domain)}>
                                        Delete
                                    </button>
                                </Can>
                            </li>
                        ))}
                    </ul>
                </>
            )}
            {creating && state && <Form state={state} url={url} done={setState} close={() => setCreating(false)} />}
        </ServerContentBlock>
    );
};
