import React, { useEffect, useState } from 'react';
import { NavLink, Route, Switch } from 'react-router-dom';
import { useLocation } from 'react-router';
import { useStoreState } from 'easy-peasy';
import DashboardContainer from '@/components/dashboard/DashboardContainer';
import { NotFound } from '@/components/elements/ScreenBlock';
import TransitionRouter from '@/TransitionRouter';
import Spinner from '@/components/elements/Spinner';
import routes from '@/routers/routes';
import getServers from '@/api/getServers';
import getServerResourceUsage from '@/api/server/getServerResourceUsage';
import { Server } from '@/api/server/getServer';
import Shell from '@/components/smokepane/Shell';
import { arrange, MenuIcon, MenuItem, MenuLink, useMenu } from '@/components/smokepane/menu';
import { EyeOff, History, Key, LayoutGrid, Shield, Terminal, User } from '@/components/smokepane/Icons';

const icons: Record<string, typeof User> = { Account: User, 'API Credentials': Key, 'SSH Keys': Terminal, Activity: History };

export default () => {
    const location = useLocation();
    const menu = useMenu();
    const rootAdmin = useStoreState((state) => state.user.data!.rootAdmin);
    const [servers, setServers] = useState<Server[]>([]);

    useEffect(() => {
        getServers({})
            .then((r) => setServers(r.items))
            .catch(console.error);
    }, []);

    const [states, setStates] = useState<Record<string, string>>({});

    useEffect(() => {
        let live = true;
        const pull = () =>
            servers.slice(0, 12).forEach((s) => {
                if (s.status) return;
                getServerResourceUsage(s.uuid)
                    .then((r) => live && setStates((all) => ({ ...all, [s.uuid]: r.status })))
                    .catch(() => undefined);
            });
        pull();
        const timer = setInterval(pull, 15000);
        return () => {
            live = false;
            clearInterval(timer);
        };
    }, [servers]);

    const dot = (s: Server) =>
        s.status || states[s.uuid] === 'starting' || states[s.uuid] === 'stopping'
            ? 'bg-status-busy'
            : states[s.uuid] === 'running'
            ? 'bg-status-running'
            : 'bg-status-offline';

    const nav = (collapsed: boolean) => {
        const accounts = routes.account.filter((route) => !!route.name);
        const groups = arrange(
            [
                ['Menu', ['dashboard', 'admin', 'privacy']],
                ['Your servers', ['servers']],
                ['Account', accounts.map((r) => `account:${r.name}`)],
            ],
            menu.sidebars.dashboard
        );

        const render = (item: MenuItem): React.ReactNode => {
            if (item.url) return <MenuLink key={item.key} item={item} menu={menu} collapsed={collapsed} />;
            const custom = item.icon && menu.icons[item.icon];
            const icon = (Icon: typeof User) => (custom ? <MenuIcon path={custom} /> : <Icon size={17} />);
            const text = (name: string) => <span className={'side-text'}>{item.label || name}</span>;
            const title = (name: string) => (collapsed ? item.label || name : undefined);

            if (item.key === 'dashboard') {
                return (
                    <NavLink key={item.key} to={'/'} exact className={'side-link'} title={title('Dashboard')}>
                        {icon(LayoutGrid)} {text('Dashboard')}
                    </NavLink>
                );
            }
            if (item.key === 'admin') {
                return rootAdmin ? (
                    <a key={item.key} href={'/admin'} className={'side-link'} title={title('Admin')}>
                        {icon(Shield)} {text('Admin')}
                    </a>
                ) : null;
            }
            if (item.key === 'privacy') {
                return location.pathname === '/' ? (
                    <button key={item.key} type={'button'} className={'side-link w-full'} title={title('Privacy Settings')} onClick={() => (window as any).smokepanePrivacy?.()}>
                        {icon(EyeOff)} {text('Privacy Settings')}
                    </button>
                ) : null;
            }
            if (item.key === 'servers') {
                return servers.length ? (
                    <React.Fragment key={item.key}>
                        {servers.slice(0, 12).map((s) => (
                            <NavLink key={s.uuid} to={`/server/${s.id}`} className={'side-link'} title={collapsed ? s.name : undefined}>
                                <span className={'side-initial'} aria-hidden>
                                    {s.name.slice(0, 2)}
                                </span>
                                <span className={'side-text min-w-0 truncate'}>{s.name}</span>
                                <span className={'dot ' + dot(s)} role={'img'} aria-label={s.status || states[s.uuid] || 'offline'} />
                            </NavLink>
                        ))}
                    </React.Fragment>
                ) : null;
            }
            const route = accounts.find((r) => `account:${r.name}` === item.key);
            if (!route) return null;
            const { path, name, exact = false } = route;
            return (
                <NavLink key={item.key} to={`/account/${path}`.replace('//', '/')} exact={exact} className={'side-link'} title={title(name!)}>
                    {icon(icons[name!] || User)} {text(name!)}
                </NavLink>
            );
        };

        return (
            <nav className={'mt-2 min-h-0 flex-1 overflow-y-auto pb-2'}>
                {groups.map((group, index) => {
                    const nodes = group.items.filter((i) => !i.hidden).map(render).filter(Boolean);
                    return nodes.length ? (
                        <div key={index}>
                            {group.label && <p className={'side-label'}>{group.label}</p>}
                            {nodes}
                        </div>
                    ) : null;
                })}
            </nav>
        );
    };

    return (
        <Shell nav={nav}>
            <TransitionRouter>
                <React.Suspense fallback={<Spinner centered />}>
                    <Switch location={location}>
                        <Route path={'/'} exact>
                            <DashboardContainer />
                        </Route>
                        {routes.account.map(({ path, component: Component }) => (
                            <Route key={path} path={`/account/${path}`.replace('//', '/')} exact>
                                <Component />
                            </Route>
                        ))}
                        <Route path={'*'}>
                            <NotFound />
                        </Route>
                    </Switch>
                </React.Suspense>
            </TransitionRouter>
        </Shell>
    );
};
