import React from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { ServerContext } from '@/state/server';
import Browser, { Project, Release } from './Browser';
import { Build } from './InstallModal';
import { modrinth } from './sources';
import useInstalled from './useInstalled';
import { get, mkdir, MR, pull, unzip, upload, Upload, verify, verifyOnNode } from './lib';
import http from '@/api/http';
import useConfig from '@/components/smokepane/config';
import { curseforge } from './catalog';

const modrinthReleases = async (p: Project): Promise<Release[]> =>
    (await get(`${MR}/project/${p.id}/version`)).map((v: any) => ({
        games: v.game_versions,
        label: v.version_number,
        value: v.files.find((f: any) => f.primary) || v.files[0],
    }));
// Keeps each upload request below common proxy limits.
const BATCH = 50 * 1024 * 1024;
const safe = (path: string) => !path.startsWith('/') && !path.split('/').includes('..');

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const status = ServerContext.useStoreState((state) => state.status.value);

    const { installed, add, uninstall } = useInstalled(uuid, 'modpacks');
    const config = useConfig();
    const forge = curseforge(uuid, 'modpacks');
    const sources = { Modrinth: modrinth('modpack'), ...(config?.curseforge ? { CurseForge: forge.search } : {}) };
    const releases = (p: Project, source: string) => (source === 'CurseForge' ? forge.releases(p) : modrinthReleases(p));

    // CurseForge packs are installed from the author's server pack, unpacked on the node.
    const serverPack = async (p: Project, build: Build, progress: (s: string) => void, key: string) => {
        if (!build.value.serverPack) throw new Error(`${p.title} ${build.label} has no server pack. Pick another file.`);
        const files = `/api/client/servers/${uuid}/files`;
        const top = async (): Promise<string[]> =>
            (await http.get(`${files}/list`, { params: { directory: '/' } })).data.data.map((f: any) => f.attributes.name);
        const before = await top();
        const { url, name } = await forge.download(build.value.project, build.value.serverPack);
        progress('Downloading the server pack…');
        await pull(uuid, url, '/', name);
        progress('Unpacking…');
        await http.post(`${files}/decompress`, { root: '/', file: name }, { timeout: 0 });
        await http.post(`${files}/delete`, { root: '/', files: [name] });
        await add(key, (await top()).filter((f) => !before.includes(f)));
        return `Installed ${p.title}. Check the startup jar, then start the server.`;
    };

    const install = async (p: Project, build: Build, progress: (s: string) => void, _: string, key: string) => {
        if (status && status !== 'offline') throw new Error('Stop the server before installing a modpack.');

        if (build.value?.project) return serverPack(p, build, progress, key);

        const pack = build.value;
        if (!pack) throw new Error('This modpack has no files.');
        progress('Downloading the modpack…');
        const archive = await (await fetch(pack.url)).arrayBuffer();
        await verify(archive, pack.hashes?.sha512, 'The modpack');
        const entries = unzip(archive);
        const index = entries.find((e) => e.name === 'modrinth.index.json');
        if (!index) throw new Error('This modpack is missing modrinth.index.json.');
        const manifest = JSON.parse(new TextDecoder().decode(await index.data()));

        const made = new Set<string>();
        const folder = async (file: string) => {
            const parts = file.split('/').slice(0, -1);
            for (let i = 1; i <= parts.length; i++) {
                const dir = parts.slice(0, i).join('/');
                if (!made.has(dir)) await mkdir(uuid, dir);
                made.add(dir);
            }
        };

        // Files are collected per folder and sent in batches.
        let batch: Upload[] = [];
        let held = 0;
        let into = '';
        const flush = async () => {
            if (batch.length) await upload(uuid, into, batch);
            batch = [];
            held = 0;
        };
        const queue = async (path: string, data: Blob) => {
            const at = path.lastIndexOf('/');
            const directory = '/' + path.slice(0, Math.max(0, at));
            if (directory !== into || held + data.size > BATCH) await flush();
            await folder(path);
            into = directory;
            batch.push({ name: path.slice(at + 1), data });
            held += data.size;
        };
        const byPath = (a: string, b: string) => a.localeCompare(b);

        const files = manifest.files
            .filter((f: any) => f.env?.server !== 'unsupported' && safe(f.path))
            .sort((a: any, b: any) => byPath(a.path, b.path));
        for (let i = 0; i < files.length; i++) {
            const path: string = files[i].path;
            progress(`Downloading file ${i + 1} of ${files.length}…`);
            const data = await fetch(files[i].downloads[0])
                .then((r) => (r.ok ? r.blob() : undefined))
                .catch(() => undefined);
            if (data) {
                await verify(await data.arrayBuffer(), files[i].hashes?.sha512, path);
                await queue(path, data);
            } else {
                // Hosts that block browser downloads are fetched by the node, which the panel limits heavily.
                const at = path.lastIndexOf('/');
                await folder(path);
                await pull(uuid, files[i].downloads[0], '/' + path.slice(0, Math.max(0, at)), path.slice(at + 1));
                await verifyOnNode(uuid, path, files[i].hashes?.sha512);
            }
        }
        await flush();
        // Only the downloaded files are recorded: overrides can replace your own configs, so uninstall leaves them.
        await add(key, files.map((f: any) => f.path));
        // server-overrides go last so they win over the shared overrides.
        for (const prefix of ['overrides/', 'server-overrides/']) {
            const copies = entries
                .filter((e) => e.name.startsWith(prefix) && !e.name.endsWith('/'))
                .sort((a, b) => byPath(a.name, b.name));
            for (let i = 0; i < copies.length; i++) {
                const path = copies[i].name.slice(prefix.length);
                if (!safe(path)) continue;
                progress(`Copying file ${i + 1} of ${copies.length}…`);
                await queue(path, new Blob([await copies[i].data()]));
            }
            await flush();
        }

        const deps = manifest.dependencies;
        const loader = Object.keys(deps).find((k) => k !== 'minecraft');
        return `Installed ${p.title}. It needs Minecraft ${deps.minecraft}${loader ? ` with ${loader} ${deps[loader]}` : ''}. ${
            loader === 'fabric-loader' ? 'Set that up in Versions.' : 'Install that loader before starting.'
        }`;
    };

    return (
        <ServerContentBlock title={'Modpacks'}>
            <Browser kind={'modpack'} sources={sources} releases={releases} install={install} installed={installed} uninstall={uninstall} />
        </ServerContentBlock>
    );
};
