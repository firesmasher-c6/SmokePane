#!/bin/sh
# Builds the agent from agent/src and runs it on this node. Run as root.
set -eu
cd "$(dirname "$0")"
[ "$(id -u)" = 0 ] || { echo "Run as root."; exit 1; }
for c in npm openssl curl systemctl; do
    command -v "$c" >/dev/null 2>&1 || { echo "Please install $c first."; exit 1; }
done
npm install
npm run build
install -m 755 dist/smokepane-proxy /usr/local/bin/smokepane-proxy
if ! command -v cloudflared >/dev/null 2>&1; then
    printf 'Install cloudflared for temporary links? [y/N] '; read -r yes || yes=n
    if [ "$yes" = y ]; then
        case $(uname -m) in x86_64) a=amd64 ;; aarch64) a=arm64 ;; *) echo "Install cloudflared yourself."; a= ;; esac
        if [ -n "$a" ]; then
            case $a in amd64) sum=758796d8fdea3c095a6899865e50a7a80b99d12d63a6e0e881ac14dcb1da51c2 ;; arm64) sum=4dcab96c353485a9b7f3919c2762f2875560553469460c821a696b6f16e2d947 ;; esac
            curl -fsSL -o /usr/local/bin/cloudflared.new "https://github.com/cloudflare/cloudflared/releases/download/2026.12.2/cloudflared-linux-$a"
            echo "$sum  "/usr/local/bin/cloudflared.new | sha256sum -c - >/dev/null || { rm -f /usr/local/bin/cloudflared.new; echo "cloudflared checksum mismatch."; exit 1; }
            chmod 755 /usr/local/bin/cloudflared.new
            mv /usr/local/bin/cloudflared.new /usr/local/bin/cloudflared
        fi
    fi
fi
C=/etc/smokepane-proxy.json
mkdir -p -m 700 /etc/smokepane-proxy
if [ ! -f "$C" ]; then
    # Set AGENT_HOST if the panel reaches this node on another IPv4 address.
    H=${AGENT_HOST:-$(hostname -I | awk '{print $1}')}
    T=$(openssl rand -hex 32)
    D=/etc/smokepane-proxy
    openssl req -x509 -newkey rsa:2048 -nodes -days 3650 -subj "/CN=$H" -addext "subjectAltName=IP:$H,IP:127.0.0.1" \
        -keyout "$D/agent.key" -out "$D/agent.crt" 2>/dev/null
    (umask 077; printf '{\n  "token": "%s",\n  "listen": "0.0.0.0",\n  "port": 8686,\n  "cert": "%s/agent.crt",\n  "key": "%s/agent.key",\n  "email": ""\n}\n' "$T" "$D" "$D" > "$C")
    printf '\nAgent URL:   https://%s:8686\nAgent token: %s\nAgent certificate:\n' "$H" "$T"
    cat "$D/agent.crt"
    echo "Enter these in Admin > Add-ons, and allow port 8686 from the panel only."
fi
cp smokepane-proxy.service /etc/systemd/system/
systemctl daemon-reload
systemctl enable smokepane-proxy
systemctl restart smokepane-proxy
