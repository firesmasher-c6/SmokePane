#!/bin/sh
# Usage: sh uninstall.sh /var/www/pterodactyl [--purge]
# --purge also drops the theme's tables and added columns. Split servers themselves are never deleted.
set -eu
umask 022
P=${1:?panel path}; PURGE=${2:-}
case "$PURGE" in ''|--purge) ;; *) echo "Unknown option: $PURGE. Nothing changed."; exit 1 ;; esac
# Absolute, so a relative panel path still works after changing into it.
P=$(cd "$P" && pwd); B="$P/.smokepane-backup"
[ -f "$B/list" ] || { echo "No backup found. Nothing changed."; exit 1; }
cd "$P"
trap '[ $? = 0 ] || echo "Uninstall stopped partway. Fix the error and run it again; the backup is still in $B."' EXIT
OWNER=$(stat -c '%U:%G' storage/framework)

# Without the theme every administrator has full access again.
if grep -q '"users":{"' storage/app/smokepane-roles.json 2>/dev/null; then
    echo "WARNING: some administrators have limited roles. They will have FULL access after this."
    echo "Remove their administrator flag under Admin > Users if they should not."
fi

if [ "$PURGE" = "--purge" ]; then
    # Newest first.
    for m in \
        2027_01_11_000000_add_smokepane_subdomain_targets \
        2027_01_09_000000_create_smokepane_proxies_table \
        2027_01_08_000000_create_smokepane_import_profiles_table \
        2027_01_07_000000_add_smokepane_fix_columns \
        2027_01_06_000000_create_smokepane_wipes_table \
        2027_01_05_000000_create_smokepane_bin_table \
        2027_01_04_000000_create_smokepane_subdomain_limits_table \
        2027_01_03_000000_create_smokepane_bandwidth_tables \
        2027_01_02_000000_create_smokepane_announcement_dismissals_table \
        2027_01_01_000000_create_smokepane_env_table \
        2026_12_31_000000_create_smokepane_subdomains_table \
        2026_12_30_000000_create_smokepane_sso_links_table \
        2026_12_29_000000_create_smokepane_splitter_tables
    do
        [ -f "database/migrations/$m.php" ] || continue
        php artisan migrate:reset --force --path="database/migrations/$m.php"
    done
fi

php artisan smokepane:inject --remove
while IFS= read -r f; do
    if [ -f "$B/files/$f" ]; then cp -p "$B/files/$f" "$P/$f"; else rm -f "$P/$f"; fi
done < "$B/list"
rmdir app/Services/Smokepane 2>/dev/null || true
rm -rf public/smokepane
rm -f storage/app/smokepane-*.json

if command -v composer >/dev/null 2>&1; then
    COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-interaction
fi
php artisan optimize:clear
php artisan view:clear
# Artisan run as root leaves logs and caches the web server cannot write to.
if [ "$(id -u)" = 0 ]; then chown -R "$OWNER" storage bootstrap/cache; fi
php artisan queue:restart
# Drop PHP-FPM's opcache so it stops running the removed code.
if [ "$(id -u)" = 0 ] && command -v systemctl >/dev/null 2>&1; then
    for u in $(systemctl list-units --type=service --state=running --plain --no-legend 'php*fpm*' | awk '{print $1}'); do systemctl reload "$u"; done
fi
# Removed last, so a failed run can be repeated.
rm -rf "$B"
echo "Removed. Now in $P run: yarn build:production"
