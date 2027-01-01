import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import useSWR from 'swr';
import useFlash from '@/plugins/useFlash';
import getServer, { Server } from '@/api/server/getServer';
import { ServerStats } from '@/api/server/getServerResourceUsage';
import http from '@/api/http';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import { Play, Restart, Server as ServerIcon, Square, Terminal, Users } from '@/components/smokepane/Icons';

export const stateOf = (server: Server, stats?: ServerStats): string =>
    server.status ||
    (server.isTransferring ? 'transferring' : server.isNodeUnderMaintenance ? 'maintenance' : !stats ? 'unknown' : stats.isSuspended ? 'suspended' : stats.status || 'offline');

const SharedTag = () => (
    <span className={'sp-shared'} role={'img'} aria-label={'Shared with you'} title={'Shared with you'}>
        <Users size={13} />
    </span>
);

const badge = (state: string) =>
    state === 'suspended' || state === 'install_failed' || state === 'reinstall_failed' ? 'expired' : state === 'running' || state === 'offline' || state === 'starting' || state === 'stopping' ? state : 'queued';

// Owners can do everything. Anyone else gets only what the panel grants, and nothing until it has answered.
const useCan = (uuid: string, shared?: boolean) => {
    const { data } = useSWR<string[]>(shared ? ['/api/client/servers/permissions', uuid] : null, () => getServer(uuid).then(([, permissions]) => permissions));

    return (action: string) => !shared || !!data?.some((p) => p === '*' || p === action);
};

const Meters = ({ server, stats, running }: { server: Server; stats?: ServerStats; running: boolean }) => {
    const meter = (label: string, value: string, limit: string, percent: number) => (
        <div className={'sp-meter'} data-level={percent >= 90 ? 'high' : percent >= 70 ? 'warn' : undefined}>
            <p>
                <span>{label}</span>
                <span className={'sp-meter-value'}>
                    {value} <small>/ {limit}</small>
                </span>
            </p>
            <span className={'sp-meter-track'} role={'img'} aria-label={`${label}: ${value} of ${limit}`}>
                <i style={{ width: `${Math.min(100, percent)}%` }} />
            </span>
        </div>
    );
    const usage = (label: string, bytes: number | undefined, limit: number) => {
        const max = mbToBytes(limit);
        return meter(label, bytes === undefined ? '—' : bytesToString(bytes), max ? bytesToString(max) : '∞', max ? ((bytes || 0) / max) * 100 : 0);
    };
    const cpu = running ? stats?.cpuUsagePercent || 0 : 0;

    return (
        <div className={'sp-meters'}>
            {meter('CPU', stats ? `${cpu.toFixed(1)}%` : '—', server.limits.cpu ? `${server.limits.cpu}%` : '∞', (cpu / (server.limits.cpu || 100)) * 100)}
            {usage('RAM', stats ? (running ? stats.memoryUsageInBytes : 0) : undefined, server.limits.memory)}
            {usage('Disk', stats?.diskUsageInBytes, server.limits.disk)}
        </div>
    );
};
import useAddresses from '@/components/smokepane/addresses';

interface Props {
    server: Server;
    stats?: ServerStats;
    list: boolean;
    reload: () => void;
    shared?: boolean;
    pinned?: boolean;
    onPin?: () => void;
    splits?: number;
    open?: boolean;
    onToggle?: () => void;
    children?: React.ReactNode;
}

export default ({ server, stats, list, reload, shared, pinned, onPin, splits = 0, open = false, onToggle, children }: Props) => {
    const [busy, setBusy] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const can = useCan(server.uuid, shared);
    const blocked = !!server.status || server.isTransferring || server.isNodeUnderMaintenance || !!stats?.isSuspended;
    const state = stateOf(server, stats);

    const power = (signal: 'start' | 'stop' | 'restart') => {
        setBusy(true);
        clearFlashes('dashboard');
        http.post(`/api/client/servers/${server.uuid}/power`, { signal })
            .then(() => new Promise((resolve) => setTimeout(resolve, 1500)))
            .then(reload)
            .catch((error) => clearAndAddHttpError({ key: 'dashboard', error }))
            .then(() => setBusy(false));
    };

    const subdomain = useAddresses()[server.uuid];
    const allocated = server.allocations
        .filter((a) => a.isDefault)
        .map((a) => `${a.alias || ip(a.ip)}:${a.port}`)
        .join(', ');
    const address = subdomain || allocated;

    const running = stats?.status === 'running' && !blocked;
    const status = <span data-status={badge(state)}>{state.charAt(0).toUpperCase() + state.slice(1).replace(/_/g, ' ')}</span>;

    const meters = <Meters server={server} stats={stats} running={running} />;

    const identity = (
        <div className={'sp-identity'}>
            <span aria-hidden className={'sp-server-icon'}>
                <ServerIcon size={20} />
            </span>
            <div className={'min-w-0 flex-1'}>
                <div className={'sp-title'}>
                    <h3>
                        <Link to={`/server/${server.id}`} className={`no-underline after:absolute after:inset-0 after:content-[''] ${list ? '' : 'after:rounded-panel'}`}>
                            {server.name}
                        </Link>
                    </h3>
                    {status}
                    {shared && <SharedTag />}
                </div>
                <p className={'sp-node'}>
                    <span>{server.node}</span>
                    {address && <span className={'sp-address'}>{address}</span>}
                </p>
            </div>
            <button
                type={'button'}
                className={'sp-pin'}
                aria-pressed={!!pinned}
                aria-label={`${pinned ? 'Unpin' : 'Pin'} ${server.name}`}
                title={pinned ? 'Unpin' : 'Pin to top'}
                onClick={onPin}
            >
                <svg viewBox={'0 0 24 24'} width={16} height={16} fill={pinned ? 'currentColor' : 'none'} stroke={'currentColor'} strokeWidth={1.8} strokeLinecap={'round'} strokeLinejoin={'round'} aria-hidden>
                    <path d={'M9 3h6l-1 6 4 4v2H6v-2l4-4-1-6zM12 15v6'} />
                </svg>
            </button>
        </div>
    );
    const stopped = state === 'offline' || blocked;
    const known = state !== 'unknown';
    const canStart = stopped && can('control.start');
    const canRestart = known && !stopped && can('control.restart');
    const canStop = known && !stopped && can('control.stop');
    const canConsole = can('control.console');
    const controls = (canStart || canRestart || canStop || canConsole) && (
        <div className={'sp-server-actions'}>
            <div className={'bot-controls relative z-10'}>
                {canStart && (
                    <button type={'button'} className={'btn btn-sm'} disabled={busy || blocked} onClick={() => power('start')}>
                        <Play size={14} /> Start
                    </button>
                )}
                {canRestart && (
                    <button type={'button'} className={'btn btn-sm'} disabled={busy} onClick={() => power('restart')}>
                        <Restart size={14} /> Restart
                    </button>
                )}
                {canStop && (
                    <button type={'button'} className={'btn btn-sm'} disabled={busy} onClick={() => power('stop')}>
                        <Square size={13} /> Stop
                    </button>
                )}
                {canConsole && (
                    <Link to={`/server/${server.id}`} className={'btn btn-ghost btn-sm !px-2.5'} title={'Console'} aria-label={`Open console for ${server.name}`}>
                        <Terminal size={15} />
                    </Link>
                )}
            </div>
        </div>
    );
    const drawer = splits > 0 && (
        <div className={'sp-splits'}>
            <button type={'button'} className={'sp-splits-toggle'} aria-expanded={open} aria-controls={`splits-${server.uuid}`} onClick={onToggle}>
                <svg viewBox={'0 0 24 24'} width={16} height={16} fill={'none'} stroke={'currentColor'} strokeWidth={2} strokeLinecap={'round'} strokeLinejoin={'round'} aria-hidden>
                    <path d={'M6 9l6 6 6-6'} />
                </svg>
                {splits} {splits === 1 ? 'split' : 'splits'}
            </button>
            <div id={`splits-${server.uuid}`} className={'sp-splits-body'} data-open={open}>
                <ul>{children}</ul>
            </div>
        </div>
    );
    return (
        <li
            className={
                list
                    ? 'sp-server sp-server-list transition-colors hover:bg-white/[0.04]'
                    : 'sp-server glass rounded-panel transition-[border-color] hover:border-white/25'
            }
        >
            <div className={'sp-server-main'}>
                {identity}
                {meters}
                {controls}
            </div>
            {drawer}
        </li>
    );
};

export const SplitRow = ({ server, stats, reload, shared, index = 0 }: Pick<Props, 'server' | 'stats' | 'reload' | 'shared'> & { index?: number }) => {
    const [busy, setBusy] = useState(false);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const can = useCan(server.uuid, shared);
    const blocked = !!server.status || server.isTransferring || server.isNodeUnderMaintenance || !!stats?.isSuspended;
    const state = stateOf(server, stats);
    const stopped = state === 'offline' || blocked;

    const power = (signal: 'start' | 'stop') => {
        setBusy(true);
        clearFlashes('dashboard');
        http.post(`/api/client/servers/${server.uuid}/power`, { signal })
            .then(() => new Promise((resolve) => setTimeout(resolve, 1500)))
            .then(reload)
            .catch((error) => clearAndAddHttpError({ key: 'dashboard', error }))
            .then(() => setBusy(false));
    };

    return (
        <li className={'sp-split-item'} style={{ '--i': Math.min(index, 8) } as React.CSSProperties}>
            <div className={'sp-split-row'}>
                <div className={'sp-split-name'}>
                    <span aria-hidden className={'sp-dot'} data-ok={state === 'running'} />
                    <div className={'min-w-0'}>
                        <Link to={`/server/${server.id}`} className={"block truncate text-sm font-medium no-underline hover:underline after:absolute after:inset-0 after:content-['']"}>
                            {server.name}
                        </Link>
                        <p className={'truncate text-xs text-mute'}>
                            {state.charAt(0).toUpperCase() + state.slice(1).replace(/_/g, ' ')}
                            </p>
                    </div>
                    {shared && <SharedTag />}
                </div>
                <Meters server={server} stats={stats} running={stats?.status === 'running' && !blocked} />
                <div className={'sp-split-actions'}>
                    {state !== 'unknown' && can(stopped ? 'control.start' : 'control.stop') && (
                        <button
                            type={'button'}
                            className={'btn btn-sm !px-2.5'}
                            disabled={busy || (stopped && blocked)}
                            aria-label={`${stopped ? 'Start' : 'Stop'} ${server.name}`}
                            onClick={() => power(stopped ? 'start' : 'stop')}
                        >
                            {stopped ? <Play size={14} /> : <Square size={13} />}
                        </button>
                    )}
                    {can('control.console') && (
                        <Link to={`/server/${server.id}`} className={'btn btn-ghost btn-sm !px-2.5'} aria-label={`Open console for ${server.name}`}>
                            <Terminal size={15} />
                        </Link>
                    )}
                </div>
            </div>
        </li>
    );
};
