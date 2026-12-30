#!/bin/sh
# Usage: sh uninstall.sh /var/www/pterodactyl [--purge]
# --purge also drops the splitter and SSO link tables. Split servers themselves are never deleted.
set -eu
P=${1:?panel path}; B="$P/.smokepane-backup"; PURGE=${2:-}
[ -f "$B/list" ] || { echo "No backup found. Nothing changed."; exit 1; }
cd "$P"
if [ "$PURGE" = "--purge" ]; then
    php artisan migrate:rollback --force --path=database/migrations/2026_12_29_000000_create_smokepane_splitter_tables.php \
        || echo "Could not drop the splitter tables; they can be removed by hand."
    php artisan migrate:reset --force --path=database/migrations/2026_12_30_000000_create_smokepane_sso_links_table.php \
        || echo "Could not drop the SSO link table; it can be removed by hand."
    php artisan migrate:reset --force --path=database/migrations/2026_12_31_000000_create_smokepane_subdomains_table.php \
        || echo "Could not drop the subdomain table; it can be removed by hand."
    php artisan migrate:reset --force --path=database/migrations/2027_01_01_000000_create_smokepane_env_table.php \
        || echo "Could not drop the environment table; it can be removed by hand."
    php artisan migrate:reset --force --path=database/migrations/2027_01_02_000000_create_smokepane_announcement_dismissals_table.php \
        || echo "Could not drop the announcement table; it can be removed by hand."
    php artisan migrate:reset --force --path=database/migrations/2027_01_03_000000_create_smokepane_bandwidth_tables.php \
        || echo "Could not drop the bandwidth tables; they can be removed by hand."
fi
php artisan smokepane:inject --remove
while read -r f; do
    if [ -f "$B/files/$f" ]; then cp -p "$B/files/$f" "$P/$f"; else rm -f "$P/$f"; fi
done < "$B/list"
rmdir app/Services/Smokepane 2>/dev/null || true
rm -rf public/smokepane "$B"
rm -f storage/app/smokepane-eggs.json storage/app/smokepane-rules.json storage/app/smokepane-turnstile.json storage/app/smokepane-subdomains.json storage/app/smokepane-roles.json storage/app/smokepane-announcements.json
php artisan view:clear
php artisan route:clear
php artisan queue:restart
echo "Removed. Now in $P run: yarn build:production"
