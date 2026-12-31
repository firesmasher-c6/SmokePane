import EmptyState from '@/components/smokepane/EmptyState';
import React, { useState } from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import * as I from '@/components/smokepane/Icons';
import InstallModal, { Build } from './InstallModal';
import useConfig from '@/components/smokepane/config';
import { get, replace } from './lib';
import { PageHead, SearchBox } from './PageHead';

const FILL = 'https://fill.papermc.io/v3/projects';
const ICONS = 'https://cdn.jsdelivr.net/gh/selfhst/icons/svg';
const PURPUR = 'https://api.purpurmc.org/v2/purpur';
const MOJANG = 'https://piston-meta.mojang.com/mc/game/version_manifest_v2.json';
const FABRIC = 'https://meta.fabricmc.net/v2/versions';

interface Type {
    icon?: string;
    list: () => Promise<string[]>;
    builds: (v: string) => Promise<Build[]>;
    url: (v: string, build: any) => Promise<string>;
}

const fill = (project: string, icon: string): Type => ({
    icon,
    list: async () => Object.values<string[]>((await get(`${FILL}/${project}`)).versions).flat(),
    builds: async (v) =>
        (await get(`${FILL}/${project}/versions/${v}/builds`))
            .sort((a: any, b: any) => b.id - a.id)
            .map((b: any) => ({ label: `#${b.id} (${String(b.channel).toLowerCase()})`, value: b.downloads['server:default'].url })),
    url: async (_, url) => url,
});

const mojang = (release: string): Type => ({
    icon: `${ICONS}/minecraft.svg`,
    list: async () => (await get(MOJANG)).versions.filter((v: any) => v.type === release).map((v: any) => v.id),
    builds: async () => [{ label: 'Official', value: null }],
    url: async (v) => {
        const entry = (await get(MOJANG)).versions.find((x: any) => x.id === v);
        const server = (await get(entry.url)).downloads.server;
        if (!server) throw new Error(`Mojang has no server download for ${v}.`);
        return server.url;
    },
});

// The project's GitHub avatar, for software that has no icon in a logo set.
const logo = (org: string) => `https://github.com/${org}.png?size=96`;

const MCJARS = 'https://versions.mcjars.app/api/v2/builds';

// Forks without a simple public API of their own are listed through MCJars.
const jars = (type: string, icon?: string): Type => ({
    icon,
    list: async () => Object.keys((await get(`${MCJARS}/${type}`)).builds).reverse(),
    builds: async (v) =>
        ((await get(`${MCJARS}/${type}/${encodeURIComponent(v)}`)).builds as any[])
            .filter((b) => b.jarUrl)
            .sort((a, b) => b.id - a.id)
            .map((b) => ({ label: `${b.name}${b.experimental ? ' (experimental)' : ''}`, value: b.jarUrl })),
    url: async (_, url) => url,
});

const about: Record<string, { kind: string; text: string }> = {
    Paper: { kind: 'Plugins', text: 'Fast, widely used fork of Spigot with many fixes. Runs Bukkit and Spigot plugins. The usual choice for survival servers.' },
    Folia: { kind: 'Plugins', text: 'Paper fork that ticks separate regions on separate threads, for large spread-out servers. Only plugins built for Folia work.' },
    Velocity: { kind: 'Proxy', text: 'Proxy that links several servers so players can move between them. It does not host a world itself.' },
    Purpur: { kind: 'Plugins', text: 'Paper fork with many extra gameplay settings. Works with Paper plugins.' },
    Vanilla: { kind: 'Vanilla', text: 'The official server from Mojang, with no plugins or mods.' },
    Snapshot: { kind: 'Vanilla', text: 'Mojang’s preview builds of upcoming features. Expect bugs and back up your world first.' },
    Fabric: { kind: 'Modded', text: 'Lightweight mod loader that updates quickly. Runs Fabric mods.' },
    Leaf: { kind: 'Plugins', text: 'Paper fork focused on performance, with many tuning options. Works with Paper plugins.' },
    DivineMC: { kind: 'Plugins', text: 'Purpur fork focused on optimisation, including multithreading options.' },
    Canvas: { kind: 'Plugins', text: 'Folia fork with more performance work. Only plugins built for Folia work.' },
    Leaves: { kind: 'Plugins', text: 'Paper fork that restores vanilla mechanics useful for technical survival.' },
    Pufferfish: { kind: 'Plugins', text: 'Paper fork tuned for large servers.' },
    ASPaper: { kind: 'Plugins', text: 'Advanced Slime Paper, using the slime world format for minigames. Needs matching plugins.' },
    Mohist: { kind: 'Modded', text: 'Hybrid server that aims to run Forge mods and Bukkit plugins together.' },
    Arclight: { kind: 'Modded', text: 'Hybrid server that runs Bukkit plugins on a mod loader.' },
    Sponge: { kind: 'Modded', text: 'Server with its own plugin API.' },
    BungeeCord: { kind: 'Proxy', text: 'The original proxy for linking several servers.' },
    Waterfall: { kind: 'Proxy', text: 'BungeeCord fork, no longer maintained. Prefer Velocity for new networks.' },
};

export const builtin: Record<string, Type> = {
    Paper: fill('paper', 'https://assets.papermc.io/brand/papermc_logo.256.png'),
    Folia: fill('folia', `${ICONS}/papermc-folia.svg`),
    Velocity: fill('velocity', 'https://assets.papermc.io/brand/velocity_logo_blue.min.svg'),
    Purpur: {
        icon: `${ICONS}/purpurmc.svg`,
        list: async () => (await get(PURPUR)).versions.reverse(),
        builds: async (v) => (await get(`${PURPUR}/${v}`)).builds.all.reverse().map((b: string) => ({ label: `#${b}`, value: b })),
        url: async (v, b) => `${PURPUR}/${v}/${b}/download`,
    },
    Vanilla: mojang('release'),
    Snapshot: mojang('snapshot'),
    Fabric: {
        icon: 'https://cdn.jsdelivr.net/gh/homarr-labs/dashboard-icons/png/fabricmc.png',
        list: async () => (await get(`${FABRIC}/game`)).filter((v: any) => v.stable).map((v: any) => v.version),
        builds: async (v) =>
            (await get(`${FABRIC}/loader/${v}`)).map((l: any) => ({ label: `Loader ${l.loader.version}`, value: l.loader.version })),
        url: async (v, loader) => {
            const installer = (await get(`${FABRIC}/installer`)).find((i: any) => i.stable);
            if (!installer) throw new Error(`Fabric has no server for ${v}.`);
            return `${FABRIC}/loader/${v}/${loader}/${installer.version}/server/jar`;
        },
    },
    Leaf: jars('LEAF', logo('Winds-Studio')),
    DivineMC: jars('DIVINEMC', logo('BX-Team')),
    Canvas: jars('CANVAS', logo('CraftCanvasMC')),
    Leaves: jars('LEAVES', logo('LeavesMC')),
    Pufferfish: jars('PUFFERFISH', logo('pufferfish-gg')),
    ASPaper: jars('ASPAPER', logo('InfernalSuite')),
    Mohist: jars('MOHIST', logo('MohistMC')),
    Arclight: jars('ARCLIGHT', logo('IzzelAliz')),
    Sponge: jars('SPONGE', logo('SpongePowered')),
    BungeeCord: jars('BUNGEECORD', logo('SpigotMC')),
    Waterfall: jars('WATERFALL', logo('PaperMC')),
};

// In display order. Anything not listed here was added by the administrator.
const tiers: { label: string; icon: keyof typeof I; note: string; names: string[] }[] = [
    { label: 'Recommended', icon: 'Star', note: 'Stable, well supported choices. Start here.', names: ['Paper', 'Purpur', 'Vanilla', 'Fabric'] },
    { label: 'Established', icon: 'Shield', note: 'Proven software for more specific needs.', names: ['Folia', 'Pufferfish', 'Leaves', 'Sponge', 'Mohist', 'Arclight', 'ASPaper'] },
    { label: 'Proxies', icon: 'Network', note: 'Link several servers together. They do not host a world.', names: ['Velocity', 'BungeeCord'] },
    { label: 'Experimental', icon: 'Alert', note: 'Newer or preview software. Back up your world first.', names: ['Leaf', 'DivineMC', 'Canvas', 'Snapshot'] },
    { label: 'Discontinued', icon: 'History', note: 'No longer maintained.', names: ['Waterfall'] },
    { label: 'From your host', icon: 'Package', note: 'Added by your administrator.', names: [] },
];

export default () => {
    const server = ServerContext.useStoreState((state) => state.server.data!);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const jar = server.variables.find((v) => v.envVariable === 'SERVER_JARFILE');
    const file = jar?.serverValue || jar?.defaultValue || 'server.jar';

    const config = useConfig();
    const types: Record<string, Type> = {};
    Object.keys(builtin)
        .filter((n) => !config.off.includes(n))
        .forEach((n) => (types[n] = builtin[n]));
    config.custom.forEach(({ name, icon }) => {
        const rows = config.custom.filter((c) => c.name === name);
        types[name] = {
            icon: rows.find((r) => r.icon)?.icon || icon,
            list: async () => Array.from(new Set(rows.map((r) => r.version))),
            builds: async (v) =>
                rows.filter((r) => r.version === v).map((r) => ({ label: r.url.split('/').pop() || 'Default', value: r.url })),
            url: async (_, url) => url,
        };
    });
    const names = Object.keys(types);
    const [picked, setPicked] = useState('');
    const [query, setQuery] = useState('');
    const [tier, setTier] = useState('All');
    const info = (name: string) => {
        const rows = config.custom.filter((c) => c.name === name);
        if (!rows.length) return about[name];
        const count = rows.length;
        return {
            kind: rows[0].tag || 'Custom',
            text: rows[0].text || `Added by your administrator. ${count} ${count === 1 ? 'version' : 'versions'} available.`,
        };
    };
    const listed = tiers.reduce<string[]>((all, t) => all.concat(t.names), []);
    const custom = (n: string) => config.custom.some((c) => c.name === n) || !listed.includes(n);
    const needle = query.trim().toLowerCase();
    const groups = tiers
        .map((t) => ({
            ...t,
            shown: (t.names.length ? t.names.filter((n) => types[n] && !custom(n)) : names.filter(custom)).filter((n) =>
                `${n} ${info(n).kind} ${info(n).text}`.toLowerCase().includes(needle)
            ),
        }))
        .filter((t) => t.shown.length);
    const visible = groups.filter((t) => tier === 'All' || t.label === tier || !groups.some((g) => g.label === tier));
    const type = types[picked];

    const install = async (progress: (s: string) => void, version: string, build: Build) => {
        progress(`Downloading ${picked} ${version}…`);
        await replace(server.uuid, await type.url(version, build.value), file);
        return `${picked} ${version} (${build.label}) installed as ${file}. Check that your Java image supports it, then start the server.`;
    };

    const offline = !status || status === 'offline';

    return (
        <ServerContentBlock title={'Versions'}>
            {!offline && <p role={'alert'}>Stop the server to change its version.</p>}
            <section className={'panel w-full space-y-4'}>
                <PageHead icon={'Layers'} title={'Server software'} sub={`Installing replaces ${file}. The old file is kept as ${file}.bak.`} />
                <SearchBox value={query} label={'Search software'} onChange={setQuery} />
                <div role={'group'} aria-label={'Filter by category'} className={'flex flex-wrap gap-2'}>
                    {['All', ...groups.map((t) => t.label)].map((label) => (
                        <button key={label} type={'button'} className={'filter-chip'} aria-pressed={tier === label} onClick={() => setTier(label)}>
                            {label}
                        </button>
                    ))}
                </div>
            </section>
            {visible.map((group) => {
                const Icon = I[group.icon];
                return (
                    <section key={group.label} className={'sv-tier'} data-top={group.label === 'Recommended'}>
                        <h3 className={'sp-title'}>
                            <Icon size={18} />
                            {group.label}
                            <span className={'font-normal text-mute'}>{group.shown.length}</span>
                        </h3>
                        <p className={'text-sm text-mute'}>{group.note}</p>
                        <ul className={'sv-grid'}>
                            {group.shown.map((t) => (
                                <li key={t} className={'panel sv-card'}>
                                    <div className={'flex items-center gap-3'}>
                                        <span className={'version-logo'} aria-hidden>
                                            {t.charAt(0)}
                                            {types[t].icon && (
                                                <img
                                                    src={types[t].icon}
                                                    alt={''}
                                                    onLoad={(e) => e.currentTarget.parentElement!.setAttribute('data-logo', '')}
                                                    onError={(e) => (e.currentTarget.style.display = 'none')}
                                                />
                                            )}
                                        </span>
                                        <p className={'min-w-0 flex-1 break-words font-semibold'}>{t}</p>
                                        <span className={'version-kind'}>{info(t).kind}</span>
                                    </div>
                                    <p className={'flex-1 text-sm text-mute'}>{info(t).text}</p>
                                    <button
                                        type={'button'}
                                        className={group.label === 'Recommended' ? 'btn btn-primary btn-sm' : 'btn btn-sm'}
                                        disabled={!offline}
                                        aria-label={`Choose ${t} version`}
                                        onClick={() => setPicked(t)}
                                    >
                                        <I.Download />
                                        Choose version
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </section>
                );
            })}
            {!visible.length && <EmptyState icon={'Search'}>No software matches your search.</EmptyState>}
            {type && (
                <InstallModal
                    title={picked}
                    icon={type.icon ? <img src={type.icon} alt={''} /> : <I.Layers size={22} />}
                    body={<p>This replaces {file}. Back up your world first; going to an older version can break it.</p>}
                    picker={{ versions: type.list, builds: type.builds }}
                    run={install}
                    onClose={() => setPicked('')}
                />
            )}
        </ServerContentBlock>
    );
};
