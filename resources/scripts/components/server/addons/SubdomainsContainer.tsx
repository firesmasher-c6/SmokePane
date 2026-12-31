import ask from '@/components/smokepane/dialog';
import React, { useEffect, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import { useStoreState } from '@/state/hooks';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import EmptyState from '@/components/smokepane/EmptyState';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import { explain } from './lib';

interface Data {
    ready: boolean;
    limit: number;
    port: number;
    domains: string[];
    records: { id: number; name: string; domain: string; port: number }[];
}

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const url = `/api/client/servers/${uuid}/subdomains`;
    const [data, setData] = useState<Data>();
    const [name, setName] = useState('');
    const [domain, setDomain] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const load = () =>
        http.get(url).then(({ data }) => {
            setData(data);
            setDomain((d) => d || data.domains[0] || '');
        });

    useEffect(() => {
        load().catch((e) => setError(explain(e)));
    }, [uuid]);

    const run = (request: () => Promise<unknown>) => {
        setBusy(true);
        setError('');
        request()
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
                    <EmptyState icon={'Network'}>Subdomains are not set up yet.</EmptyState>
                    <div className={'min-w-0 lg:px-6'}>
                        <h2 className={'mb-4'}>What an administrator needs to add</h2>
                        <ul className={'version-list'}>
                            <li className={'version-row'}>
                                <div>
                                    <p>Cloudflare API token</p>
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
                            {data.records.length} of {data.limit} used. New names point to port {data.port}.
                        </p>
                        <ul className={'version-list'}>
                            {data.records.map((r) => (
                                <li key={r.id} className={'version-row'}>
                                    <div className={'min-w-0 flex-1'}>
                                        <p className={'break-all font-mono'}>
                                            {r.name}.{r.domain}
                                        </p>
                                        {r.port !== data.port && (
                                            <p className={'mt-1 text-sm text-mute'}>Still points to port {r.port}. Delete and create it again.</p>
                                        )}
                                    </div>
                                    <Can action={'allocation.delete'}>
                                        <button
                                            type={'button'}
                                            className={'btn btn-sm'}
                                            disabled={busy}
                                            onClick={() =>
                                                ask({ title: `Delete ${r.name}.${r.domain}?`, confirm: 'Delete', danger: true, type: `${r.name}.${r.domain}` }).then(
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
                        {!data.records.length && <EmptyState icon={'Network'}>No subdomain yet.</EmptyState>}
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
                                        run(() => http.post(url, { name, domain }));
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
