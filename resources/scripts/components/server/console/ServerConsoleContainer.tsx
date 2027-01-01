import React, { memo, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import isEqual from 'react-fast-compare';
import Spinner from '@/components/elements/Spinner';
import Features from '@feature/Features';
import Console from '@/components/server/console/Console';
import StatGraphs from '@/components/server/console/StatGraphs';
import { Alert } from '@/components/elements/alert';
import { Dialog } from '@/components/elements/dialog';
import CopyOnClick from '@/components/elements/CopyOnClick';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import useWebsocketEvent from '@/plugins/useWebsocketEvent';
import { bytesToString, ip, mbToBytes } from '@/lib/formatters';
import { capitalize } from '@/lib/strings';
import useAddresses from '@/components/smokepane/addresses';
import UptimeDuration from '@/components/server/UptimeDuration';
import { ChevronLeft, Play, Restart, Square, X } from '@/components/smokepane/Icons';

export type PowerAction = 'start' | 'stop' | 'restart' | 'kill';

type Stats = Record<'memory' | 'cpu' | 'disk' | 'uptime' | 'rx' | 'tx', number>;

const Chip = ({ label, children, ratio }: { label: string; children: React.ReactNode; ratio?: number }) => (
    <div className={'stat-chip'}>
        <dt className={'text-mute'}>{label}</dt>
        <dd className={'truncate'}>{children}</dd>
        <span className={'mini-bar'} aria-hidden>
            <i data-hot={(ratio || 0) >= 0.85 || undefined} style={{ width: `${Math.min(100, (ratio || 0) * 100)}%` }} />
        </span>
    </div>
);

type Sample = { cpu: number; memory: number };

const SAMPLES = 60;

// Both series are percentages of the server's limit, so they share one scale.
const UptimeGraph = ({ history, label }: { history: Sample[]; label: React.ReactNode }) => {
    const limits = ServerContext.useStoreState((state) => state.server.data!.limits);
    const cpu = history.map((h) => (h.cpu / (limits.cpu || 100)) * 100);
    const memory = history.map((h) => (limits.memory ? (h.memory / mbToBytes(limits.memory)) * 100 : 0));
    const top = limits.cpu ? 100 : Math.max(100, ...cpu);
    const points = (values: number[], max: number) =>
        values.map((v, i) => `${SAMPLES - values.length + i},${38 - (Math.min(v, max) / max) * 36}`).join(' ');

    return (
        <div className={'stat-chip sp-uptime'}>
            <dt className={'text-mute'}>Uptime</dt>
            <dd className={'truncate'}>{label}</dd>
            <dd className={'sp-graph'}>
                {history.length > 1 ? (
                    <svg viewBox={`0 0 ${SAMPLES - 1} 40`} preserveAspectRatio={'none'} role={'img'} aria-label={'CPU and memory use over the last minute'}>
                        <polyline className={'sp-line-cpu'} points={points(cpu, top)} />
                        <polyline className={'sp-line-ram'} points={points(memory, 100)} />
                    </svg>
                ) : (
                    <span>No activity yet</span>
                )}
            </dd>
            <dd className={'sp-legend'}>
                <span data-series={'cpu'}>CPU</span>
                <span data-series={'ram'}>Memory</span>
            </dd>
        </div>
    );
};

const useStats = () => {
    const [history, setHistory] = useState<Sample[]>([]);
    const [stats, setStats] = useState<Stats>({ memory: 0, cpu: 0, disk: 0, uptime: 0, tx: 0, rx: 0 });
    const status = ServerContext.useStoreState((state) => state.status.value);
    const connected = ServerContext.useStoreState((state) => state.socket.connected);
    const instance = ServerContext.useStoreState((state) => state.socket.instance);
    useEffect(() => {
        if (connected && instance) instance.send(SocketRequest.SEND_STATS);
    }, [instance, connected]);

    useEffect(() => {
        if (status === 'offline') setHistory([]);
    }, [status]);

    useWebsocketEvent(SocketEvent.STATS, (data) => {
        try {
            const s = JSON.parse(data);
            setHistory((h) => [...h.slice(1 - SAMPLES), { cpu: s.cpu_absolute, memory: s.memory_bytes }]);
            setStats({
                memory: s.memory_bytes,
                cpu: s.cpu_absolute,
                disk: s.disk_bytes,
                tx: s.network.tx_bytes,
                rx: s.network.rx_bytes,
                uptime: s.uptime || 0,
            });
        } catch (e) {
            /* ignore malformed frames */
        }
    });

    return { stats, history };
};

const Resources = ({ stats, history }: { stats: Stats; history: Sample[] }) => {
    const status = ServerContext.useStoreState((state) => state.status.value);
    const limits = ServerContext.useStoreState((state) => state.server.data!.limits);
    const off = !status || status === 'offline';
    const limit = (mb: number) => (mb ? bytesToString(mbToBytes(mb)) : '∞');

    return (
        <dl className={'flex min-w-0 flex-1 flex-wrap gap-3'}>
            <Chip label={'CPU'} ratio={limits.cpu && !off ? stats.cpu / limits.cpu : 0}>
                {off ? 'Offline' : `${stats.cpu.toFixed(1)}% / ${limits.cpu ? `${limits.cpu}%` : '∞'}`}
            </Chip>
            <Chip label={'Memory'} ratio={limits.memory && !off ? stats.memory / mbToBytes(limits.memory) : 0}>
                {off ? 'Offline' : `${bytesToString(stats.memory)} / ${limit(limits.memory)}`}
            </Chip>
            <UptimeGraph
                history={off ? [] : history}
                label={stats.uptime > 0 && !off ? <UptimeDuration uptime={stats.uptime / 1000} /> : capitalize(status || 'offline')}
            />
        </dl>
    );
};

const Details = ({ stats }: { stats: Stats }) => {
    const server = ServerContext.useStoreState((state) => state.server.data!);
    const match = server.allocations.find((a) => a.isDefault);
    const subdomain = useAddresses()[server.uuid];
    const address = subdomain || (match ? `${match.alias || ip(match.ip)}:${match.port}` : 'n/a');
    const items = [
        ['Storage', `${bytesToString(stats.disk)} / ${server.limits.disk ? bytesToString(mbToBytes(server.limits.disk)) : '∞'}`],
        ['Node', server.node],
        ['Address', address],
        ['Image', server.dockerImage.split('/').pop() || '—'],
        ['Network in', bytesToString(stats.rx)],
        ['Network out', bytesToString(stats.tx)],
    ];

    return (
        <div className={'grid gap-2 border-t border-white/10 px-1 pt-3'}>
            <dl className={'grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-3'}>
                {items.map(([k, v]) => (
                    <div key={k} className={'min-w-0'} title={v}>
                        <dt className={'text-xs text-mute'}>{k}</dt>
                        <dd className={'truncate font-mono'}>
                            {k === 'Address' ? (
                                <CopyOnClick text={v}>
                                    <span>{v}</span>
                                </CopyOnClick>
                            ) : (
                                v
                            )}
                        </dd>
                    </div>
                ))}
            </dl>
            <div className={'flex min-w-0 items-center gap-2 rounded-ctl border border-white/10 bg-black/30 px-2 py-1.5'}>
                <span className={'shrink-0 text-xs text-mute'}>Startup</span>
                <code className={'min-w-0 flex-1 truncate text-xs'} title={server.invocation}>
                    {server.invocation || '—'}
                </code>
            </div>
        </div>
    );
};

const Power = () => {
    const [confirm, setConfirm] = useState(false);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const instance = ServerContext.useStoreState((state) => state.socket.instance);
    const send = (action: PowerAction) => {
        setConfirm(false);
        instance && instance.send('set state', action);
    };

    useEffect(() => {
        if (status === 'offline') setConfirm(false);
    }, [status]);

    return (
        <Can action={['control.start', 'control.stop', 'control.restart']} matchAny>
            <div className={'flex flex-1 flex-wrap content-center items-center justify-center gap-2 py-2'}>
                <Dialog.Confirm open={confirm} hideCloseIcon onClose={() => setConfirm(false)} title={'Forcibly Stop Process'} confirm={'Continue'} onConfirmed={() => send('kill')}>
                    Forcibly stopping a server can lead to data corruption.
                </Dialog.Confirm>
                <Can action={'control.start'}>
                    <button type={'button'} className={'btn btn-primary'} disabled={status !== 'offline'} onClick={() => send('start')}>
                        <Play size={14} /> Start
                    </button>
                </Can>
                <Can action={'control.restart'}>
                    <button type={'button'} className={'btn'} disabled={!status || status === 'offline'} onClick={() => send('restart')}>
                        <Restart size={14} /> Restart
                    </button>
                </Can>
                <Can action={'control.stop'}>
                    <button type={'button'} className={'btn'} disabled={!status || status === 'offline'} onClick={() => send('stop')}>
                        <Square size={13} /> Stop
                    </button>
                    <button type={'button'} className={'btn'} data-danger disabled={!status || status === 'offline'} onClick={() => setConfirm(true)}>
                        <X size={14} /> Kill
                    </button>
                </Can>
            </div>
        </Can>
    );
};

const ServerConsoleContainer = () => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);
    const description = ServerContext.useStoreState((state) => state.server.data!.description);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const { stats, history } = useStats();
    const isInstalling = ServerContext.useStoreState((state) => state.server.isInstalling);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const eggFeatures = ServerContext.useStoreState((state) => state.server.data!.eggFeatures, isEqual);
    const maintenance = ServerContext.useStoreState((state) => state.server.data!.isNodeUnderMaintenance);
    const state = status || 'offline';

    return (
        <ServerContentBlock title={'Console'}>
            {(maintenance || isInstalling || isTransferring) && (
                <Alert type={'warning'} className={'mb-4'}>
                    {maintenance
                        ? 'The node of this server is currently under maintenance and all actions are unavailable.'
                        : isInstalling
                        ? 'This server is currently running its installation process and most actions are unavailable.'
                        : 'This server is currently being transferred to another node and all actions are unavailable.'}
                </Alert>
            )}
            <div className={'mb-6 min-w-0'}>
                <Link to={'/'} className={'mb-2 inline-flex items-center gap-1 text-sm text-mute no-underline'}>
                    <ChevronLeft size={18} /> Your servers
                </Link>
                <div className={'flex flex-wrap items-center gap-3'}>
                    <h1 className={'break-words'}>{name}</h1>
                    <span data-status={state}>{capitalize(state)}</span>
                </div>
                {description && <p className={'mt-2 text-mute'}>{description}</p>}
            </div>
            <div className={'mb-4 flex flex-wrap items-stretch justify-between gap-3'}>
                <Resources stats={stats} history={history} />
                <div className={'glass flex min-w-0 flex-col justify-between gap-3 self-stretch rounded-row p-2 lg:max-w-[38rem]'}>
                    <Power />
                    <Details stats={stats} />
                </div>
            </div>
            <Spinner.Suspense size={'small'}>
                <Console />
            </Spinner.Suspense>
            <section className={'mt-10'}>
                <h2 className={'mb-4'}>Resource graphs</h2>
                <div className={'grid grid-cols-1 gap-4 md:grid-cols-3'}>
                    <Spinner.Suspense size={'small'}>
                        <StatGraphs />
                    </Spinner.Suspense>
                </div>
            </section>
            <Features enabled={eggFeatures} />
        </ServerContentBlock>
    );
};

export default memo(ServerConsoleContainer, isEqual);
