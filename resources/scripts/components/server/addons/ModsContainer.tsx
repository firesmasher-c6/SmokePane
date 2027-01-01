import React from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import useConfig from '@/components/smokepane/config';
import Browser, { Project, Release } from './Browser';
import { Build } from './InstallModal';
import { modrinth } from './sources';
import useInstalled from './useInstalled';
import { curseforge } from './catalog';
import { get, mkdir, MR, pull } from './lib';

const LOADERS = ['fabric', 'forge', 'neoforge', 'quilt'];

const modrinthReleases = async (p: Project): Promise<Release[]> => {
    const list = await get(`${MR}/project/${p.id}/version?loaders=${encodeURIComponent(JSON.stringify(LOADERS))}`);
    return list.map((v: any) => {
        const file = v.files.find((f: any) => f.primary) || v.files[0];
        return { games: v.game_versions, label: `${v.version_number} (${v.loaders.join(', ')})`, value: { url: file?.url, name: file?.filename } };
    });
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { installed, add, uninstall } = useInstalled(uuid, 'mods');
    const config = useConfig();
    const forge = curseforge(uuid, 'mods');

    const install = async (p: Project, build: Build, _: (s: string) => void, __: string, key: string) => {
        let { url, name } = build.value;
        if (build.value.project) ({ url, name } = await forge.download(build.value.project, build.value.id));
        if (!url || !name) throw new Error(`${p.title} ${build.label} has no download.`);
        await mkdir(uuid, 'mods');
        await pull(uuid, url, '/mods', name);
        await add(key, [`mods/${name}`]);
        return `Installed ${name}. Install any mods it requires, then restart the server.`;
    };

    return (
        <ServerContentBlock title={'Mods'}>
            <Browser
                kind={'mod'}
                sources={{ Modrinth: modrinth('mod'), ...(config?.curseforge ? { CurseForge: forge.search } : {}) }}
                releases={(p, source) => (source === 'CurseForge' ? forge.releases(p) : modrinthReleases(p))}
                install={install}
                installed={installed}
                uninstall={uninstall}
            />
        </ServerContentBlock>
    );
};
