import { useEffect, useState } from 'react';
import http from '@/api/http';
import { write } from './lib';

// What this page installed, kept with the server's files so it survives reloads and other browsers.
const RECORD = '.smokepane-addons.json';
type Section = 'plugins' | 'mods' | 'modpacks';
type Record_ = { [section: string]: { [key: string]: string[] } };

const split = (path: string) => {
    const at = path.lastIndexOf('/');
    return { directory: '/' + path.slice(0, Math.max(0, at)), name: path.slice(at + 1) };
};

const names = async (uuid: string, directory: string): Promise<string[]> => {
    const { data } = await http.get(`/api/client/servers/${uuid}/files/list`, { params: { directory } });
    return data.data.map((f: any) => f.attributes.name);
};

const read = async (uuid: string): Promise<Record_> => {
    if (!(await names(uuid, '/')).includes(RECORD)) return {};
    const { data } = await http.get(`/api/client/servers/${uuid}/files/contents`, { params: { file: '/' + RECORD } });
    return typeof data === 'string' ? JSON.parse(data) : data;
};

/** Which of the recorded files are still on the server, so files deleted by hand stop counting. */
const present = async (uuid: string, files: string[]) => {
    const folders = new Map<string, Promise<string[]>>();
    const found = await Promise.all(
        files.map(async (file) => {
            const { directory, name } = split(file);
            if (!folders.has(directory)) folders.set(directory, names(uuid, directory).catch(() => []));
            return (await folders.get(directory)!).includes(name);
        })
    );
    return files.filter((_, i) => found[i]);
};

export default (uuid: string, section: Section) => {
    const [installed, setInstalled] = useState<string[]>([]);

    const refresh = async () => {
        const entries = Object.entries((await read(uuid))[section] || {});
        const kept = await Promise.all(entries.map(async ([key, files]) => ((await present(uuid, files)).length ? key : '')));
        setInstalled(kept.filter(Boolean));
    };

    const save = async (change: (items: { [key: string]: string[] }) => void) => {
        const record = await read(uuid);
        record[section] = record[section] || {};
        change(record[section]);
        await write(uuid, '/' + RECORD, JSON.stringify(record));
        await refresh();
    };

    const add = (key: string, files: string[]) => save((items) => (items[key] = files));

    const uninstall = async (key: string) => {
        const files = await present(uuid, (await read(uuid))[section]?.[key] || []);
        for (const file of files) {
            const { directory, name } = split(file);
            await http.post(`/api/client/servers/${uuid}/files/delete`, { root: directory, files: [name] });
        }
        await save((items) => delete items[key]);
    };

    useEffect(() => {
        refresh().catch((error) => console.error(error));
    }, [uuid]);

    return { installed, add, uninstall };
};
