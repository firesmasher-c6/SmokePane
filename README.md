# Smokepane 1.0.0

A dark theme for Pterodactyl Panel **1.15.2**, built for Minecraft servers.

> **Vibecoded project.** Smokepane was written with AI, with Claude (by Anthropic) credited for code and docs.
> The maintainer tests it by hand on a real panel. There are no automated tests, and the newest changes may not have been tried yet. Back up your panel before installing.

## Features
- Redesigned client area, login and admin panel
- Command palette (Ctrl K)
- Plugin installer (Modrinth, Hangar) and modpack installer (Modrinth), with uninstall
- Version changer, including your own server jars
- Server Splitter: divide one server's resources and ports into several
- Custom panel logo and add-on settings in the admin panel

## Install
Run from this folder, with your panel's path:
```sh
sh install.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```

## Server Splitter
1. Open **Admin > Server Splitter**, enable it and set the splits allowed.
2. Give the main server enough extra ports. Each split uses one port, plus its "Extra ports" value.
3. On a server, open **Manage > Splitter**.

Deleting a split permanently deletes its files, databases and backups, and returns its resources and ports.

## Uninstall
```sh
sh uninstall.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```
Add `--purge` after the panel path to also drop the splitter tables.

## Credits
- Claude (Anthropic): AI-written code and documentation.
- Built on [Pterodactyl Panel](https://github.com/pterodactyl/panel).

## License
MIT. See [LICENSE](LICENSE).
