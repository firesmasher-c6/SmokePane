import { readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';

export interface Config {
    token: string;
    listen?: string;
    port?: number;
    cert?: string;
    key?: string;
    email?: string;
    httpPort?: number;
    httpsPort?: number;
}

/** Set by --no-root installs: every file then lives under this folder. */
export const HOME = process.env.SMOKEPANE_HOME;
export const DATA = HOME ? `${HOME}/data` : '/etc/smokepane-proxy';

export const CONFIG: Config = JSON.parse(readFileSync(HOME ? `${HOME}/config.json` : '/etc/smokepane-proxy.json', 'utf8'));

/** Replaces the file in one step, so a crash never leaves half of it. */
export const write = (path: string, text: string, mode = 0o644) => {
    const temp = `${path}.tmp`;
    rmSync(temp, { force: true });
    writeFileSync(temp, text, { mode });
    renameSync(temp, path);
};
