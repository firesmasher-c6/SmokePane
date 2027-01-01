/** Smokepane reverse proxy agent. Runs as root on each node; the panel only talks to it over HTTP. */
import { timingSafeEqual } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync } from 'node:fs';
import { createServer, type IncomingMessage, type ServerResponse } from 'node:http';
import { createServer as createSecureServer } from 'node:https';
import { CONFIG, HOME, write } from './config';
import { CERTS, SITES, WEBROOT, create, remove, startNginx } from './nginx';
import { createTunnel, removeTunnel, restoreTunnels, stopTunnels, tunnelStatus, renewTunnel } from './tunnels';

const DOMAIN = /^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/;
const TUNNEL = /^[a-f0-9]{32}$/;

// One change at a time, so nginx is never reloaded halfway through another.
let queue: Promise<unknown> = Promise.resolve();
const locked = <T>(task: () => Promise<T>) => {
    const next = queue.then(task);
    queue = next.catch(() => undefined);
    return next;
};

async function read(request: IncomingMessage) {
    const chunks: Buffer[] = [];
    let size = 0;
    for await (const chunk of request) {
        size += chunk.length;
        if (size > 65536) throw new Error('Request too large.');
        chunks.push(chunk);
    }
    return JSON.parse(Buffer.concat(chunks).toString() || '{}');
}

function reply(response: ServerResponse, status: number, data: object) {
    response.writeHead(status, { 'Content-Type': 'application/json' });
    response.end(JSON.stringify(data));
}

async function handle(request: IncomingMessage, response: ServerResponse) {
    const given = Buffer.from(request.headers.authorization ?? '');
    const wanted = Buffer.from(`Bearer ${CONFIG.token}`);
    if (given.length !== wanted.length || !timingSafeEqual(given, wanted)) {
        return reply(response, 401, { error: 'The agent token is wrong.' });
    }
    const [, kind, name = ''] = (request.url ?? '').split('/');
    const { method } = request;
    try {
        if (kind === 'sites' && DOMAIN.test(name) && (method === 'PUT' || method === 'DELETE')) {
            const body = await read(request);
            await locked(() => (method === 'PUT' ? create(name, body) : remove(name)));
            return reply(response, 200, { ok: true });
        }
        if (kind === 'tunnels' && TUNNEL.test(name)) {
            if (method === 'GET') return reply(response, 200, tunnelStatus(name));
            if (method === 'PUT') return reply(response, 200, { url: await createTunnel(name, await read(request)) });
            if (method === 'POST') {
                renewTunnel(name);
                return reply(response, 200, { ok: true });
            }
            if (method === 'DELETE') {
                removeTunnel(name);
                return reply(response, 200, { ok: true });
            }
        }
        reply(response, 404, { error: 'Not found.' });
    } catch (error) {
        reply(response, 422, { error: error instanceof Error ? error.message : String(error) });
    }
}

if ((CONFIG.token ?? '').length < 32) throw new Error('Set a token of at least 32 characters.');
mkdirSync(CERTS, { recursive: true, mode: 0o700 });
// Nodes that only use temporary links may not have nginx.
if (HOME || existsSync(SITES)) {
    mkdirSync(SITES, { recursive: true });
    mkdirSync(WEBROOT, { recursive: true, mode: 0o755 });
    write(`${SITES}/00-smokepane.conf`, "map $http_upgrade $smokepane_upgrade { default upgrade; '' close; }\n");
}
startNginx().catch(console.error);
restoreTunnels();
for (const signal of ['SIGINT', 'SIGTERM'] as const) {
    process.on(signal, () => {
        stopTunnels();
        process.exit(0);
    });
}

const server = CONFIG.cert
    ? createSecureServer({ cert: readFileSync(CONFIG.cert), key: readFileSync(CONFIG.key!) }, handle)
    : createServer(handle);
server.listen(CONFIG.port ?? 8686, CONFIG.listen ?? '127.0.0.1');
