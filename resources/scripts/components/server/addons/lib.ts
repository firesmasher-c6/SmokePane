import http, { httpErrorToHuman } from '@/api/http';

export const MR = 'https://api.modrinth.com/v2';

export const get = async (url: string) => {
    const res = await fetch(url);
    if (!res.ok) throw new Error(`${new URL(url).host} returned HTTP ${res.status}`);
    return res.json();
};

export const explain = (e: any): string => (e?.response ? httpErrorToHuman(e) : e?.message || String(e));

export const pull = (uuid: string, url: string, directory: string, filename: string) =>
    http.post(`/api/client/servers/${uuid}/files/pull`, { url, directory, filename, foreground: true }, { timeout: 0 });

export const write = (uuid: string, file: string, data: string | Uint8Array) =>
    http.post(`/api/client/servers/${uuid}/files/write`, data, {
        params: { file },
        headers: { 'Content-Type': 'text/plain' },
        timeout: 0,
    });

// Waits out the panel's request limit instead of failing halfway through an install.
const patient = async <T>(send: () => Promise<T>): Promise<T> => {
    for (let tries = 0; ; tries++) {
        try {
            return await send();
        } catch (e) {
            const res = (e as any)?.response;
            if (res?.status !== 429 || tries >= 3) throw e;
            await new Promise((r) => setTimeout(r, (Number(res.headers?.['retry-after']) || 30) * 1000));
        }
    }
};

export interface Upload {
    name: string;
    data: Blob;
}

/** Sends files straight to the node, as the file manager does. Unlike remote pulls, this has no tight limit. */
export const upload = async (uuid: string, directory: string, files: Upload[]) => {
    const { data } = await patient(() => http.get(`/api/client/servers/${uuid}/files/upload`));
    const url = new URL(data.attributes.url);
    url.searchParams.set('directory', directory);
    const form = new FormData();
    files.forEach((f) => form.append('files', f.data, f.name));
    const res = await fetch(url.toString(), { method: 'POST', body: form });
    if (!res.ok) throw new Error(`The node refused the upload (HTTP ${res.status}).`);
};

export const mkdir = (uuid: string, path: string) => {
    const at = path.lastIndexOf('/');
    return patient(() =>
        http.post(`/api/client/servers/${uuid}/files/create-folder`, { root: '/' + path.slice(0, Math.max(0, at)), name: path.slice(at + 1) })
    ).catch(() => undefined); // already exists
};

export interface Entry {
    name: string;
    data: () => Promise<Uint8Array>;
}

/** Minimal zip reader for .mrpack files (stored and deflate entries, no zip64). */
export const unzip = (buf: ArrayBuffer): Entry[] => {
    const v = new DataView(buf);
    let end = buf.byteLength - 22;
    while (end >= 0 && v.getUint32(end, true) !== 0x06054b50) end--;
    if (end < 0) throw new Error('This modpack file is not a valid zip.');
    const out: Entry[] = [];
    let p = v.getUint32(end + 16, true);
    for (let i = 0; i < v.getUint16(end + 10, true); i++) {
        const method = v.getUint16(p + 10, true);
        const size = v.getUint32(p + 20, true);
        const nameLength = v.getUint16(p + 28, true);
        const local = v.getUint32(p + 42, true);
        const name = new TextDecoder().decode(new Uint8Array(buf, p + 46, nameLength));
        out.push({
            name,
            data: async () => {
                const start = local + 30 + v.getUint16(local + 26, true) + v.getUint16(local + 28, true);
                const raw = new Uint8Array(buf, start, size);
                if (method === 0) return raw.slice();
                const stream = new Blob([raw]).stream().pipeThrough(new (window as any).DecompressionStream('deflate-raw'));
                return new Uint8Array(await new Response(stream).arrayBuffer());
            },
        });
        p += 46 + nameLength + v.getUint16(p + 30, true) + v.getUint16(p + 32, true);
    }
    return out;
};

/** Downloads over an existing file, keeping the old one as <name>.bak and restoring it on failure. */
export const replace = async (uuid: string, url: string, filename: string) => {
    const base = `/api/client/servers/${uuid}/files`;
    const rename = (from: string, to: string) => http.put(`${base}/rename`, { root: '/', files: [{ from, to }] });
    const { data } = await http.get(`${base}/list`, { params: { directory: '/' } });
    const names: string[] = data.data.map((f: any) => f.attributes.name);
    const backup = `${filename}.bak`;
    const exists = names.includes(filename);
    if (exists) {
        if (names.includes(backup)) await http.post(`${base}/delete`, { root: '/', files: [backup] });
        await rename(filename, backup);
    }
    try {
        await pull(uuid, url, '/', filename);
    } catch (e) {
        if (exists) await rename(backup, filename).catch(() => undefined);
        throw e;
    }
};

/** Checks a download against its published SHA-512, when the browser can. */
export const verify = async (data: ArrayBuffer, sha512: string | undefined, name: string) => {
    if (!sha512 || !window.crypto?.subtle) return;
    const hash = Array.from(new Uint8Array(await window.crypto.subtle.digest('SHA-512', data)));
    if (hash.map((b) => b.toString(16).padStart(2, '0')).join('') !== sha512.toLowerCase()) {
        throw new Error(`${name} does not match its published checksum, so it was not installed.`);
    }
};

/** Reads a file the node downloaded back through a signed link, whatever its size, and checks it. */
export const verifyOnNode = async (uuid: string, path: string, sha512: string | undefined) => {
    if (!sha512 || !window.crypto?.subtle) return;
    const base = `/api/client/servers/${uuid}/files`;
    try {
        const { data } = await patient(() => http.get(`${base}/download`, { params: { file: `/${path}` } }));
        const res = await fetch(data.attributes.url);
        if (!res.ok) throw new Error(`${path} could not be read back to check it (HTTP ${res.status}).`);
        await verify(await res.arrayBuffer(), sha512, path);
    } catch (e) {
        // Nothing unchecked is left behind.
        const at = path.lastIndexOf('/');
        await patient(() => http.post(`${base}/delete`, { root: '/' + path.slice(0, Math.max(0, at)), files: [path.slice(at + 1)] })).catch(
            () => undefined
        );
        throw e;
    }
};
