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
            list: async () => rows.map((r) => r.version),
            builds: async (v) => [{ label: 'Default', value: rows.find((r) => r.version === v)!.url }],
            url: async (_, url) => url,
        };
    });
    const names = Object.keys(types);
    const [picked, setPicked] = useState('');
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
                <div className={'version-types'}>
                    {names.map((t) => (
                        <button key={t} type={'button'} className={'version-type'} disabled={!offline} onClick={() => setPicked(t)}>
                            <span>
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
                            {t}
                        </button>
                    ))}
                </div>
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
