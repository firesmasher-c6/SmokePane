import { get, MR } from './lib';
import { Project } from './Browser';

export const modrinth = (type: string) => async (query: string): Promise<Project[]> => {
    const facets = encodeURIComponent(JSON.stringify([[`project_type:${type}`]]));
    const r = await get(`${MR}/search?limit=20&facets=${facets}&query=${encodeURIComponent(query)}`);
    return r.hits.map((h: any) => ({ id: h.project_id, title: h.title, text: h.description, icon: h.icon_url, downloads: h.downloads }));
};
