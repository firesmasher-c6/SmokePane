#!/bin/sh
# Usage: sh install.sh /var/www/pterodactyl
set -eu
umask 022
SRC=$(cd "$(dirname "$0")" && pwd); P=${1:?panel path}
grep -q "'version' => '1.15.2'" "$P/config/app.php" || { echo "Only panel 1.15.2 is supported. Nothing changed."; exit 1; }
P=$(cd "$P" && pwd); B="$P/.smokepane-backup"; mkdir -p "$B"
trap '[ $? = 0 ] || echo "Install failed partway. Fix the error and run it again, or undo with: sh uninstall.sh $P"' EXIT
cd "$SRC"
find app database resources public tailwind.config.js -type f | while read -r f; do
    # A file that changed since we installed it (a panel update) needs a fresh backup.
    was=$(awk -v f="$f" '$3 == f { print $1 " " $2 }' "$B/sums" 2>/dev/null | tail -n 1)
    if [ -n "$was" ] && [ -f "$P/$f" ] && [ "$(cksum < "$P/$f")" != "$was" ]; then
        mkdir -p "$B/files/$(dirname "$f")"; cp -p "$P/$f" "$B/files/$f"
    fi
    if ! grep -qxF "$f" "$B/list" 2>/dev/null; then
        if [ -f "$P/$f" ]; then mkdir -p "$B/files/$(dirname "$f")"; cp -p "$P/$f" "$B/files/$f"; fi
        echo "$f" >> "$B/list"
    fi
    mkdir -p "$P/$(dirname "$f")"; cp "$f" "$P/$f"
    echo "$(cksum < "$f") $f" >> "$B/sums"
done
cd "$P"
OWNER=$(stat -c '%U:%G' storage/framework)
# The web server must be able to read every file this theme adds.
while read -r f; do
    chmod 644 "$f"
    d=$(dirname "$f")
    while [ "$d" != . ]; do chmod u+rwx,go+rx "$d"; d=$(dirname "$d"); done
    if [ "$(id -u)" = 0 ]; then chown "$OWNER" "$f" "$(dirname "$f")"; fi
done < "$B/list"
if command -v composer >/dev/null 2>&1; then
    COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction
fi
php artisan optimize:clear
php artisan smokepane:inject
php artisan migrate --force --path=database/migrations/2026_12_29_000000_create_smokepane_splitter_tables.php
php artisan migrate --force --path=database/migrations/2026_12_30_000000_create_smokepane_sso_links_table.php
php artisan migrate --force --path=database/migrations/2026_12_31_000000_create_smokepane_subdomains_table.php
php artisan migrate --force --path=database/migrations/2027_01_01_000000_create_smokepane_env_table.php
php artisan migrate --force --path=database/migrations/2027_01_02_000000_create_smokepane_announcement_dismissals_table.php
php artisan migrate --force --path=database/migrations/2027_01_03_000000_create_smokepane_bandwidth_tables.php
php artisan migrate --force --path=database/migrations/2027_01_04_000000_create_smokepane_subdomain_limits_table.php
php artisan migrate --force --path=database/migrations/2027_01_05_000000_create_smokepane_bin_table.php
php artisan migrate --force --path=database/migrations/2027_01_06_000000_create_smokepane_wipes_table.php
php artisan migrate --force --path=database/migrations/2027_01_07_000000_add_smokepane_fix_columns.php
mkdir -p public/smokepane
php artisan view:clear
php artisan config:clear
# Artisan run as root leaves logs and caches the web server cannot write to.
if [ "$(id -u)" = 0 ]; then chown -R "$OWNER" storage bootstrap/cache public/smokepane; fi
php artisan queue:restart
# Drop PHP-FPM's opcache so it loads the new classes.
if [ "$(id -u)" = 0 ] && command -v systemctl >/dev/null 2>&1; then
    for u in $(systemctl list-units --type=service --state=running --plain --no-legend 'php*fpm*' | awk '{print $1}'); do systemctl reload "$u"; done
fi
echo "Installed. Now in $P run: yarn build:production"
echo "Restart Wings on every node so the recycle bin takes effect."
