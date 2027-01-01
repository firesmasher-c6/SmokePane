import http from '@/api/http';
import { get } from './lib';
import type { Project, Release } from './Browser';

const base = (uuid: string) => `/api/client/servers/${uuid}/catalog`;

export const curseforge = (uuid: string, kind: 'plugins' | 'mods' | 'modpacks' | 'addons') => ({
    search: async (query: string): Promise<Project[]> =>
        (await http.get(`${base(uuid)}/curseforge/${kind}`, { params: { query } })).data.data,
    releases: async (p: Project): Promise<Release[]> =>
        (await http.get(`${base(uuid)}/curseforge/${kind}/${p.id}/files`)).data.data.map((f: any) => ({
            games: f.games,
            label: f.label,
            value: { project: p.id, id: f.id, serverPack: f.serverPack },
        })),
    download: async (project: string, file: number): Promise<{ url: string; name: string }> =>
        (await http.get(`${base(uuid)}/curseforge/${kind}/${project}/files/${file}`)).data,
});

const SPIGET = 'https://api.spiget.org/v2';
const FIELDS = 'id,name,tag,downloads,icon,premium,external';

export const spigot = async (query: string): Promise<Project[]> => {
    const path = query ? `/search/resources/${encodeURIComponent(query)}?field=name&` : '/resources/free?';
    let list: any[];
    try {
        list = await get(`${SPIGET}${path}size=20&sort=-downloads&fields=${FIELDS}`);
    } catch (e: any) {
        // A search with no match answers 404.
        if (query && String(e?.message).includes('404')) return [];
        throw e;
    }
    return list
        .filter((r) => !r.premium && !r.external)
        .map((r) => ({
            id: String(r.id),
            title: r.name,
            text: r.tag,
            icon: r.icon?.data ? `data:image/jpeg;base64,${r.icon.data}` : undefined,
            downloads: r.downloads,
        }));
};

// SpiGet only serves a resource's latest file.
export const spigotReleases = async (p: Project): Promise<Release[]> => {
    const r = await get(`${SPIGET}/resources/${p.id}`);
    const latest = await get(`${SPIGET}/resources/${p.id}/versions/latest`);
    return [
        {
            games: r.testedVersions?.length ? r.testedVersions : ['Any'],
            label: `${latest.name} (latest)`,
            value: { spigot: p.id, version: latest.name, type: r.file?.type },
        },
    ];
};

export const spigotDownload = async (uuid: string, id: string): Promise<string> =>
    (await http.get(`${base(uuid)}/spigot/${id}`)).data.url;
