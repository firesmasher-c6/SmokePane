import Spinner from '@/components/elements/Spinner';
import EmptyState from '@/components/smokepane/EmptyState';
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
import PageContentBlock from '@/components/elements/PageContentBlock';
import Pagination from '@/components/elements/Pagination';
import useFlash from '@/plugins/useFlash';
import { usePersistedState } from '@/plugins/usePersistedState';
import { LayoutGrid, List, Search } from '@/components/smokepane/Icons';

type Filter = 'all' | 'running' | 'offline' | 'blocked';
const FILTERS: Record<Filter, string> = { all: 'All', running: 'Active', offline: 'Stopped', blocked: 'Unavailable' };
const kind = (state: string): Filter => (state === 'running' || state === 'starting' ? 'running' : state === 'offline' || state === 'stopping' ? 'offline' : 'blocked');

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
                                        <EmptyState icon={'Server'}>
                                            {items.length ? 'No servers match your filter.' : 'There are no servers to show.'}
                                        </EmptyState>
                                    );
                                }}
                            </Pagination>
                        )}
                    </section>
                </div>

                <aside className={'flex min-w-0 flex-col gap-6'}>
                    <section className={'glass relative h-[36rem] rounded-panel xl:h-auto xl:min-h-[max(40rem,calc(100dvh-14rem))] xl:flex-1'}>
                        <div className={'absolute inset-0 overflow-y-auto p-4'}>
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
                </aside>
            </div>
        </PageContentBlock>
    );
};
