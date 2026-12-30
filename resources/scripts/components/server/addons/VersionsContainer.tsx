import EmptyState from '@/components/smokepane/EmptyState';
import React, { useState } from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import * as I from '@/components/smokepane/Icons';
import InstallModal, { Build } from './InstallModal';
import useConfig from '@/components/smokepane/config';
import { get, pull } from './lib';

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

const builtin: Record<string, Type> = {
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
    const [kind, setKind] = useState('All');
    const info = (name: string) => {
        const rows = config.custom.filter((c) => c.name === name);
        if (!rows.length) return about[name];
        const count = rows.length;
        return {
            kind: rows[0].tag || 'Custom',
            text: rows[0].text || `Added by your administrator. ${count} ${count === 1 ? 'version' : 'versions'} available.`,
        };
    };
    const kinds = ['All', ...Array.from(new Set(names.map((n) => info(n).kind)))];
    const shown = names.filter(
        (n) => (kind === 'All' || info(n).kind === kind) && `${n} ${info(n).text}`.toLowerCase().includes(query.trim().toLowerCase())
    );
    const type = types[picked];

    const install = async (progress: (s: string) => void, version: string, build: Build) => {
        progress(`Downloading ${picked} ${version}…`);
        await pull(server.uuid, await type.url(version, build.value), '/', file);
        return `${picked} ${version} (${build.label}) installed as ${file}. Check that your Java image supports it, then start the server.`;
    };

    const offline = !status || status === 'offline';

    return (
        <ServerContentBlock title={'Versions'}>
            <section className={'panel w-full space-y-5'}>
                <h2>Choose server software</h2>
                {!offline && <p className={'text-sm text-mute'}>Stop the server to change its version.</p>}
                <input
                    type={'search'}
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder={'Search software'}
                    aria-label={'Search software'}
                />
                <div role={'group'} aria-label={'Filter by type'} className={'flex flex-wrap gap-2'}>
                    {kinds.map((k) => (
                        <button key={k} type={'button'} className={'filter-chip'} aria-pressed={kind === k} onClick={() => setKind(k)}>
                            {k}
                        </button>
                    ))}
                </div>
                <ul className={'version-list'}>
                    {shown.map((t) => (
                        <li key={t} className={'version-row'}>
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
                            <div className={'min-w-0 flex-1'}>
                                <p className={'flex flex-wrap items-center gap-2 font-semibold'}>
                                    {t}
                                    <span className={'version-kind'}>{info(t).kind}</span>
                                </p>
                                <p className={'mt-1 text-sm text-mute'}>{info(t).text}</p>
                            </div>
                            <button
                                type={'button'}
                                className={'btn btn-sm'}
                                disabled={!offline}
                                aria-label={`Choose ${t} version`}
                                onClick={() => setPicked(t)}
                            >
                                Choose version
                            </button>
                        </li>
                    ))}
                </ul>
                {!shown.length && <EmptyState icon={'Search'}>No software matches your search.</EmptyState>}
            </section>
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
