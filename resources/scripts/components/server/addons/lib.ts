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

export const mkdir = (uuid: string, path: string) => {
    const at = path.lastIndexOf('/');
    return http
        .post(`/api/client/servers/${uuid}/files/create-folder`, { root: '/' + path.slice(0, Math.max(0, at)), name: path.slice(at + 1) })
        .catch(() => undefined); // already exists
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
