import http from '@/api/http';

export interface Stack {
    slot: number;
    id: string;
    count: number;
}
export interface Player {
    name: string;
    uuid?: string;
    op: boolean;
    banned: boolean;
    whitelisted: boolean;
}
export interface Inventory {
    main: Stack[];
    ender: Stack[];
    health?: number;
    level?: number;
}

const text = async (uuid: string, file: string): Promise<string> => {
    try {
        const { data } = await http.get(`/api/client/servers/${uuid}/files/contents`, {
            params: { file },
            transformResponse: (r) => r,
        });
        return data;
    } catch (e) {
        // A server that never had this file is normal.
        return '';
    }
};

const list = async (uuid: string, file: string): Promise<any[]> => {
    try {
        const data = JSON.parse((await text(uuid, file)) || '[]');
        return Array.isArray(data) ? data : [];
    } catch (e) {
        return [];
    }
};

export const players = async (uuid: string): Promise<Player[]> => {
    const [cache, ops, banned, white] = await Promise.all(
        ['/usercache.json', '/ops.json', '/banned-players.json', '/whitelist.json'].map((f) => list(uuid, f))
    );
    const found = new Map<string, Player>();
    const add = (row: any, flag?: 'op' | 'banned' | 'whitelisted') => {
        if (!row?.name) return;
        const key = String(row.name).toLowerCase();
        const player = found.get(key) || { name: row.name, uuid: row.uuid, op: false, banned: false, whitelisted: false };
        if (flag) player[flag] = true;
        found.set(key, player);
    };
    cache.forEach((r) => add(r));
    ops.forEach((r) => add(r, 'op'));
    banned.forEach((r) => add(r, 'banned'));
    white.forEach((r) => add(r, 'whitelisted'));
    return Array.from(found.values()).sort((a, b) => a.name.localeCompare(b.name));
};

/** Reader for the big-endian NBT that Java Edition writes. */
const nbt = (buffer: ArrayBuffer): any => {
    const view = new DataView(buffer);
    const decoder = new TextDecoder();
    let at = 0;
    const take = (n: number) => (at += n) - n;
    const string = () => {
        const length = view.getUint16(take(2));
        return decoder.decode(new Uint8Array(buffer, take(length), length));
    };
    const many = (read: () => any) => {
        const length = view.getInt32(take(4));
        const out = [];
        for (let i = 0; i < length; i++) out.push(read());
        return out;
    };
    const value = (type: number): any => {
        switch (type) {
            case 1:
                return view.getInt8(take(1));
            case 2:
                return view.getInt16(take(2));
            case 3:
                return view.getInt32(take(4));
            case 4:
                take(8);
                return 0;
            case 5:
                return view.getFloat32(take(4));
            case 6:
                return view.getFloat64(take(8));
            case 7:
                return many(() => value(1));
            case 8:
                return string();
            case 9: {
                const inner = view.getUint8(take(1));
                return many(() => value(inner));
            }
            case 10: {
                const out: Record<string, any> = {};
                for (;;) {
                    const inner = view.getUint8(take(1));
                    if (!inner) return out;
                    const key = string();
                    out[key] = value(inner);
                }
            }
            case 11:
                return many(() => value(3));
            case 12:
                return many(() => value(4));
            default:
                throw new Error('This player file could not be read.');
        }
    };
    const root = view.getUint8(take(1));
    string();
    return value(root);
};

const stack = (item: any, slot = item?.Slot): Stack[] =>
    item?.id ? [{ slot, id: String(item.id), count: item.count ?? item.Count ?? 1 }] : [];

export const inventory = async (uuid: string, player: string): Promise<Inventory> => {
    const properties = await text(uuid, '/server.properties');
    const level = /^level-name=(.*)$/m.exec(properties)?.[1].trim() || 'world';

    for (const folder of [`/${level}/playerdata`, `/${level}/players/data`]) {
        let url: string;
        try {
            const { data } = await http.get(`/api/client/servers/${uuid}/files/download`, {
                params: { file: `${folder}/${player}.dat` },
            });
            url = data.attributes.url;
        } catch (e) {
            continue;
        }
        const res = await fetch(url);
        if (!res.ok || !res.body) continue;
        const stream = res.body.pipeThrough(new (window as any).DecompressionStream('gzip'));
        const root = nbt(await new Response(stream).arrayBuffer());
        const worn = root.equipment || {};
        return {
            main: [
                ...(root.Inventory || []).flatMap((i: any) => stack(i)),
                ...stack(worn.head, 103),
                ...stack(worn.chest, 102),
                ...stack(worn.legs, 101),
                ...stack(worn.feet, 100),
                ...stack(worn.offhand, -106),
            ],
            ender: (root.EnderItems || []).flatMap((i: any) => stack(i)),
            health: root.Health,
            level: root.XpLevel,
        };
    }
    throw new Error('No saved data for this player yet.');
};
