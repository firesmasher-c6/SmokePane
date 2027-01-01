import Spinner from '@/components/elements/Spinner';
import EmptyState from '@/components/smokepane/EmptyState';
import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import useSWR from 'swr';
import { rawDataToServerObject, Server } from '@/api/server/getServer';
import getServerResourceUsage, { ServerStats } from '@/api/server/getServerResourceUsage';
import http from '@/api/http';
import { useActivityLogs } from '@/api/account/activity';
import OwnershipFilter, { Ownership } from '@/components/dashboard/OwnershipFilter';
import ServerRow, { SplitRow, stateOf } from '@/components/dashboard/ServerRow';
import { useTranslation } from 'react-i18next';
import PageContentBlock from '@/components/elements/PageContentBlock';
import useFlash from '@/plugins/useFlash';
import { usePersistedState } from '@/plugins/usePersistedState';
import { LayoutGrid, List, Search } from '@/components/smokepane/Icons';

interface Entry {
    server: Server;
    owner: boolean;
}

const getAllServers = async (): Promise<Entry[]> => {
    const out: Entry[] = [];
    let page = 1;
    let pages = 1;
    do {
        const { data } = await http.get('/api/client', { params: { page, per_page: 100 } });
        out.push(...data.data.map((raw: any) => ({ server: rawDataToServerObject(raw), owner: !!raw.attributes.server_owner })));
        pages = data.meta.pagination.total_pages;
    } while (page++ < pages);
    return out;
};

type Filter = 'all' | 'running' | 'offline' | 'blocked';
const FILTERS: Record<Filter, string> = { all: 'All', running: 'Active', offline: 'Stopped', blocked: 'Unavailable' };
const kind = (state: string): Filter => (state === 'running' || state === 'starting' ? 'running' : state === 'offline' || state === 'stopping' ? 'offline' : state === 'unknown' ? 'all' : 'blocked');

export default () => {
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { uuid, username } = useStoreState((state) => state.user.data!);
    const [view, setView] = usePersistedState<'grid' | 'list'>(`${uuid}:fl_view`, 'grid');
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<Filter>('all');
    const [ownership, setOwnership] = usePersistedState<Ownership>(`${uuid}:fl_ownership`, 'all');
    const scope: Ownership = ownership || 'all';
    const [stats, setStats] = useState<Record<string, ServerStats>>({});
    const [pins, setPins] = usePersistedState<string[]>(`${uuid}:pinned_servers`, []);
    const pinned = new Set(pins || []);
    const [opened, setOpened] = useState<Record<string, boolean>>({});

    const { data: servers, error } = useSWR<Entry[]>(['/api/client/servers', uuid, 'dashboard'], getAllServers, {
        // Picks up finished installs and transfers without a page reload.
        refreshInterval: 30000,
    });
    const { data: parents } = useSWR<Record<string, string>>(['/api/client/smokepane/split-map', uuid], () =>
        http.get('/api/client/smokepane/split-map').then(({ data }) => data.splits)
    );
    const { t } = useTranslation('activity');
    const { data: activity, error: activityError } = useActivityLogs({ page: 1, sorts: { timestamp: -1 } });

    const all = (servers || []).map((e) => e.server);
    // Includes each status, so the stats timer restarts when one changes.
    const ids = all.map((s) => [s.uuid, s.status, s.isTransferring, s.isNodeUnderMaintenance].join(':')).join();

    const load = useCallback(() => {
        const list = all.filter((s) => !s.status && !s.isTransferring && !s.isNodeUnderMaintenance);
        Promise.all(
            list.map((s) =>
                getServerResourceUsage(s.uuid)
                    .then((r) => [s.uuid, r] as const)
                    .catch(() => null)
            )
        ).then((results) => {
            const next: Record<string, ServerStats> = {};
            results.forEach((r) => r && (next[r[0]] = r[1]));
            setStats(next);
        });
    }, [ids]);

    useEffect(() => {
        if (!ids) return;
        load();
        const timer = setInterval(load, 10000);
        return () => clearInterval(timer);
    }, [load]);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    const inScope = (owner: boolean, value: Ownership = scope) => value === 'all' || owner === (value === 'own');
    const scoped = (servers || []).filter((e) => inScope(e.owner)).map((e) => e.server);
    const kinds = scoped.map((s) => kind(stateOf(s, stats[s.uuid])));
    const count = (f: Filter) => (f === 'all' ? scoped.length : kinds.filter((k) => k === f).length);
    const countOwned = (value: Ownership) => (servers || []).filter((e) => inScope(e.owner, value)).length;
    const running = all.filter((s) => kind(stateOf(s, stats[s.uuid])) === 'running').length;
    const total = all.length;

    const visible = new Set(all.map((s) => s.uuid));
    const parentOf = (s: Server) => (parents && parents[s.uuid] !== s.uuid && visible.has(parents[s.uuid]) ? parents[s.uuid] : undefined);
    const term = query.trim().toLowerCase();
    const owned = new Set((servers || []).filter((e) => e.owner).map((e) => e.server.uuid));
    const matches = (s: Server) =>
        inScope(owned.has(s.uuid)) && s.name.toLowerCase().includes(term) && (filter === 'all' || kind(stateOf(s, stats[s.uuid])) === filter);
    // Own servers always come first; splits are listed under their main server.
    const shown = (servers || [])
        .filter((e) => !parentOf(e.server))
        .sort(
            (a, b) =>
                Number(pinned.has(b.server.uuid)) - Number(pinned.has(a.server.uuid)) || Number(b.owner) - Number(a.owner)
        )
        .map((e) => {
            const children = (servers || []).filter((c) => parentOf(c.server) === e.server.uuid);
            return { ...e, children, hit: children.some((c) => matches(c.server)) };
        })
        .filter((e) => matches(e.server) || e.hit);
    const noun = (n: number) => (n === 1 ? 'server' : 'servers');

    const describe = (event: string, properties: Record<string, unknown>) =>
        String(t(event.replace(':', '.'), { ...properties, interpolation: { escapeValue: false } })).replace(
            /<\/?(strong|b|em)>/g,
            ''
        );

    if (!servers && !error) {
        return (
            <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
                <Spinner centered size={'large'} />
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
            <div className={'mb-8 flex flex-wrap items-start justify-between gap-x-8 gap-y-5'}>
                <div className={'min-w-0'}>
                    <h1 className={'break-words'}>Dashboard</h1>
                    <p className={'mt-2 text-mute'}>
                        {username}: {total ? `${total} ${noun(total)}, ${running} running` : 'no servers yet.'}
                    </p>
                </div>
            </div>
            {error && servers && (
                <p role={'status'} className={'mb-4'}>
                    Can’t refresh the dashboard. Showing the last data. It retries automatically.
                </p>
            )}
            <div className={'grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-stretch'}>
                <div className={'min-w-0 space-y-6'}>
                    <section>
                        <div className={'mb-4 flex flex-wrap items-center gap-3'}>
                            <h2 className={'mr-auto'}>Your servers</h2>
                            <label className={'relative min-w-[11rem] flex-1 sm:max-w-[15rem] sm:flex-none'}>
                                <span className={'sr-only'}>Filter servers by name</span>
                                <span className={'pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-mute'}>
                                    <Search size={16} />
                                </span>
                                <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={'Filter by name'} className={'!min-h-10 !pl-9'} />
                            </label>
                            <OwnershipFilter
                                value={scope}
                                counts={{ all: countOwned('all'), own: countOwned('own'), shared: countOwned('shared') }}
                                onChange={setOwnership}
                            />
                            <div role={'group'} aria-label={'Layout'} className={'flex gap-1 rounded-ctl border border-white/[0.1] p-0.5'}>
                                {(['grid', 'list'] as const).map((v) => (
                                    <button
                                        key={v}
                                        type={'button'}
                                        aria-label={`${v} view`}
                                        aria-pressed={view === v}
                                        className={'btn btn-ghost btn-sm !min-h-8 !px-2 ' + (view === v ? '!bg-white/[0.12] !text-bone' : '')}
                                        onClick={() => setView(v)}
                                    >
                                        {v === 'grid' ? <LayoutGrid size={15} /> : <List size={15} />}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <div role={'group'} aria-label={'Filter by status'} className={'mb-4 flex flex-wrap gap-2'}>
                            {(Object.keys(FILTERS) as Filter[]).map((f) => (
                                <button key={f} type={'button'} className={'filter-chip'} aria-pressed={filter === f} onClick={() => setFilter(f)}>
                                    {FILTERS[f]} <i>{count(f)}</i>
                                </button>
                            ))}
                        </div>
                        {servers &&
                            (shown.length ? (
                                <ul
                                    className={
                                        view === 'list'
                                            ? 'glass animate-fade divide-y divide-white/[0.07] overflow-hidden rounded-panel'
                                            : 'grid animate-fade grid-cols-[repeat(auto-fill,minmax(min(100%,19rem),1fr))] items-start gap-4 [&>li:has(.sp-splits)]:col-span-full'
                                    }
                                >
                                    {shown.map(({ server, owner, children, hit }) => {
                                        const open = opened[server.uuid] ?? (hit && (term !== '' || filter !== 'all') && !matches(server));
                                        return (
                                            <ServerRow
                                                key={server.uuid}
                                                server={server}
                                                stats={stats[server.uuid]}
                                                list={view === 'list'}
                                                reload={load}
                                                shared={!owner}
                                                pinned={pinned.has(server.uuid)}
                                                onPin={() =>
                                                    setPins(
                                                        pinned.has(server.uuid)
                                                            ? (pins || []).filter((id) => id !== server.uuid)
                                                            : [...(pins || []), server.uuid]
                                                    )
                                                }
                                                splits={children.length}
                                                open={open}
                                                onToggle={() => setOpened((o) => ({ ...o, [server.uuid]: !open }))}
                                            >
                                                {children.map((c, index) => (
                                                    <SplitRow
                                                        key={c.server.uuid}
                                                        index={index}
                                                        server={c.server}
                                                        stats={stats[c.server.uuid]}
                                                        reload={load}
                                                        shared={!c.owner}
                                                    />
                                                ))}
                                            </ServerRow>
                                        );
                                    })}
                                </ul>
                            ) : (
                                <EmptyState icon={'Server'}>
                                    {!all.length
                                        ? 'There are no servers to show.'
                                        : scope === 'shared' && !countOwned('shared')
                                        ? 'No servers have been shared with you.'
                                        : 'No servers match your filter.'}
                                </EmptyState>
                            ))}
                    </section>
                </div>

                <aside className={'flex min-w-0 flex-col gap-6'}>
                    <section className={'glass relative h-[36rem] overflow-hidden rounded-panel xl:h-auto xl:min-h-[max(24rem,calc(100dvh-14rem))] xl:flex-1'}>
                        <div className={'absolute inset-0 overflow-y-auto p-4'}>
                            <h2 className={'mb-3 px-1 text-sm font-medium text-mute'}>Recent activity</h2>
                            {!activity && !activityError ? (
                                <div role={'status'} aria-label={'Loading recent activity'} className={'py-6'}>
                                    <Spinner centered />
                                </div>
                            ) : !activity ? (
                                <p role={'alert'} className={'rounded-row border border-dashed border-white/15 px-4 py-6 text-center text-sm text-red-300'}>
                                    Recent activity could not be loaded. Reload the page to try again.
                                </p>
                            ) : !activity.items.length ? (
                                <p className={'rounded-row border border-dashed border-white/15 px-4 py-6 text-center text-sm text-mute'}>Nothing yet.</p>
                            ) : (
                                <ul className={'space-y-1.5'}>
                                    {activity.items.slice(0, 30).map((a) => (
                                        <li key={a.id} className={'rounded-row border border-white/[0.06] bg-black/20 px-3.5 py-2.5'}>
                                            <Link to={'/account/activity'} className={'block truncate text-sm font-medium no-underline hover:underline'}>
                                                {describe(a.event, a.properties)}
                                            </Link>
                                            <p className={'mt-0.5 truncate text-sm text-mute'}>{a.timestamp.toLocaleString()}</p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>
                </aside>
            </div>
        </PageContentBlock>
    );
};
