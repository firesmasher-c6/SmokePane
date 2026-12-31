import axios from 'axios';
import http from '@/api/http';

const TMP = '.addon-tmp';

export interface Pack {
    kind: 'behavior' | 'resource';
    id: string;
    version: number[] | string;
    name: string;
    folder: string;
}

export const files = (uuid: string) => {
    const base = `/api/client/servers/${uuid}/files`;
    const list = async (directory: string): Promise<{ name: string; isFile: boolean }[]> => {
        const { data } = await http.get(`${base}/list`, { params: { directory: `/${directory}` } });
        return data.data.map((f: any) => ({ name: f.attributes.name, isFile: f.attributes.is_file }));
    };
    const read = async (file: string): Promise<string> =>
        (await http.get(`${base}/contents`, { params: { file: `/${file}` }, transformResponse: (r: string) => r, responseType: 'text' })).data;
    const write = (file: string, text: string) =>
        http.post(`${base}/write`, text, { params: { file: `/${file}` }, headers: { 'Content-Type': 'text/plain' } });
    const remove = (names: string[]) => http.post(`${base}/delete`, { root: '/', files: names });
    const mkdir = (root: string, name: string) => http.post(`${base}/create-folder`, { root: `/${root}`, name });
    const move = (from: string, to: string) => http.put(`${base}/rename`, { root: '/', files: [{ from, to }] });
    const unzip = (root: string, file: string) =>
        http.post(`${base}/decompress`, { root: `/${root}`, file }, { timeout: 300000 });
    const upload = async (directory: string, file: File, name: string) => {
        const { data } = await http.get(`${base}/upload`);
        await axios.post(data.attributes.url, { files: new File([file], name) }, {
            headers: { 'Content-Type': 'multipart/form-data' },
            params: { directory: `/${directory}` },
        });
    };
    const pull = (directory: string, url: string, filename: string) =>
        http.post(`${base}/pull`, { url, directory: `/${directory}`, filename, foreground: true }, { timeout: 300000 });

    return { list, read, write, remove, mkdir, move, unzip, upload, pull };
};

type Files = ReturnType<typeof files>;

// Manifests are often written with comments and trailing commas.
const loose = (text: string) =>
    JSON.parse(
        text
            .replace(/^\uFEFF/, '')
            .replace(/("(?:\\.|[^"\\])*")|\/\/.*|\/\*[\s\S]*?\*\//g, (_, s) => s || '')
            .replace(/("(?:\\.|[^"\\])*")|,(?=\s*[}\]])/g, (_, s) => s || '')
    );

const listName = (kind: Pack['kind']) => `world_${kind}_packs.json`;

export const world = async (fs: Files) => {
    const properties = await fs.read('server.properties');
    const level = properties.match(/^level-name=(.*)$/m)?.[1].trim() || 'Bedrock level';
    if (/[/\\]|\.\./.test(level)) throw new Error('level-name in server.properties is not a folder name.');
    return `worlds/${level}`;
};

// A missing list is empty. A damaged one stops here, so it is never overwritten.
const registered = async (fs: Files, dir: string, kind: Pack['kind']): Promise<{ pack_id: string; version: Pack['version'] }[]> => {
    let text: string;
    try {
        text = await fs.read(`${dir}/${listName(kind)}`);
    } catch (e: any) {
        if (e?.response?.status === 404) return [];
        const names = await fs.list(dir).catch(() => []);
        if (names.some((f) => f.name === listName(kind))) throw e;
        return [];
    }
    return text.trim() ? loose(text) : [];
};

const manifest = async (fs: Files, folder: string): Promise<Omit<Pack, 'folder'> | null> => {
    const data = loose(await fs.read(`${folder}/manifest.json`));
    const types: string[] = (data.modules || []).map((m: any) => m.type);
    const kind = types.includes('resources') ? 'resource' : types.some((t) => t === 'data' || t === 'script') ? 'behavior' : null;
    if (!kind || !data.header?.uuid) return null;
    let name = String(data.header.name || 'Addon');
    if (name === 'pack.name') {
        name = (await fs.read(`${folder}/texts/en_US.lang`).catch(() => '')).match(/^pack\.name=([^\t#\r\n]+)/m)?.[1] || 'Addon';
    }
    return { kind, id: data.header.uuid, version: data.header.version, name: name.replace(/§./g, '') };
};

export const installed = async (fs: Files): Promise<Pack[]> => {
    const dir = await world(fs);
    const packs: Pack[] = [];
    for (const kind of ['behavior', 'resource'] as const) {
        const wanted = await registered(fs, dir, kind);
        if (!wanted.length) continue;
        const folders = (await fs.list(`${kind}_packs`)).filter((f) => !f.isFile && !/^(vanilla|chemistry|experimental|editor|server_)/i.test(f.name));
        const found = new Map<string, Pack>();
        for (const f of folders.slice(0, 40)) {
            const folder = `${kind}_packs/${f.name}`;
            const pack = await manifest(fs, folder).catch(() => null);
            if (pack) found.set(pack.id, { ...pack, folder });
        }
        wanted.forEach((w) => packs.push(found.get(w.pack_id) || { kind, id: w.pack_id, version: w.version, name: w.pack_id, folder: '' }));
    }
    return packs;
};

export const uninstall = async (fs: Files, pack: Pack) => {
    const dir = await world(fs);
    const rest = (await registered(fs, dir, pack.kind)).filter((p) => p.pack_id !== pack.id);
    await fs.write(`${dir}/${listName(pack.kind)}`, JSON.stringify(rest, null, 2));
    if (pack.folder) await fs.remove([pack.folder]);
};

/** Unpacks a .mcpack, .mcaddon or .zip and turns on every pack inside it for the current world. */
export const install = async (fs: Files, source: File | string): Promise<string[]> => {
    const dir = await world(fs);
    await fs.remove([TMP]).catch(() => undefined);
    await fs.mkdir('', TMP);
    // Set when an old pack could not be put back, so its only copy is not deleted.
    let keep = false;
    try {
        if (typeof source === 'string') await fs.pull(TMP, source, 'addon.zip');
        else await fs.upload(TMP, source, 'addon.zip');
        await fs.unzip(TMP, 'addon.zip');
        await fs.remove([`${TMP}/addon.zip`]);

        const roots: string[] = [];
        let unpacked = 0;
        const search = async (folder: string, depth: number) => {
            const entries = await fs.list(folder);
            if (entries.some((f) => f.isFile && f.name === 'manifest.json')) return void roots.push(folder);
            if (depth > 2) return;
            for (const f of entries) {
                if (!f.isFile) await search(`${folder}/${f.name}`, depth + 1);
                else if (/\.(mcpack|zip)$/i.test(f.name) && unpacked < 10) {
                    const inner = `inner${unpacked++}`;
                    await fs.mkdir(folder, inner);
                    await fs.move(`${folder}/${f.name}`, `${folder}/${inner}/pack.zip`);
                    await fs.unzip(`${folder}/${inner}`, 'pack.zip');
                    await fs.remove([`${folder}/${inner}/pack.zip`]);
                    await search(`${folder}/${inner}`, depth + 1);
                }
            }
        };
        await search(TMP, 0);

        const done: string[] = [];
        for (const root of roots) {
            const pack = await manifest(fs, root);
            if (!pack) continue;
            const slug = pack.name.replace(/[^a-z0-9]+/gi, '_').slice(0, 30);
            const target = `${pack.kind}_packs/${slug}_${pack.id.replace(/[^a-z0-9]/gi, '').slice(0, 8)}`;
            // The old copy is kept aside until the new one is in place.
            const old = `${TMP}/previous${done.length}`;
            const replaced = await fs.move(target, old).then(
                () => true,
                (e) => {
                    if (e?.response?.status === 404) return false;
                    return fs.list(target).then(
                        (f) => {
                            if (f.length) throw e;
                            return false;
                        },
                        () => false
                    );
                }
            );
            try {
                await fs.move(root, target);
            } catch (e) {
                if (replaced) {
                    await fs.move(old, target).catch(() => {
                        keep = true;
                        throw new Error(`Install failed. Your previous pack is in ${old}; move it back before installing again.`);
                    });
                }
                throw e;
            }
            await fs.mkdir('', dir).catch(() => undefined);
            const rest = (await registered(fs, dir, pack.kind)).filter((p) => p.pack_id !== pack.id);
            await fs.write(`${dir}/${listName(pack.kind)}`, JSON.stringify([...rest, { pack_id: pack.id, version: pack.version }], null, 2));
            done.push(pack.name);
        }
        if (!done.length) throw new Error('No behaviour or resource pack was found in that file. Worlds and skin packs are not supported.');
        return done;
    } finally {
        if (!keep) await fs.remove([TMP]).catch(() => undefined);
    }
};
