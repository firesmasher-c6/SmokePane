import ask from '@/components/smokepane/dialog';
import React, { useEffect, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import { useStoreState } from '@/state/hooks';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import EmptyState from '@/components/smokepane/EmptyState';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { forgetAddresses } from '@/components/smokepane/addresses';
import { explain } from './lib';

interface Data {
    ready: boolean;
    limit: number;
    custom: boolean;
    domains: string[];
    allocations: { id: number; label: string; primary: boolean }[];
    records: { id: number; name: string; domain: string; address: string; destination: string; stale: boolean }[];
}

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const url = `/api/client/servers/${uuid}/subdomains`;
    const [data, setData] = useState<Data>();
    const [name, setName] = useState('');
    const [domain, setDomain] = useState('');
    const [pointTo, setPointTo] = useState('');
    const [target, setTarget] = useState('');
    const [port, setPort] = useState('25565');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const load = () =>
        http.get(url).then(({ data }) => {
            setData(data);
            setDomain((d) => d || data.domains[0] || '');
            setPointTo((p) => p || String(data.allocations[0]?.id ?? ''));
        });

    useEffect(() => {
        load().catch((e) => setError(explain(e)));
    }, [uuid]);

    const run = (request: () => Promise<unknown>) => {
        setBusy(true);
        setError('');
        request()
            .then(forgetAddresses)
            .then(load)
            .then(() => setName(''))
            .catch((e) => setError(explain(e)))
            .then(() => {
                setBusy(false);
            });
    };

    return (
        <ServerContentBlock title={'Subdomains'}>
            {error && (
                <p role={'alert'} className={'mb-4 text-sm text-red-300'}>
                    {error}
                </p>
            )}
            {!data ? (
                !error && <Spinner centered />
            ) : !data.ready && !data.records.length ? (
                <section className={'panel grid w-full items-center gap-6 lg:grid-cols-2'}>
                    <EmptyState icon={'Link2'}>Subdomains are not set up yet.</EmptyState>
                    <div className={'min-w-0 lg:px-6'}>
                        <h2 className={'mb-4'}>What an administrator needs to add</h2>
                        <ul className={'version-list'}>
                            <li className={'version-row'}>
                                <div>
                                    <p>Cloudflare, devs.surf or dynv6 API token</p>
                                    <p className={'mt-1 text-sm text-mute'}>With Zone Read and DNS Edit for your domains.</p>
                                </div>
                            </li>
                            <li className={'version-row'}>
                                <div>
                                    <p>At least one domain</p>
                                    <p className={'mt-1 text-sm text-mute'}>Server names are created on it.</p>
                                </div>
                            </li>
                        </ul>
                        {rootAdmin && (
                            <a href={'/admin/smokepane#ax-subdomains'} className={'btn btn-primary mt-4'}>
                                Set up subdomains
                            </a>
                        )}
                    </div>
                </section>
            ) : (
                <div className={'grid w-full items-start gap-6 lg:grid-cols-3'}>
                    <section className={'panel min-w-0 lg:col-span-2'}>
                        <h2 className={'mb-2'}>Your subdomains</h2>
                        <p className={'text-sm text-mute'}>
                            {data.records.length} of {data.limit} used. Select an address to copy it.
                        </p>
                        <ul className={'version-list'}>
                            {data.records.map((r) => (
                                <li key={r.id} className={'version-row'}>
                                    <div className={'min-w-0 flex-1'}>
                                        <CopyOnClick text={r.address}>
                                            <button type={'button'} className={'max-w-full break-all text-left font-mono'}>
                                                {r.address}
                                            </button>
                                        </CopyOnClick>
                                        <p className={'mt-1 break-all text-sm text-mute'}>Points to {r.destination}</p>
                                        {r.stale && (
                                            <p className={'mt-1 text-sm text-mute'}>The port changed. The record updates within an hour.</p>
                                        )}
                                    </div>
                                    <CopyOnClick text={r.address}>
                                        <button type={'button'} className={'btn btn-sm'}>
                                            Copy
                                        </button>
                                    </CopyOnClick>
                                    <Can action={'allocation.delete'}>
                                        <button
                                            type={'button'}
                                            className={'btn btn-sm'}
                                            disabled={busy}
                                            onClick={() =>
                                                ask({ title: `Delete ${r.name}.${r.domain}?`, confirm: 'Delete', danger: true }).then(
                                                    (ok) => ok && run(() => http.delete(`${url}/${r.id}`))
                                                )
                                            }
                                        >
                                            Delete
                                        </button>
                                    </Can>
                                </li>
                            ))}
                        </ul>
                        {!data.records.length && <EmptyState icon={'Link2'}>No subdomain yet.</EmptyState>}
                    </section>
                    <section className={'panel min-w-0'}>
                        <h2 className={'mb-4'}>New subdomain</h2>
                        {!data.ready ? (
                            <p className={'text-sm text-mute'}>New names cannot be created right now.</p>
                        ) : data.records.length >= data.limit ? (
                            <p className={'text-sm text-mute'}>This server has reached its subdomain limit.</p>
                        ) : (
                            <Can action={'allocation.create'}>
                                <form
                                    className={'space-y-4'}
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        run(() =>
                                            http.post(
                                                url,
                                                pointTo === 'custom'
                                                    ? { name, domain, target, port: Number(port) }
                                                    : { name, domain, allocation: Number(pointTo) }
                                            )
                                        );
                                    }}
                                >
                                    <div className={'install-picks'}>
                                        <label>
                                            Name
                                            <input
                                                value={name}
                                                required
                                                minLength={3}
                                                maxLength={32}
                                                onChange={(e) => setName(e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, ''))}
                                            />
                                            <small>Letters, numbers and hyphens.</small>
                                        </label>
                                        <label>
                                            Domain
                                            <select value={domain} onChange={(e) => setDomain(e.target.value)}>
                                                {data.domains.map((d) => (
                                                    <option key={d}>{d}</option>
                                                ))}
                                            </select>
                                        </label>
                                        <label>
                                            Points to
                                            <select value={pointTo} onChange={(e) => setPointTo(e.target.value)}>
                                                {data.allocations.map((a) => (
                                                    <option key={a.id} value={a.id}>
                                                        {a.label}
                                                        {a.primary ? ' (primary)' : ''}
                                                    </option>
                                                ))}
                                                {data.custom && <option value={'custom'}>Custom address</option>}
                                            </select>
                                        </label>
                                        {pointTo === 'custom' && (
                                            <>
                                                <label>
                                                    IPv4 or hostname
                                                    <input
                                                        value={target}
                                                        required
                                                        maxLength={191}
                                                        onChange={(e) => setTarget(e.target.value.toLowerCase().trim())}
                                                    />
                                                </label>
                                                <label>
                                                    Port
                                                    <input
                                                        type={'number'}
                                                        value={port}
                                                        required
                                                        min={1}
                                                        max={65535}
                                                        onChange={(e) => setPort(e.target.value)}
                                                    />
                                                </label>
                                            </>
                                        )}
                                    </div>
                                    <button type={'submit'} className={'btn btn-primary'} disabled={busy}>
                                        {busy ? 'Working…' : 'Create subdomain'}
                                    </button>
                                </form>
                            </Can>
                        )}
                    </section>
                </div>
            )}
        </ServerContentBlock>
    );
};
