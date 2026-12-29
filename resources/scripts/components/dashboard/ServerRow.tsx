import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { Server } from '@/api/server/getServer';
import { ServerStats } from '@/api/server/getServerResourceUsage';
import http from '@/api/http';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import { Play, Restart, Server as ServerIcon, Square, Terminal } from '@/components/smokepane/Icons';

export const stateOf = (server: Server, stats?: ServerStats): string =>
    server.status ||
    (server.isTransferring ? 'transferring' : server.isNodeUnderMaintenance ? 'maintenance' : stats?.isSuspended ? 'suspended' : stats?.status || 'offline');

const badge = (state: string) =>
    state === 'suspended' || state === 'install_failed' || state === 'reinstall_failed' ? 'expired' : state === 'running' || state === 'offline' || state === 'starting' || state === 'stopping' ? state : 'queued';

interface Props {
    server: Server;
    stats?: ServerStats;
    list: boolean;
    reload: () => void;
}

export default ({ server, stats, list, reload }: Props) => {
    const [busy, setBusy] = useState(false);
    const blocked = !!server.status || server.isTransferring || server.isNodeUnderMaintenance || !!stats?.isSuspended;
    const state = stateOf(server, stats);

    const power = (signal: 'start' | 'stop' | 'restart') => {
        setBusy(true);
        http.post(`/api/client/servers/${server.uuid}/power`, { signal })
            .then(() => new Promise((resolve) => setTimeout(resolve, 1500)))
            .then(reload)
            .catch(console.error)
            .then(() => setBusy(false));
    };

    const address = server.allocations
        .filter((a) => a.isDefault)
        .map((a) => `${a.alias || ip(a.ip)}:${a.port}`)
        .join(', ');

    const icon = (
        <span aria-hidden className={'grid shrink-0 place-items-center rounded-lg bg-white/10 p-1.5 text-bone/80'}>
            <ServerIcon size={list ? 18 : 20} />
        </span>
    );
    const status = <span data-status={badge(state)}>{state.charAt(0).toUpperCase() + state.slice(1).replace(/_/g, ' ')}</span>;
    const title = (
        <Link to={`/server/${server.id}`} className={`no-underline after:absolute after:inset-0 after:content-[''] ${list ? '' : 'after:rounded-panel'}`}>
            {server.name}
        </Link>
    );
    const running = stats?.status === 'running' && !blocked;
    const used = stats?.memoryUsageInBytes || 0;
    const max = mbToBytes(server.limits.memory);
    const percent = max ? Math.min(100, Math.round((used / max) * 100)) : 0;
    const chip = <span className={'chip'}>{server.node}</span>;
    const meta = (
        <div>
            <span
                className={`mini-bar ${running ? 'running' : badge(state) === 'expired' ? 'expired' : ''}`}
                role={'img'}
                aria-label={`${bytesToString(used)} of memory in use`}
            >
                <i style={{ width: `${percent}%` }} />
            </span>
            <p className={'mt-2 flex h-6 items-center justify-between gap-x-3 text-sm text-mute'}>
                <span className={'min-w-0 truncate'}>{running ? `${bytesToString(used)}${max ? ` of ${bytesToString(max)}` : ''}` : address}</span>
                {running && <span className={'shrink-0 font-mono text-xs'}>{(stats?.cpuUsagePercent || 0).toFixed(1)}% CPU</span>}
            </p>
        </div>
    );
    const controls = (
        <div className={'bot-controls relative z-10'}>
            {state === 'offline' || blocked ? (
                <button type={'button'} className={'btn btn-sm'} disabled={busy || blocked} onClick={() => power('start')}>
                    <Play size={14} /> Start
                </button>
            ) : (
                <>
                    <button type={'button'} className={'btn btn-sm'} disabled={busy} onClick={() => power('restart')}>
                        <Restart size={14} /> Restart
                    </button>
                    <button type={'button'} className={'btn btn-sm'} disabled={busy} onClick={() => power('stop')}>
                        <Square size={13} /> Stop
                    </button>
                </>
            )}
            <Link to={`/server/${server.id}`} className={'btn btn-ghost btn-sm !px-2.5'} title={'Console'} aria-label={`Open console for ${server.name}`}>
                <Terminal size={15} />
            </Link>
        </div>
    );

    return list ? (
        <li className={'relative grid items-center gap-x-4 gap-y-3 px-4 py-3.5 transition-colors hover:bg-white/[0.04] md:grid-cols-[minmax(0,1fr)_minmax(9rem,12rem)_auto]'}>
            <div className={'flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1'}>
                {icon}
                <h3 className={'min-w-0 max-w-full truncate'}>{title}</h3>
                {chip}
                {status}
            </div>
            {meta}
            <div className={'flex items-center md:justify-end'}>{controls}</div>
        </li>
    ) : (
        <li className={'glass group relative flex flex-col gap-4 rounded-panel p-5 transition-[border-color] hover:border-white/25'}>
            <div className={'flex items-start justify-between gap-3'}>
                <div className={'flex min-w-0 items-center gap-3'}>
                    {icon}
                    <div className={'min-w-0'}>
                        <h3 className={'truncate text-lg'}>{title}</h3>
                        <div className={'mt-0.5 flex flex-wrap items-center gap-1.5'}>{chip}</div>
                    </div>
                </div>
                {status}
            </div>
            {meta}
            <div className={'mt-auto flex items-end'}>{controls}</div>
        </li>
    );
};
