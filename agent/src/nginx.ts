import { execFile } from 'node:child_process';
import { existsSync, mkdirSync, rmSync } from 'node:fs';
import { isIP } from 'node:net';
import { CONFIG, DATA, HOME, write } from './config';

export const SITES = HOME ? `${HOME}/nginx/conf.d` : '/etc/nginx/conf.d';
export const CERTS = `${DATA}/certs`;
export const WEBROOT = HOME ? `${HOME}/acme` : '/var/www/smokepane-acme';

// Ports below 1024 need root.
const HTTP = CONFIG.httpPort ?? (HOME ? 8080 : 80);
const HTTPS = CONFIG.httpsPort ?? (HOME ? 8443 : 443);
const nginx = (...args: string[]) =>
    HOME
        ? run(`${HOME}/bin/nginx`, '-p', HOME, '-e', `${HOME}/logs/error.log`, '-c', `${HOME}/nginx/nginx.conf`, ...args)
        : run('nginx', ...args);

const run = (command: string, ...args: string[]) =>
    new Promise<string>((resolve, reject) => {
        execFile(command, args, { timeout: 150_000, maxBuffer: 16 * 1024 * 1024 }, (error, stdout, stderr) => {
            if (error) reject(new Error(`${command} failed: ${(stderr || stdout || error.message).trim().slice(-400)}`));
            else resolve(stdout);
        });
    });

const sitePath = (domain: string) => `${SITES}/smokepane-${domain}.conf`;

async function reload() {
    await nginx('-t');
    await nginx('-s', 'reload');
}

/** Without root there is no system nginx, so the agent runs its own. */
export async function startNginx() {
    if (!HOME) return;
    for (const dir of [SITES, `${HOME}/logs`, `${HOME}/tmp`]) mkdirSync(dir, { recursive: true });
    const temp = ['client_body', 'proxy', 'fastcgi', 'uwsgi', 'scgi'].map((n) => `    ${n}_temp_path ${HOME}/tmp/${n};\n`).join('');
    write(`${HOME}/nginx/nginx.conf`, `pid ${HOME}/tmp/nginx.pid;\nevents {}\nhttp {\n    access_log off;\n${temp}    include ${SITES}/*.conf;\n}\n`);
    await reload().catch(() => nginx());
}

function render(domain: string, upstream: string, certificate?: [string, string]) {
    const acme = `    location /.well-known/acme-challenge/ { root ${WEBROOT}; }\n`;
    const proxy = `    location / {
        proxy_pass http://${upstream};
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection $smokepane_upgrade;
    }\n`;
    const listen = (port: number, options = '') => `    listen ${port}${options};\n` + (HOME ? '' : `    listen [::]:${port}${options};\n`);
    const head = `${listen(HTTP)}    server_name ${domain};\n`;
    if (!certificate) return `server {\n${head}${acme}${proxy}}\n`;
    const [cert, key] = certificate;

    return (
        `server {\n${head}${acme}    location / { return 301 https://$host${HTTPS === 443 ? '' : `:${HTTPS}`}$request_uri; }\n}\n` +
        `server {\n${listen(HTTPS, ' ssl')}    server_name ${domain};\n` +
        `    ssl_certificate ${cert};\n    ssl_certificate_key ${key};\n${proxy}}\n`
    );
}

export async function remove(domain: string) {
    for (const path of [sitePath(domain), `${CERTS}/${domain}.crt`, `${CERTS}/${domain}.key`]) rmSync(path, { force: true });
    if (existsSync(`/etc/letsencrypt/live/smokepane-${domain}`)) {
        await run('certbot', 'delete', '--non-interactive', '--cert-name', `smokepane-${domain}`);
    }
    await reload();
}

/** Whether an nginx server_name already answers to the domain. */
function serves(raw: string, domain: string) {
    const name = raw.replace(/^["']+|["']+$/g, '').toLowerCase();
    if (name.startsWith('~')) {
        try {
            return new RegExp(name.slice(1)).test(domain);
        } catch {
            return false;
        }
    }
    if (name.startsWith('*.')) return domain.endsWith(name.slice(1));
    if (name.startsWith('.')) return domain === name.slice(1) || domain.endsWith(name);
    if (name.endsWith('.*')) return domain.startsWith(name.slice(0, -1));

    return name === domain;
}

export function upstreamOf(host: unknown, port: unknown) {
    const address = String(host);
    const number = Number(port);
    const version = isIP(address);
    if (!version || address.includes('%')) throw new Error('Invalid address.');
    if (!Number.isInteger(number) || number < 1 || number > 65535) throw new Error('Invalid port.');

    return version === 6 ? `[${address}]:${number}` : `${address}:${number}`;
}

export async function create(domain: string, body: Record<string, unknown>) {
    const upstream = upstreamOf(body.host, body.port);
    const kind = body.ssl;
    if (kind !== 'none' && kind !== 'letsencrypt' && kind !== 'custom') throw new Error('Unknown SSL type.');
    if (HOME && kind === 'letsencrypt') throw new Error('Let’s Encrypt is not available on this node. Use a custom certificate or none.');
    // Never take over a name that any existing nginx site already answers to.
    for (const match of (await nginx('-T')).matchAll(/(?:^|[;{}])\s*server_name\s+([^;]+);/gm)) {
        if (match[1].split(/\s+/).some((name) => name && serves(name, domain))) throw new Error('nginx already serves that domain.');
    }
    const path = sitePath(domain);
    try {
        let certificate: [string, string] | undefined;
        if (kind === 'custom') {
            certificate = [`${CERTS}/${domain}.crt`, `${CERTS}/${domain}.key`];
            write(certificate[0], String(body.cert));
            write(certificate[1], String(body.key), 0o600);
        }
        write(path, render(domain, upstream, certificate));
        await reload();
        if (kind === 'letsencrypt') {
            const email = CONFIG.email ? ['-m', CONFIG.email] : ['--register-unsafely-without-email'];
            await run('certbot', 'certonly', '--non-interactive', '--agree-tos', ...email, '--webroot', '-w', WEBROOT,
                '--cert-name', `smokepane-${domain}`, '-d', domain, '--deploy-hook', 'nginx -s reload');
            const live = `/etc/letsencrypt/live/smokepane-${domain}`;
            write(path, render(domain, upstream, [`${live}/fullchain.pem`, `${live}/privkey.pem`]));
            await reload();
        }
    } catch (error) {
        await remove(domain);
        throw error;
    }
}
