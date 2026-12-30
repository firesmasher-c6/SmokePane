# Smokepane 1.1.0

A dark theme for Pterodactyl Panel **1.15.2**, built for Minecraft servers.

> **Vibecoded project.** Smokepane was written with AI, with Claude (by Anthropic) credited for code and docs.
> The maintainer tests it by hand on a real panel. There are no automated tests, and the newest changes may not have been tried yet. Back up your panel before installing.

## Features

**Look and navigation**
- Redesigned client area, login and admin panel
- Command palette (Ctrl K) to jump to pages, server consoles and files
- Collapsible sidebar (Ctrl B)
- Custom panel logo

**Server tools**
- Plugin installer (Modrinth, Hangar) and modpack installer (Modrinth), with uninstall
- Version changer, including your own server jars
- Server Splitter: divide one server's resources and ports into several
- Startup command editor (off by default)
- Egg changer: move a server to another egg in the same nest (on by default)

**Administration and accounts**
- Egg Catalog: install, update and remove eggs from the official Pterodactyl repositories
- Cloudflare Turnstile on the login and password reset forms
- Sign in with Google, Discord, GitHub or a custom OpenID Connect provider
- SSO Rules: give Discord roles or call a webhook when a linked user matches conditions

## Requirements
- Pterodactyl Panel **1.15.2**. The installer refuses other versions.
- What you need to build the panel's frontend (Node.js and Yarn).
- The panel's usual cron entry for the scheduler, for SSO Rules.
- Outbound access to github.com for the Egg Catalog. The installers, version lists, images and fonts also load from third-party services.

## Install
Run from this folder, with your panel's path:
```sh
sh install.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```

The installer overwrites some panel files, including any you have customised. Originals are saved in `.smokepane-backup` inside the panel folder. It also adds routes and a scheduled task, and runs the theme's database migrations.

To reapply or update the theme, run the same commands again.

## Add-ons
Open **Admin > Add-ons** to set the logo, turn the plugin, modpack and version installers on or off, hide built-in server types and set up sign-in.

**Version changer.** Built-in types: Paper, Folia, Velocity, Purpur, Vanilla, Snapshot, Fabric, Leaf, DivineMC, Canvas, Leaves, Pufferfish, ASPaper, Mohist, Arclight, Sponge, BungeeCord and Waterfall. Add your own under **Your versions**, one `version URL` per line. The server must be stopped, and its server jar is replaced.

Do not put private download links or tokens there: these settings are saved in `public/smokepane/addons.json`, which anyone can read.

**Modpacks.** Stop the server before installing one.

**Startup command.** Switch editing on, then optionally limit it to certain nests or eggs. With nothing ticked, every egg is allowed. Users need permission to update startup settings. An edited command runs inside the server's container, so only enable this for users you trust with that.

**Egg changer.** Found in a server's **Settings**. Users need both the reinstall and startup update permissions. The startup command and Docker image reset to the new egg's defaults, and reinstalling can overwrite or delete files.

## Egg Catalog
Open **Admin > Egg Catalog**. An egg that servers or other eggs still use cannot be removed. Use **Refresh** to download the latest catalog.

## Sign-in
1. In **Admin > Add-ons > Sign-in**, copy the provider's redirect URL and register it with the provider. It is built from your panel's `APP_URL`.
2. Enter the client ID and secret, switch the provider on and save.

Sign-in never creates accounts. It works for an existing user who has linked the provider on their **Account** page (password required), or whose email the provider has verified. Accounts with two-factor authentication must use their password.

## Cloudflare Turnstile
Create a widget for your panel's domain in the Cloudflare dashboard, then enter both keys under **Admin > Add-ons > Security** and switch it on. It covers the password login and password reset forms, not outside sign-in providers. The panel must be able to reach challenges.cloudflare.com.

Locked out? Delete the settings file on the panel server:
```sh
rm /var/www/pterodactyl/storage/app/smokepane-turnstile.json
```

## SSO Rules
Open **Admin > SSO Rules**. Each rule has conditions (match all or any, each can be negated) and one action:

- **Discord role:** needs a bot token, and the server and role IDs. The bot must be in your Discord server with permission to manage that role. A rule can also remove the role when it stops matching.
- **Webhook:** sends JSON to an `https://` URL with the user ID, username, linked accounts and whether the rule matched. With a secret saved, the `X-Signature` header is an HMAC-SHA256 of the body.

Conditions: has a linked account, owns at least N servers (all or not suspended), has a suspended server, has a server shared with them, has two-step verification, is an administrator, account age, and email domain.

Rules apply only to users with a linked account. They are checked every five minutes.

## Server Splitter
1. Open **Admin > Server Splitter**, enable it and set the splits allowed and the minimum resources.
2. Give the main server enough extra ports. Each split uses one port, plus its "Extra ports" value.
3. On a server, open **Manage > Splitter**.

Only the server owner or an administrator can manage splits. Splits stay on the main server's node, are suspended and unsuspended with it, and cannot be split again.

Deleting a split permanently deletes its files, databases and backups, and returns its resources and ports. **Deleting the main server also deletes all of its splits.**

## Other panel changes
The limit on remote file downloads is raised to 100 per 10 minutes per server, for the installers.

## Uninstall
```sh
sh uninstall.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```
Add `--purge` after the panel path to also drop the splitter and SSO link tables. Split servers are not deleted by uninstalling.

The sign-in settings (`storage/app/smokepane-sso.json`, with encrypted secrets) and the list of installed catalog eggs (`storage/app/smokepane-eggs-installed.json`) are left behind. Delete them by hand if you don't want them.

## Credits
- Claude (Anthropic): AI-written code and documentation.
- Built on [Pterodactyl Panel](https://github.com/pterodactyl/panel).

## License
MIT. See [LICENSE](LICENSE). Changes are listed in [CHANGELOG.md](CHANGELOG.md).
