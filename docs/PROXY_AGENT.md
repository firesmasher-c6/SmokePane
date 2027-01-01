# Proxy agent

The agent runs on the machine that hosts the game servers. The panel only talks to it over HTTP(S). Source: `agent/src` (TypeScript), built by Bun, which `npm install` fetches from `agent/package.json`.

| | Root mode | No-root mode |
| --- | --- | --- |
| Install | `sh install.sh --agent` | `sh install.sh --agent --no-root` |
| For | VPS or dedicated node with systemd | Unprivileged containers |
| nginx | The system’s, ports 80 and 443 | Its own static build, ports 8080 and 8443 |
| Let’s Encrypt | Yes (`certbot`) | No |
| Files | `/etc/smokepane-proxy.json`, `/etc/smokepane-proxy/` | `/home/container/smokepane/` |
| Runs as | systemd service `smokepane-proxy` | `sh /home/container/smokepane/start.sh` |

Both modes need the theme folder on that machine and Node.js with npm. `install.sh /var/www/pterodactyl --agent` installs the panel theme and a root agent together.

## Root mode

1. Install Node.js with npm, `openssl` and `curl`. For domain proxies also install `nginx` and `certbot`, and open ports 80 and 443.
2. In the theme folder, as root: `sh install.sh --agent`. Set `AGENT_HOST=<IPv4>` first if the panel reaches the node on another address. Answer `y` to install `cloudflared` for temporary links.
3. Copy the printed URL, token and certificate into the panel (below).
4. Allow port 8686 from the panel’s IP only.

Logs: `journalctl -u smokepane-proxy -f`.

## No-root mode

Needs `node`, `npm`, `openssl` and `curl`. Nothing is installed outside `SMOKEPANE_HOME` (default `/home/container/smokepane`).

| Variable | Default | Meaning |
| --- | --- | --- |
| `AGENT_HOST` | first local IP | IPv4 address the panel uses to reach the agent |
| `AGENT_PORT` | `8686` | Agent port |
| `HTTP_PORT`, `HTTPS_PORT` | `8080`, `8443` | nginx ports; use ports allocated to the container |
| `SMOKEPANE_HOME` | `/home/container/smokepane` | Install folder |

Variables are read only when `config.json` is first created. Edit that file, or delete it and reinstall, to change them.

```sh
sh install.sh --agent --no-root
sh /home/container/smokepane/start.sh
```

The agent runs in the foreground; start it again after a restart. Visitors of domain proxies need the port in the address unless something forwards 80 and 443. Loopback allocations of other containers cannot be reached.

### Same container as the panel

Set `AGENT_HOST=127.0.0.1` and do not expose the agent port. If `npm` is not on the `PATH`, prefix the command with `PATH=/path/to/node/bin:$PATH`.

## Panel settings

In **Admin > Add-ons > Features > Reverse Proxy**:

1. Turn on **Enable reverse proxies**.
2. For each node enter the agent URL and token. For a self-signed certificate (what the installer makes) paste all of it into **Agent certificate**.
3. Choose the kind of proxy:
   - **Temporary links** on: users pick a port and get a random `trycloudflare.com` address. No domain or open web ports needed. The page shows each link’s uptime and has a **New link** button (once a minute per link). For testing only.
   - **Renew temporary links every** (hours): 0, the default, never renews automatically. Any other value, up to 168, shows a countdown and replaces new links on that schedule. Existing links keep the value they were created with.
   - Off: users enter a domain. Own domains are proven with a TXT record; names under your Cloudflare zones also need the node’s public IPv4.
4. Set **Proxies per server**. Override it per server in Build Configuration (see [Paymenter](PAYMENTER.md)).

## Updating

Replace the theme files and reinstall the theme on the panel (this adds new routes), then run the same install command again; the token and certificate are kept. In no-root mode stop the old agent first with `pkill smokepane-proxy; pkill cloudflared`, then run `start.sh`.

## New token or certificate

Delete `config.json` (no-root) or `/etc/smokepane-proxy.json` (root), reinstall, restart, and paste the new values into the panel.

## Troubleshooting

| Problem | Check |
| --- | --- |
| Could not reach the proxy agent | `curl -ksS https://127.0.0.1:8686/` on the node should answer that the token is wrong. Then read `storage/logs` on the panel. |
| `cURL error 77` | The saved certificate is damaged. Paste it again. |
| `EADDRINUSE` | The agent is already running. |
| `This container has no npm` | Add Node.js to the `PATH`, as above. |
| cloudflared could not start | It is missing, or outbound connections are blocked. |

## API

All requests need `Authorization: Bearer <token>`.

| Request | Body | Result |
| --- | --- | --- |
| `PUT /sites/{domain}` | `host`, `port`, `ssl` (`none`, `letsencrypt`, `custom`), `cert`, `key` | Creates an nginx site |
| `DELETE /sites/{domain}` | | Removes it |
| `PUT /tunnels/{32 hex id}` | `host`, `port`, `ttl` (seconds) | `{url}` |
| `GET /tunnels/{id}` | | `{url, uptime, ttl, remaining}` |
| `POST /tunnels/{id}` | | Replaces the link |
| `DELETE /tunnels/{id}` | | Stops it |

To work on the agent: `cd agent && npm install && npm run typecheck && npm run build`.

## cloudflared version
The installers download cloudflared 2026.12.2 and check its SHA-256 before using it. An existing `cloudflared` is left as it is, so delete it and run the installer again to replace it. To move to a newer release, change the version and both checksums in `agent/install.sh` and `agent/install-no-root.sh`.
