import React from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import Browser, { Project, Release } from './Browser';
import { Build } from './InstallModal';
import { modrinth } from './sources';
import useInstalled from './useInstalled';
import { get, mkdir, MR, pull } from './lib';
import useConfig from '@/components/smokepane/config';
import { curseforge, spigot, spigotDownload, spigotReleases } from './catalog';

const HANGAR = 'https://hangar.papermc.io/api/v1';

const hangar = async (query: string): Promise<Project[]> => {
    const r = await get(`${HANGAR}/projects?limit=20&sort=-downloads${query ? `&query=${encodeURIComponent(query)}` : ''}`);
    return r.result.map((p: any) => ({ id: p.namespace.slug, title: p.name, text: p.description, icon: p.avatarUrl, downloads: p.stats.downloads }));
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { installed, add, uninstall } = useInstalled(uuid, 'plugins');
    const config = useConfig();
    const forge = curseforge(uuid, 'plugins');
    const releases = async (p: Project, source: string): Promise<Release[]> => {
        if (source === 'Modrinth') {
            const loaders = encodeURIComponent('["paper","purpur","spigot","bukkit","folia"]');
            const list = await get(`${MR}/project/${p.id}/version?loaders=${loaders}`);
            return list.map((v: any) => {
                const file = v.files.find((f: any) => f.primary) || v.files[0];
                return { games: v.game_versions, label: v.version_number, value: { url: file?.url, name: file?.filename } };
            });
        }
        if (source === 'CurseForge') return forge.releases(p);
        if (source === 'Spigot') return spigotReleases(p);
        const list = await get(`${HANGAR}/projects/${p.id}/versions?limit=25&platform=PAPER`);
        return list.result.map((v: any) => {
            const file = v.downloads.PAPER;
            return {
                games: v.platformDependencies?.PAPER || [],
                label: v.name,
                value: { url: file?.downloadUrl, name: file?.fileInfo?.name, external: file?.externalUrl },
            };
        });
    };

    const install = async (p: Project, build: Build, _: (s: string) => void, __: string, key: string) => {
        let { url, name, external } = build.value;
        if (build.value.project) ({ url, name } = await forge.download(build.value.project, build.value.id));
        if (build.value.spigot) {
            const { spigot: id, version, type } = build.value;
            if (type !== '.jar') throw new Error(`${p.title} is not a single .jar file. Get it from SpigotMC.`);
            url = await spigotDownload(uuid, id);
            name = `${`${p.title.split(/[^a-z0-9 ]/i)[0].trim() || id}-${version}`.replace(/[^a-z0-9._-]+/gi, '_')}.jar`;
        }
        if (external) throw new Error(`${p.title} is downloaded from an external site: ${external}`);
        if (!url || !name) throw new Error(`${p.title} ${build.label} has no download.`);
        await mkdir(uuid, 'plugins');
        await pull(uuid, url, '/plugins', name);
        await add(key, [`plugins/${name}`]);
        return `Installed ${name}. Restart the server to load it.`;
    };

    return (
        <ServerContentBlock title={'Plugins'}>
            <Browser kind={'plugin'} sources={{
                    Modrinth: modrinth('plugin'),
                    Hangar: hangar,
                    ...(config?.curseforge ? { CurseForge: forge.search } : {}),
                    ...(config?.spigot ? { Spigot: spigot } : {}),
                }} releases={releases} install={install} installed={installed} uninstall={uninstall} />
        </ServerContentBlock>
    );
};
