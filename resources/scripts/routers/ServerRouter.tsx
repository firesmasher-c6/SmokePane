import TransferListener from '@/components/server/TransferListener';
import React, { useEffect, useState } from 'react';
import { NavLink, Route, Switch, useRouteMatch } from 'react-router-dom';
import Shell from '@/components/smokepane/Shell';
import * as I from '@/components/smokepane/Icons';
import TransitionRouter from '@/TransitionRouter';
import WebsocketHandler from '@/components/server/WebsocketHandler';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import Spinner from '@/components/elements/Spinner';
import { NotFound, ServerError } from '@/components/elements/ScreenBlock';
import { httpErrorToHuman } from '@/api/http';
import { useStoreState } from 'easy-peasy';
import InstallListener from '@/components/server/InstallListener';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { useLocation } from 'react-router';
import ConflictStateRenderer from '@/components/server/ConflictStateRenderer';
import PermissionRoute from '@/components/elements/PermissionRoute';
import routes from '@/routers/routes';
import PluginsContainer from '@/components/server/addons/PluginsContainer';
import ModpacksContainer from '@/components/server/addons/ModpacksContainer';
import SplitterContainer from '@/components/server/addons/SplitterContainer';
import useConfig from '@/components/smokepane/config';
import VersionsContainer from '@/components/server/addons/VersionsContainer';

const addons = [
    { path: '/plugins', name: 'Plugins', permission: 'file.create', component: PluginsContainer },
    { path: '/modpacks', name: 'Modpacks', permission: 'file.create', component: ModpacksContainer },
    { path: '/versions', name: 'Versions', permission: 'file.create', component: VersionsContainer },
    { path: '/splitter', name: 'Splitter', permission: '*', component: SplitterContainer },
];
const allPages = [...routes.server, ...addons];

const sections: [string, string[]][] = [
    ['Monitor', ['Console', 'Activity']],
    ['Files and setup', ['Files', 'Databases', 'Network', 'Startup']],
    ['Automation', ['Schedules', 'Backups']],
    ['Minecraft', ['Versions', 'Plugins', 'Modpacks']],
    ['Manage', ['Users', 'Splitter', 'Settings']],
];

const icons: Record<string, typeof I.Server> = {
    Console: I.Terminal,
    Files: I.Folder,
    Databases: I.Database,
    Schedules: I.Calendar,
    Users: I.Users,
    Backups: I.Archive,
    Network: I.Network,
    Startup: I.Rocket,
    Settings: I.Settings,
    Activity: I.History,
    Plugins: I.Puzzle,
    Modpacks: I.Package,
    Versions: I.Layers,
    Splitter: I.Server,
};

export default () => {
    const match = useRouteMatch<{ id: string }>();
    const location = useLocation();
    const config: Record<string, unknown> = useConfig();
    const pages = allPages.filter((p) => config[p.name?.toLowerCase() || ''] !== false);

    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [error, setError] = useState('');

    const id = ServerContext.useStoreState((state) => state.server.data?.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data?.uuid);
    const inConflictState = ServerContext.useStoreState((state) => state.server.inConflictState);
    const name = ServerContext.useStoreState((state) => state.server.data?.name);
    const node = ServerContext.useStoreState((state) => state.server.data?.node);
    const serverId = ServerContext.useStoreState((state) => state.server.data?.internalId);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const getServer = ServerContext.useStoreActions((actions) => actions.server.getServer);
    const clearServerState = ServerContext.useStoreActions((actions) => actions.clearServerState);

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
                    sections.filter(([, names]) => pages.some((p) => names.includes(p.name || ''))).map(([label, names]) => (
                        <div key={label}>
                            <p className={'side-label'}>{label}</p>
                            {names.map((n) => {
                                const route = pages.find((r) => r.name === n);
                                if (!route) return null;
                                return route.permission ? (
                                    <Can key={route.path} action={route.permission} matchAny>
                                        {link(route)}
                                    </Can>
                                ) : (
                                    <React.Fragment key={route.path}>{link(route)}</React.Fragment>
                                );
                            })}
                        </div>
                    ))}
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
