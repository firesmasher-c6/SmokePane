import { get, MR } from './lib';
import { Project } from './Browser';

export const modrinth = (type: string) => async (query: string): Promise<Project[]> => {
    const facets = encodeURIComponent(JSON.stringify([
        [`project_type:${type}`],
        // A modpack must run on a server, so client-only packs are left out.
        ...(type === 'modpack' || type === 'mod' ? [['server_side:required', 'server_side:optional']] : []),
    ]));
    const r = await get(`${MR}/search?limit=20&facets=${facets}&query=${encodeURIComponent(query)}`);
    return r.hits.map((h: any) => ({ id: h.project_id, title: h.title, text: h.description, icon: h.icon_url, downloads: h.downloads }));
};
