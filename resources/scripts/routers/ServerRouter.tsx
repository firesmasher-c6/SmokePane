import TransferListener from '@/components/server/TransferListener';
import React, { lazy, useEffect, useState } from 'react';
import { NavLink, Route, Switch, useRouteMatch } from 'react-router-dom';
import Shell from '@/components/smokepane/Shell';
import * as I from '@/components/smokepane/Icons';
import TransitionRouter from '@/TransitionRouter';
import WebsocketHandler from '@/components/server/WebsocketHandler';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import Spinner from '@/components/elements/Spinner';
import { NotFound, ServerError } from '@/components/elements/ScreenBlock';
import http, { httpErrorToHuman } from '@/api/http';
import { useStoreState } from 'easy-peasy';
import InstallListener from '@/components/server/InstallListener';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { useLocation } from 'react-router';
import ConflictStateRenderer from '@/components/server/ConflictStateRenderer';
import PermissionRoute from '@/components/elements/PermissionRoute';
import routes from '@/routers/routes';
import useConfig from '@/components/smokepane/config';

const BedrockContainer = lazy(() => import('@/components/server/addons/BedrockContainer'));
const BandwidthContainer = lazy(() => import('@/components/server/addons/BandwidthContainer'));
const ConfigsContainer = lazy(() => import('@/components/server/addons/ConfigsContainer'));
const PluginsContainer = lazy(() => import('@/components/server/addons/PluginsContainer'));
const ModpacksContainer = lazy(() => import('@/components/server/addons/ModpacksContainer'));
const SplitterContainer = lazy(() => import('@/components/server/addons/SplitterContainer'));
const ImporterContainer = lazy(() => import('@/components/server/addons/ImporterContainer'));
const SubdomainsContainer = lazy(() => import('@/components/server/addons/SubdomainsContainer'));
const PlayersContainer = lazy(() => import('@/components/server/addons/PlayersContainer'));
const EnvironmentContainer = lazy(() => import('@/components/server/addons/EnvironmentContainer'));
const VersionsContainer = lazy(() => import('@/components/server/addons/VersionsContainer'));

const addons = [
    { path: '/addons', name: 'Addons', permission: 'file.create', component: BedrockContainer },
    { path: '/bandwidth', name: 'Bandwidth', permission: '*', component: BandwidthContainer },
    { path: '/configs', name: 'Configs', permission: 'file.read-content', component: ConfigsContainer },
    { path: '/environment', name: 'Environment', permission: '*', component: EnvironmentContainer },
    { path: '/players', name: 'Players', permission: 'file.read-content', component: PlayersContainer },
    { path: '/importer', name: 'Importer', permission: 'file.create', component: ImporterContainer },
    { path: '/subdomains', name: 'Subdomains', permission: 'allocation.read', component: SubdomainsContainer },
    { path: '/plugins', name: 'Plugins', permission: 'file.create', component: PluginsContainer },
    { path: '/modpacks', name: 'Modpacks', permission: 'file.create', component: ModpacksContainer },
    { path: '/versions', name: 'Versions', permission: 'file.create', component: VersionsContainer },
    { path: '/splitter', name: 'Splitter', permission: '*', component: SplitterContainer },
];
const allPages = [...routes.server, ...addons];

const sections: [string, string[]][] = [
    ['Server', ['Console', 'Players', 'Activity', 'Bandwidth']],
    ['Files and data', ['Files', 'Configs', 'Databases', 'Backups', 'Importer']],
    ['Content', ['Versions', 'Plugins', 'Modpacks', 'Addons']],
    ['Network', ['Network', 'Subdomains']],
    ['Configuration', ['Startup', 'Environment', 'Schedules']],
    ['Manage', ['Users', 'Splitter', 'Settings']],
];

const FOLDED = 'smokepane:sidebar-folded';

const readFolded = (): string[] => {
    try {
        const saved = JSON.parse(localStorage.getItem(FOLDED) || '[]');
        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
};

const icons: Record<string, typeof I.Server> = {
    Console: I.Terminal,
    Players: I.Users,
    Activity: I.History,
    Bandwidth: I.Gauge,
    Files: I.Folder,
    Configs: I.FileText,
    Databases: I.Database,
    Backups: I.Archive,
    Importer: I.Download,
    Versions: I.Layers,
    Plugins: I.Puzzle,
    Modpacks: I.Package,
    Addons: I.Box,
    Network: I.Network,
    Subdomains: I.Link2,
    Startup: I.Rocket,
    Environment: I.Key,
    Schedules: I.Calendar,
    Users: I.Users,
    Splitter: I.Server,
    Settings: I.Settings,
};

export default () => {
    const match = useRouteMatch<{ id: string }>();
    const location = useLocation();
    const config: Record<string, unknown> = useConfig();

    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [error, setError] = useState('');
    const [folded, setFolded] = useState(readFolded);

    const fold = (label: string) =>
        setFolded((list) => {
            const next = list.includes(label) ? list.filter((l) => l !== label) : [...list, label];
            try {
                localStorage.setItem(FOLDED, JSON.stringify(next));
            } catch {
                /* storage unavailable */
            }
            return next;
        });

    const id = ServerContext.useStoreState((state) => state.server.data?.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const inConflictState = ServerContext.useStoreState((state) => state.server.inConflictState);
    const name = ServerContext.useStoreState((state) => state.server.data?.name);
    const node = ServerContext.useStoreState((state) => state.server.data?.node);
    const serverId = ServerContext.useStoreState((state) => state.server.data?.internalId);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const getServer = ServerContext.useStoreActions((actions) => actions.server.getServer);
    const clearServerState = ServerContext.useStoreActions((actions) => actions.clearServerState);

    const [installers, setInstallers] = useState<Record<string, boolean>>({});
    useEffect(() => {
        setInstallers({});
        if (!uuid) return;
        http.get(`/api/client/servers/${uuid}/installers`)
            .then(({ data }) => setInstallers(data))
            .catch(() => undefined);
    }, [uuid]);
    const pages = allPages.filter((p) => {
        const key = p.name?.toLowerCase() || '';
        return config[key] !== false && (!['plugins', 'modpacks', 'versions', 'addons'].includes(key) || installers[key]);
    });

    const to = (value: string, url = false) => {
        if (value === '/') {
            return url ? match.url : match.path;
        }
        return `${(url ? match.url : match.path).replace(/\/*$/, '')}/${value.replace(/^\/+/, '')}`;
    };

    useEffect(
        () => () => {
            clearServerState();
        },
        []
    );

    useEffect(() => {
        setError('');

        getServer(match.params.id).catch((error) => {
            console.error(error);
            setError(httpErrorToHuman(error));
        });

        return () => {
            clearServerState();
        };
    }, [match.params.id]);

    const nav = (collapsed: boolean) => {
        const link = (route: typeof routes.server[number]) => {
            const Icon = icons[route.name!] || I.Server;
            return (
                <NavLink to={to(route.path, true)} exact={route.exact} className={'side-link'} title={collapsed ? route.name : undefined}>
                    <Icon size={17} /> <span className={'side-text'}>{route.name}</span>
                </NavLink>
            );
        };

        return (
            <nav className={'mt-2 min-h-0 flex-1 overflow-y-auto pb-2'}>
                <NavLink to={'/'} exact className={'side-link'}>
                    <I.ChevronLeft size={17} /> <span className={'side-text'}>Dashboard</span>
                </NavLink>
                <div className={'bot-head'}>
                    <span className={'side-initial !flex'} aria-hidden>
                        {(name || '..').slice(0, 2)}
                    </span>
                    <span className={'side-text min-w-0 flex-1'}>
                        <span className={'block truncate text-sm font-semibold text-bone'}>{name || 'Loading…'}</span>
                        <span className={'block truncate text-xs text-mute'}>{node}</span>
                    </span>
                    <span
                        className={
                            'dot ' +
                            (status === 'running' ? 'bg-status-running' : status === 'starting' || status === 'stopping' ? 'bg-status-busy' : 'bg-status-offline')
                        }
                        role={'img'}
                        aria-label={status || 'offline'}
                    />
                </div>
                {uuid &&
                    sections.map(([label, names]) => {
                        const found = names.map((n) => pages.find((r) => r.name === n)).filter((r): r is typeof routes.server[number] => !!r);
                        if (!found.length) return null;
                        // The icon-only rail has no headings, and the current page is never hidden.
                        const current = found.some((r) => r.path !== '/' && location.pathname.startsWith(to(r.path, true)));
                        const here = current || (names.includes('Console') && location.pathname.replace(/\/$/, '') === match.url.replace(/\/$/, ''));
                        const open = collapsed || here || !folded.includes(label);

                        return (
                            <div key={label} className={'side-group'}>
                                <button type={'button'} className={'side-label side-fold'} aria-expanded={open} onClick={() => fold(label)}>
                                    <span className={'side-text'}>{label}</span>
                                    <I.ChevronDown size={14} className={'side-text'} />
                                </button>
                                <div hidden={!open}>
                                    {found.map((route) =>
                                        route.permission ? (
                                            <Can key={route.path} action={route.permission} matchAny>
                                                {link(route)}
                                            </Can>
                                        ) : (
                                            <React.Fragment key={route.path}>{link(route)}</React.Fragment>
                                        )
                                    )}
                                </div>
                            </div>
                        );
                    })}
                {rootAdmin && serverId && (
                    <div className={'mt-3 border-t border-white/[0.08] pt-3'}>
                        <a href={`/admin/servers/view/${serverId}`} target={'_blank'} rel={'noreferrer'} className={'side-link'}>
                            <I.Shield size={17} /> <span className={'side-text'}>Manage in admin</span>
                        </a>
                    </div>
                )}
            </nav>
        );
    };

    return (
        <Shell key={'server-router'} nav={nav}>
            {!uuid || !id ? (
                error ? (
                    <ServerError message={error} />
                ) : (
                    <Spinner size={'large'} centered />
                )
            ) : (
                <>
                    <InstallListener />
                    <TransferListener />
                    <WebsocketHandler />
                    {inConflictState && (!rootAdmin || (rootAdmin && !location.pathname.endsWith(`/server/${id}`))) ? (
                        <ConflictStateRenderer />
                    ) : (
                        <ErrorBoundary>
                            <TransitionRouter>
                                <Switch location={location}>
                                    {pages.map(({ path, permission, component: Component }) => (
                                        <PermissionRoute key={path} permission={permission} path={to(path)} exact>
                                            <Spinner.Suspense>
                                                <Component />
                                            </Spinner.Suspense>
                                        </PermissionRoute>
                                    ))}
                                    <Route path={'*'} component={NotFound} />
                                </Switch>
                            </TransitionRouter>
                        </ErrorBoundary>
                    )}
                </>
            )}
        </Shell>
    );
};
