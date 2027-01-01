import EnvNotice from '@/components/server/addons/EnvNotice';
import EggIcon from '@/components/smokepane/EggIcon';
import TransferListener from '@/components/server/TransferListener';
import React, { lazy, useEffect, useState } from 'react';
import { NavLink, Route, Switch, useRouteMatch } from 'react-router-dom';
import Shell from '@/components/smokepane/Shell';
import { arrange, MenuIcon, MenuItem, MenuLink, useMenu } from '@/components/smokepane/menu';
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
import LowResourceGate from '@/components/server/LowResourceGate';
import ConflictStateRenderer from '@/components/server/ConflictStateRenderer';
import PermissionRoute from '@/components/elements/PermissionRoute';
import routes from '@/routers/routes';
import useConfig from '@/components/smokepane/config';

const BedrockContainer = lazy(() => import('@/components/server/addons/BedrockContainer'));
const BandwidthContainer = lazy(() => import('@/components/server/addons/BandwidthContainer'));
const ConfigsContainer = lazy(() => import('@/components/server/addons/ConfigsContainer'));
const PluginsContainer = lazy(() => import('@/components/server/addons/PluginsContainer'));
const ProxiesContainer = lazy(() => import('@/components/server/addons/ProxiesContainer'));
const ModsContainer = lazy(() => import('@/components/server/addons/ModsContainer'));
const ModpacksContainer = lazy(() => import('@/components/server/addons/ModpacksContainer'));
const SplitterContainer = lazy(() => import('@/components/server/addons/SplitterContainer'));
const ImporterContainer = lazy(() => import('@/components/server/addons/ImporterContainer'));
const SubdomainsContainer = lazy(() => import('@/components/server/addons/SubdomainsContainer'));
const PlayersContainer = lazy(() => import('@/components/server/addons/PlayersContainer'));
const EnvironmentContainer = lazy(() => import('@/components/server/addons/EnvironmentContainer'));
const VersionsContainer = lazy(() => import('@/components/server/addons/VersionsContainer'));

const MinecraftContainer = lazy(() => import('@/components/server/addons/MinecraftContainer'));
const WiperContainer = lazy(() => import('@/components/server/addons/WiperContainer'));

const addons = [
    { path: '/minecraft', name: 'Minecraft', permission: 'file.read-content', component: MinecraftContainer },
    { path: '/wiper', name: 'Wiper', permission: 'schedule.read', component: WiperContainer },
    { path: '/addons', name: 'Addons', permission: 'file.create', component: BedrockContainer },
    { path: '/bandwidth', name: 'Bandwidth', permission: '*', component: BandwidthContainer },
    { path: '/configs', name: 'Configs', permission: 'file.read-content', component: ConfigsContainer },
    { path: '/environment', name: 'Environment', permission: '*', component: EnvironmentContainer },
    { path: '/players', name: 'Players', permission: 'file.read-content', component: PlayersContainer },
    { path: '/importer', name: 'Importer', permission: 'file.create', component: ImporterContainer },
    { path: '/subdomains', name: 'Subdomains', permission: 'allocation.read', component: SubdomainsContainer },
    { path: '/plugins', name: 'Plugins', permission: 'file.create', component: PluginsContainer },
    { path: '/proxies', name: 'Proxies', permission: 'allocation.read', component: ProxiesContainer },
    { path: '/mods', name: 'Mods', permission: 'file.create', component: ModsContainer },
    { path: '/modpacks', name: 'Modpacks', permission: 'file.create', component: ModpacksContainer },
    { path: '/versions', name: 'Versions', permission: 'file.create', component: VersionsContainer },
    { path: '/splitter', name: 'Splitter', permission: '*', component: SplitterContainer },
];
const allPages = [...routes.server, ...addons];

const sections: [string, string[]][] = [
    ['Server', ['Console', 'Players', 'Activity', 'Bandwidth']],
    ['Files and data', ['Files', 'Configs', 'Databases', 'Backups', 'Importer']],
    ['Content', ['Minecraft', 'Versions', 'Plugins', 'Mods', 'Modpacks', 'Addons']],
    ['Network', ['Network', 'Subdomains', 'Proxies']],
    ['Configuration', ['Startup', 'Environment', 'Schedules', 'Wiper']],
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
    Proxies: I.Sitemap,
    Mods: I.Box,
    Modpacks: I.Package,
    Addons: I.Box,
    Network: I.Network,
    Subdomains: I.Link2,
    Startup: I.Rocket,
    Environment: I.Key,
    Schedules: I.Calendar,
    Wiper: I.History,
    Minecraft: I.Box,
    Users: I.Users,
    Splitter: I.Server,
    Settings: I.Settings,
};

// Route names stay short: menu settings and feature switches are keyed by them.
const fullNames: Record<string, string> = {
    Players: 'Player Manager',
    Files: 'File Manager',
    Configs: 'Config Editor',
    Importer: 'Server Importer',
    Versions: 'Version Changer',
    Plugins: 'Plugin Installer',
    Mods: 'Mod Installer',
    Modpacks: 'Modpack Installer',
    Proxies: 'Reverse Proxy',
    Environment: 'Environment Variables',
    Wiper: 'Server Wiper',
    Splitter: 'Server Splitter',
};

export default () => {
    const match = useRouteMatch<{ id: string }>();
    const location = useLocation();
    const menu = useMenu();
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
        return config[key] !== false && (!['plugins', 'mods', 'modpacks', 'versions', 'addons'].includes(key) || installers[key]);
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
        const groups = arrange(
            [['', ['back']], ...sections, ['', ['manage']]],
            menu.sidebars.server
        );

        const render = (item: MenuItem): React.ReactNode => {
            if (item.url) return <MenuLink key={item.key} item={item} menu={menu} collapsed={collapsed} />;
            const custom = item.icon && menu.icons[item.icon];
            const icon = (Icon: typeof I.Server) => (custom ? <MenuIcon path={custom} /> : <Icon size={17} />);
            const text = (name: string) => <span className={'side-text'}>{item.label || name}</span>;

            if (item.key === 'back') {
                return (
                    <NavLink key={item.key} to={'/'} exact className={'side-link'}>
                        {icon(I.ChevronLeft)} {text('Dashboard')}
                    </NavLink>
                );
            }
            if (item.key === 'manage') {
                return rootAdmin && serverId ? (
                    <a key={item.key} href={`/admin/servers/view/${serverId}`} target={'_blank'} rel={'noreferrer'} className={'side-link'}>
                        {icon(I.Shield)} {text('Manage in admin')}
                    </a>
                ) : null;
            }
            const route = uuid ? pages.find((r) => r.name === item.key) : undefined;
            if (!route) return null;
            const link = (
                <NavLink to={to(route.path, true)} exact={route.exact} className={'side-link'} title={collapsed ? item.label || fullNames[route.name!] || route.name : undefined}>
                    {icon(icons[route.name!] || I.Server)} {text(fullNames[route.name!] || route.name!)}
                </NavLink>
            );
            return route.permission ? (
                <Can key={item.key} action={route.permission} matchAny>
                    {link}
                </Can>
            ) : (
                <React.Fragment key={item.key}>{link}</React.Fragment>
            );
        };

        const here = (item: MenuItem) => {
            const route = pages.find((r) => r.name === item.key);
            if (!route) return false;
            // The console lives at the server's root, so it only counts as current on an exact match.
            return route.path === '/'
                ? location.pathname.replace(/\/$/, '') === match.url.replace(/\/$/, '')
                : location.pathname.startsWith(to(route.path, true));
        };

        const section = ({ label, items }: { label: string; items: MenuItem[] }, index: number) => {
            const shown = items.filter((i) => !i.hidden);
            const nodes = shown.map(render).filter(Boolean);
            if (!nodes.length) return null;
            if (!label) {
                return (
                    <div key={index} className={index ? 'mt-3 border-t border-white/[0.08] pt-3' : ''}>
                        {nodes}
                    </div>
                );
            }
            // The icon-only rail has no headings, and the current page is never hidden.
            const open = collapsed || shown.some(here) || !folded.includes(label);

            return (
                <div key={index + label} className={'side-group'}>
                    <button type={'button'} className={'side-label side-fold'} aria-expanded={open} onClick={() => fold(label)}>
                        <span className={'side-text'}>{label}</span>
                        <I.ChevronDown size={14} className={'side-text'} />
                    </button>
                    <div hidden={!open}>{nodes}</div>
                </div>
            );
        };
        // An unheaded first group (the way back, by default) sits above the server name.
        const lead = groups[0]?.label ? 0 : 1;

        return (
            <nav className={'mt-2 min-h-0 flex-1 overflow-y-auto pb-2'}>
                {groups.slice(0, lead).map(section)}
                <div className={'bot-head'}>
                    <span className={'side-initial !flex'} aria-hidden>
                        <EggIcon uuid={uuid} name={name || '..'} />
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
                {groups.slice(lead).map((group, i) => section(group, i + lead))}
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
                    <EnvNotice />
                    <WebsocketHandler />
                    {inConflictState && (!rootAdmin || (rootAdmin && !location.pathname.endsWith(`/server/${id}`))) ? (
                        <ConflictStateRenderer />
                    ) : (
                        <ErrorBoundary>
                            <LowResourceGate key={uuid}>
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
                            </LowResourceGate>
                        </ErrorBoundary>
                    )}
                </>
            )}
        </Shell>
    );
};
