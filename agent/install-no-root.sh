#!/bin/sh
# Installs the agent without root, for unprivileged containers.
# Optional: AGENT_HOST, AGENT_PORT, HTTP_PORT, HTTPS_PORT (use the ports your container was given).
set -eu
cd "$(dirname "$0")"
H=${SMOKEPANE_HOME:-/home/container/smokepane}
for c in npm node openssl curl; do
    command -v "$c" >/dev/null 2>&1 || { echo "This container has no $c."; exit 1; }
done
umask 077
mkdir -p "$H/bin" "$H/data"
export HOME="$H"
npm install
npm run build
cp dist/smokepane-proxy "$H/bin/smokepane-proxy.new"
mv "$H/bin/smokepane-proxy.new" "$H/bin/smokepane-proxy"
node fetch-nginx.js "$H/bin/nginx"
if [ ! -x "$H/bin/cloudflared" ]; then
    case $(uname -m) in x86_64) a=amd64 ;; aarch64) a=arm64 ;; *) echo "Unsupported CPU."; exit 1 ;; esac
    case $a in amd64) sum=758796d8fdea3c095a6899865e50a7a80b99d12d63a6e0e881ac14dcb1da51c2 ;; arm64) sum=4dcab96c353485a9b7f3919c2762f2875560553469460c821a696b6f16e2d947 ;; esac
    curl -fsSL -o "$H/bin/cloudflared.new" "https://github.com/cloudflare/cloudflared/releases/download/2026.12.2/cloudflared-linux-$a"
    echo "$sum  ""$H/bin/cloudflared.new" | sha256sum -c - >/dev/null || { rm -f "$H/bin/cloudflared.new"; echo "cloudflared checksum mismatch."; exit 1; }
    chmod 700 "$H/bin/cloudflared.new"
    mv "$H/bin/cloudflared.new" "$H/bin/cloudflared"
fi
if [ ! -f "$H/config.json" ]; then
    IP=${AGENT_HOST:-$(hostname -i | awk '{print $1}')}
    PORT=${AGENT_PORT:-8686}
    T=$(openssl rand -hex 32)
    openssl req -x509 -newkey rsa:2048 -nodes -days 3650 -subj "/CN=$IP" -addext "subjectAltName=IP:$IP" \
        -keyout "$H/data/agent.key" -out "$H/data/agent.crt" 2>/dev/null
    printf '{\n  "token": "%s",\n  "listen": "0.0.0.0",\n  "port": %s,\n  "cert": "%s/data/agent.crt",\n  "key": "%s/data/agent.key",\n  "httpPort": %s,\n  "httpsPort": %s\n}\n' \
        "$T" "$PORT" "$H" "$H" "${HTTP_PORT:-8080}" "${HTTPS_PORT:-8443}" > "$H/config.json"
    printf '\nAgent URL:   https://%s:%s\nAgent token: %s\nAgent certificate:\n' "$IP" "$PORT" "$T"
    cat "$H/data/agent.crt"
fi
printf '#!/bin/sh\nexport SMOKEPANE_HOME="%s" PATH="%s/bin:$PATH"\nexec "%s/bin/smokepane-proxy"\n' "$H" "$H" "$H" > "$H/start.sh"
chmod 700 "$H/start.sh"
echo "Start the agent with: sh $H/start.sh (use this as the container's startup command)."
