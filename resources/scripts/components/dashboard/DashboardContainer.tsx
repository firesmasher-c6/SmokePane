import React, { useCallback, useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import useSWR from 'swr';
import { Server } from '@/api/server/getServer';
import getServers from '@/api/getServers';
import getServerResourceUsage, { ServerStats } from '@/api/server/getServerResourceUsage';
import { PaginatedResult } from '@/api/http';
import { useActivityLogs } from '@/api/account/activity';
import ServerRow, { stateOf } from '@/components/dashboard/ServerRow';
import { useTranslation } from 'react-i18next';
import DashboardSkeleton from '@/components/smokepane/DashboardSkeleton';
import PageContentBlock from '@/components/elements/PageContentBlock';
import Pagination from '@/components/elements/Pagination';
import useFlash from '@/plugins/useFlash';
import { usePersistedState } from '@/plugins/usePersistedState';
import { bytesToString, mbToBytes } from '@/lib/formatters';
import Meter from '@/components/smokepane/Meter';
import { LayoutGrid, List, Search } from '@/components/smokepane/Icons';

type Filter = 'all' | 'running' | 'offline' | 'blocked';
const FILTERS: Record<Filter, string> = { all: 'All', running: 'Active', offline: 'Stopped', blocked: 'Unavailable' };
const kind = (state: string): Filter => (state === 'running' || state === 'starting' ? 'running' : state === 'offline' || state === 'stopping' ? 'offline' : 'blocked');

const history = { mem: [] as number[], cpu: [] as number[], at: 0 };
const push = (arr: number[], v: number) => {
    arr.push(v);
    if (arr.length > 60) arr.shift();
};

function Spark({ title, value, sub, data, max }: { title: string; value: string; sub: string; data: number[]; max: number }) {
    const w = 300;
    const h = 64;
    const top = Math.max(max, ...data, 1);
    const pts = data.map((v, i) => [(i / Math.max(1, data.length - 1)) * w, h - 3 - (v / top) * (h - 8)] as const);
    const line = pts.map(([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' ');
    return (
        <section className={'glass flex flex-col gap-3 rounded-panel p-5'} aria-label={title}>
            <div className={'flex items-baseline justify-between gap-3'}>
                <h3 className={'text-sm font-medium text-mute'}>{title}</h3>
                <span className={'text-xs text-mute'}>{sub}</span>
            </div>
            <p className={'font-mono text-2xl font-semibold tabular-nums'}>{value}</p>
            <div className={'relative h-16'}>
                {data.length < 2 ? (
                    <p className={'absolute inset-0 flex items-center text-xs text-mute'}>Collecting data…</p>
                ) : (
                    <svg viewBox={`0 0 ${w} ${h}`} preserveAspectRatio={'none'} className={'h-full w-full'}>
                        <polygon points={`0,${h} ${line} ${w},${h}`} fill={'rgb(255 255 255 / 0.08)'} />
                        <polyline points={line} fill={'none'} stroke={'rgb(250 250 250 / 0.85)'} strokeWidth={1.5} vectorEffect={'non-scaling-stroke'} strokeLinejoin={'round'} />
                    </svg>
                )}
            </div>
            <div className={'flex justify-between text-xs text-mute'} aria-hidden>
                <span>10 min ago</span>
                <span>Now</span>
            </div>
        </section>
    );
}

export default () => {
    const { search } = useLocation();
    const defaultPage = Number(new URLSearchParams(search).get('page') || '1');
    const [page, setPage] = useState(!isNaN(defaultPage) && defaultPage > 0 ? defaultPage : 1);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { uuid, username, rootAdmin } = useStoreState((state) => state.user.data!);
    const [showAdmin, setShowAdmin] = usePersistedState(`${uuid}:show_all_servers`, false);
    const [view, setView] = usePersistedState<'grid' | 'list'>(`${uuid}:fl_view`, 'grid');
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState<Filter>('all');
    const [stats, setStats] = useState<Record<string, ServerStats>>({});

    const { data: servers, error } = useSWR<PaginatedResult<Server>>(
        ['/api/client/servers', showAdmin && rootAdmin, page],
        () => getServers({ page, type: showAdmin && rootAdmin ? 'admin' : undefined })
    );
    const { t } = useTranslation('activity');
    const { data: activity } = useActivityLogs({ page: 1, sorts: { timestamp: -1 } });

    const all = servers?.items || [];
    const ids = all.map((s) => s.uuid).join();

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
            if (Date.now() - history.at >= 9500) {
                history.at = Date.now();
                push(history.mem, Object.values(next).reduce((n, s) => n + s.memoryUsageInBytes, 0) / 1048576);
                push(history.cpu, Object.values(next).reduce((n, s) => n + s.cpuUsagePercent, 0));
            }
        });
    }, [ids]);

    useEffect(() => {
        if (!ids) return;
        load();
        const timer = setInterval(load, 10000);
        return () => clearInterval(timer);
    }, [load]);

    useEffect(() => {
        setPage(1);
        history.mem.length = history.cpu.length = 0;
        history.at = 0;
    }, [showAdmin]);

    useEffect(() => {
        if (servers && servers.pagination.currentPage > 1 && !servers.items.length) setPage(1);
    }, [servers?.pagination.currentPage]);

    useEffect(() => {
        window.history.replaceState(null, document.title, `/${page <= 1 ? '' : `?page=${page}`}`);
    }, [page]);

    useEffect(() => {
        if (error) clearAndAddHttpError({ key: 'dashboard', error });
        if (!error) clearFlashes('dashboard');
    }, [error]);

    const kinds = all.map((s) => kind(stateOf(s, stats[s.uuid])));
    const count = (f: Filter) => (f === 'all' ? all.length : kinds.filter((k) => k === f).length);
    const usage = Object.values(stats);
    const memUsed = usage.reduce((n, s) => n + s.memoryUsageInBytes, 0);
    const cpuUsed = usage.reduce((n, s) => n + s.cpuUsagePercent, 0);
    const diskUsed = usage.reduce((n, s) => n + s.diskUsageInBytes, 0);
    const memLimit = all.reduce((n, s) => n + s.limits.memory, 0);
    const cpuLimit = all.reduce((n, s) => n + s.limits.cpu, 0);
    const diskLimit = all.reduce((n, s) => n + s.limits.disk, 0);
    const nodes = Array.from(new Set(all.map((s) => s.node)));
    const total = servers?.pagination.total ?? 0;
    const noun = (n: number) => (n === 1 ? 'server' : 'servers');

    const describe = (event: string, properties: Record<string, unknown>) =>
        String(t(event.replace(':', '.'), { ...properties, interpolation: { escapeValue: false } })).replace(
            /<\/?(strong|b|em)>/g,
            ''
        );

    if (!servers && !error) {
        return (
            <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
                <DashboardSkeleton />
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={'Dashboard'} showFlashKey={'dashboard'}>
            <div className={'mb-8 flex flex-wrap items-start justify-between gap-x-8 gap-y-5'}>
                <div className={'min-w-0'}>
                    <h1 className={'break-words'}>Dashboard</h1>
                    <p className={'mt-2 text-mute'}>
                        {username}: {total ? `${total} ${noun(total)}, ${count('running')} running` : 'no servers yet.'}
                    </p>
                </div>
                {rootAdmin && (
                    <button type={'button'} className={'btn btn-sm'} aria-pressed={showAdmin} onClick={() => setShowAdmin((s) => !s)}>
                        {showAdmin ? 'Show my servers' : "Show others' servers"}
                    </button>
                )}
            </div>
            {error && servers && (
                <p role={'status'} className={'mb-4'}>
                    Can’t refresh the dashboard. Showing the last data. It retries automatically.
                </p>
            )}
            <div className={'grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-stretch'}>
                <div className={'min-w-0 space-y-6'}>
                    <section>
                        <div className={'mb-4 flex flex-wrap items-end justify-between gap-3'}>
                            <div>
                                <h2>Your servers at a glance</h2>
                                <p className={'mt-1 text-sm text-mute'}>Live status of the servers on this page.</p>
                            </div>
                        </div>
                        <dl className={'stats'} data-narrow>
                            <div>
                                <dt>Active</dt>
                                <dd>{count('running')}</dd>
                                <small>of {all.length} {noun(all.length)}</small>
                            </div>
                            <div>
                                <dt>Stopped</dt>
                                <dd>{count('offline')}</dd>
                                <small>{count('offline') ? 'Ready to start' : 'Nothing is down'}</small>
                            </div>
                            <div>
                                <dt>Unavailable</dt>
                                <dd>{count('blocked')}</dd>
                                <small>{count('blocked') ? 'Installing, suspended or busy' : 'All clear'}</small>
                            </div>
                            <div>
                                <dt>Memory in use</dt>
                                <dd>{Math.round(memUsed / 1048576)} MB</dd>
                                <small>{count('running') ? `by ${count('running')} running ${noun(count('running'))}` : 'No server is running'}</small>
                            </div>
                        </dl>
                    </section>

                    <section className={'space-y-4'}>
                        <div>
                            <h2>Live usage</h2>
                            <p className={'mt-1 text-sm text-mute'}>Combined across the servers on this page.</p>
                        </div>
                        <div className={'grid gap-4 md:grid-cols-2'}>
                            <Spark title={'Memory'} value={bytesToString(memUsed)} sub={memLimit ? `of ${memLimit} MB` : 'unlimited'} data={history.mem} max={memLimit} />
                            <Spark title={'CPU'} value={`${cpuUsed.toFixed(1)}%`} sub={cpuLimit ? `of ${cpuLimit}%` : 'unlimited'} data={history.cpu} max={cpuLimit} />
                        </div>
                    </section>

                    {nodes.length > 0 && (
                        <section>
                            <h2 className={'mb-4'}>Nodes</h2>
                            <ul className={'grid grid-cols-[repeat(auto-fit,minmax(16rem,1fr))] gap-4'}>
                                {nodes.map((node) => {
                                    const mine = all.filter((s) => s.node === node);
                                    const running = mine.filter((s) => stats[s.uuid]?.status === 'running').length;
                                    const cpu = mine.reduce((n, s) => n + (stats[s.uuid]?.cpuUsagePercent || 0), 0);
                                    const mem = mine.reduce((n, s) => n + (stats[s.uuid]?.memoryUsageInBytes || 0), 0);
                                    const cpuMax = mine.reduce((n, s) => n + s.limits.cpu, 0);
                                    const memMax = mbToBytes(mine.reduce((n, s) => n + s.limits.memory, 0));
                                    return (
                                        <li key={node} className={'glass space-y-4 rounded-panel p-5'}>
                                            <div className={'flex items-center justify-between gap-3'}>
                                                <h3 className={'min-w-0 truncate font-mono text-sm'}>{node}</h3>
                                                <span className={'shrink-0 text-xs text-mute'}>{running} of {mine.length} running</span>
                                            </div>
                                            <Meter label={'CPU'} value={cpu} max={cpuMax || 100} text={`${cpu.toFixed(1)}%${cpuMax ? ` of ${cpuMax}%` : ''}`} />
                                            <Meter label={'Memory'} value={mem} max={memMax} text={`${bytesToString(mem)}${memMax ? ` of ${bytesToString(memMax)}` : ''}`} />
                                        </li>
                                    );
                                })}
                            </ul>
                        </section>
                    )}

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
                        {servers && (
                            <Pagination data={servers} onPageSelect={setPage}>
                                {({ items }) => {
                                    const shown = items.filter(
                                        (s) =>
                                            s.name.toLowerCase().includes(query.trim().toLowerCase()) &&
                                            (filter === 'all' || kind(stateOf(s, stats[s.uuid])) === filter)
                                    );
                                    return shown.length ? (
                                        <ul
                                            className={
                                                view === 'list'
                                                    ? 'glass animate-fade divide-y divide-white/[0.07] overflow-hidden rounded-panel'
                                                    : 'grid animate-fade grid-cols-[repeat(auto-fill,minmax(19rem,1fr))] gap-4'
                                            }
                                        >
                                            {shown.map((s) => (
                                                <ServerRow key={s.uuid} server={s} stats={stats[s.uuid]} list={view === 'list'} reload={load} />
                                            ))}
                                        </ul>
                                    ) : (
                                        <div className={'glass rounded-panel px-6 py-12 text-center text-sm text-mute'}>
                                            {items.length ? 'No servers match your filter.' : 'There are no servers to show.'}
                                        </div>
                                    );
                                }}
                            </Pagination>
                        )}
                    </section>
                </div>

                <aside className={'flex min-w-0 flex-col gap-6'}>
                    <section className={'glass relative min-h-[18rem] flex-1 rounded-panel'}>
                        <div className={'p-4 xl:absolute xl:inset-0 xl:overflow-y-auto'}>
                            <h2 className={'mb-3 px-1 text-sm font-medium text-mute'}>Recent activity</h2>
                            {!activity?.items.length ? (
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
                    <section className={'glass space-y-5 rounded-panel p-5'}>
                        <h2 className={'text-sm font-medium text-mute'}>Your limits</h2>
                        <Meter label={'Storage'} value={diskUsed} max={mbToBytes(diskLimit)} text={`${bytesToString(diskUsed)}${diskLimit ? ` of ${bytesToString(mbToBytes(diskLimit))}` : ''}`} />
                        <Meter label={'Memory'} value={memUsed} max={mbToBytes(memLimit)} text={`${bytesToString(memUsed)}${memLimit ? ` of ${bytesToString(mbToBytes(memLimit))}` : ''}`} />
                        <p className={'text-xs text-mute'}>
                            {count('running') ? `${count('running')} of your ${noun(all.length)} running.` : 'None of your servers are running.'}
                        </p>
                    </section>
                </aside>
            </div>
        </PageContentBlock>
    );
};
