import { spawn, type ChildProcess } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { DATA, write } from './config';
import { upstreamOf } from './nginx';

const STATE = `${DATA}/tunnels.json`;

interface Tunnel {
    upstream: string;
    url?: string;
    child?: ChildProcess;
    timer?: NodeJS.Timeout;
    ttl: number; // seconds, 0 = no renewal
    expires?: number; // ms since epoch
    renew?: NodeJS.Timeout;
    planned?: boolean;
    since?: number; // when the current link appeared
}

const tunnels = new Map<string, Tunnel>();

const save = () => write(STATE, JSON.stringify(Object.fromEntries([...tunnels].map(([id, t]) => [id, { upstream: t.upstream, ttl: t.ttl, expires: t.expires }]))), 0o600);

/** Replaces the link when its lifetime ends. */
function schedule(tunnel: Tunnel) {
    clearTimeout(tunnel.renew);
    if (!tunnel.ttl) return;
    if (!tunnel.expires || tunnel.expires <= Date.now()) tunnel.expires = Date.now() + tunnel.ttl * 1000;
    tunnel.renew = setTimeout(() => {
        tunnel.planned = true;
        tunnel.expires = undefined;
        tunnel.url = undefined;
        tunnel.child?.kill();
    }, tunnel.expires - Date.now());
    save();
}

/** Runs cloudflared and resolves with the random address it prints. Restarts it if it exits. */
function start(id: string, tunnel: Tunnel) {
    return new Promise<string>((resolve, reject) => {
        const child = spawn('cloudflared', ['tunnel', '--no-autoupdate', '--url', `http://${tunnel.upstream}`], { stdio: ['ignore', 'ignore', 'pipe'] });
        const timeout = setTimeout(() => {
            reject(new Error('cloudflared did not return an address.'));
            child.kill();
        }, 45_000);
        let log = '';
        tunnel.child = child;
        tunnel.url = undefined;
        child.stderr.on('data', (chunk) => {
            if (tunnel.url) return;
            log = (log + chunk).slice(-8000);
            const url = log.match(/https:\/\/(?!api\.)[a-z0-9-]+\.trycloudflare\.com/)?.[0];
            if (url) {
                tunnel.url = url;
                tunnel.since = Date.now();
                clearTimeout(timeout);
                schedule(tunnel);
                resolve(url);
            }
        });
        const ended = () => {
            clearTimeout(timeout);
            reject(new Error('cloudflared could not start.'));
            if (tunnels.get(id) !== tunnel || tunnel.child !== child) return;
            tunnel.url = undefined;
            clearTimeout(tunnel.timer);
            // A planned renewal starts again at once; a crash waits.
            const { planned } = tunnel;
            tunnel.planned = false;
            tunnel.timer = setTimeout(() => start(id, tunnel).catch(console.error), planned ? 1_000 : 30_000);
        };
        child.once('error', ended);
        child.once('exit', ended);
    });
}

export function removeTunnel(id: string) {
    const tunnel = tunnels.get(id);
    if (!tunnel) return;
    tunnels.delete(id);
    clearTimeout(tunnel.timer);
    clearTimeout(tunnel.renew);
    tunnel.child?.kill();
    save();
}

export async function createTunnel(id: string, body: Record<string, unknown>) {
    const ttl = Math.min(Math.max(Math.trunc(Number(body.ttl)) || 0, 0), 604800);
    const tunnel: Tunnel = { upstream: upstreamOf(body.host, body.port), ttl };
    removeTunnel(id);
    tunnels.set(id, tunnel);
    try {
        const url = await start(id, tunnel);
        save();
        return url;
    } catch (error) {
        removeTunnel(id);
        throw error;
    }
}

/** Swaps the link for a new one. */
export function renewTunnel(id: string) {
    const tunnel = tunnels.get(id);
    if (!tunnel) throw new Error('No such temporary link.');
    clearTimeout(tunnel.renew);
    tunnel.expires = undefined;
    tunnel.url = undefined;
    if (tunnel.child && tunnel.child.exitCode === null && tunnel.child.signalCode === null) {
        tunnel.planned = true;
        tunnel.child.kill();
    } else {
        clearTimeout(tunnel.timer);
        start(id, tunnel).catch(console.error);
    }
}

export function tunnelStatus(id: string) {
    const tunnel = tunnels.get(id);
    return {
        url: tunnel?.url ?? null,
        uptime: tunnel?.url && tunnel.since ? Math.round((Date.now() - tunnel.since) / 1000) : 0,
        ttl: tunnel?.ttl ?? 0,
        remaining: tunnel?.expires ? Math.max(0, Math.round((tunnel.expires - Date.now()) / 1000)) : 0,
    };
}

export function restoreTunnels() {
    if (!existsSync(STATE)) return;
    let state: Record<string, any>;
    try {
        state = JSON.parse(readFileSync(STATE, 'utf8'));
    } catch (error) {
        console.error('tunnels.json is unreadable; temporary links were not restored.', error);
        return;
    }
    for (const [id, saved] of Object.entries<any>(state)) {
        // Older versions saved only the upstream.
        const tunnel: Tunnel = typeof saved === 'string' ? { upstream: saved, ttl: 0 } : { ...saved };
        tunnels.set(id, tunnel);
        start(id, tunnel).catch(console.error);
    }
}

/** Without this, cloudflared keeps running after the agent stops. */
export const stopTunnels = () => tunnels.forEach((t) => t.child?.kill());
