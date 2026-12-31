# Smokepane 1.3.1

A dark theme for Pterodactyl Panel **1.15.2**, built for Minecraft servers.

> **Vibecoded project.** Smokepane was written with AI, with Claude (by Anthropic) credited for code and docs.
> The maintainer tests it by hand on a real panel. There are no automated tests, and the newest changes may not have been tried yet. Back up your panel before installing.

## Video

[![Watch the SmokePane video](images/thumbnail.png)](https://www.youtube.com/watch?v=y7nklm5GwkQ)

## Screenshots

Each page with the default look and with custom appearance settings.

| Default | Customized |
| --- | --- |
| ![Dashboard, default look](images/dashboard-default.png) | ![Dashboard, customized](images/dashboard.png) |
| ![Console, default look](images/console-default.png) | ![Console, customized](images/console.png) |
| ![File manager, default look](images/files-default.png) | ![File manager, customized](images/files.png) |
| ![Plugin installer, default look](images/plugins-default.png) | ![Plugin installer, customized](images/plugins.png) |
| ![Startup settings, default look](images/startup-default.png) | ![Startup settings, customized](images/startup.png) |
| ![Activity log, default look](images/activity-default.png) | ![Activity log, customized](images/activity.png) |
| ![Resource graphs, default look](images/graphs-default.png) | ![Resource graphs, customized](images/graphs.png) |

## Features

**Look and navigation**
- Redesigned client area, login and admin panel
- Command palette (Ctrl K) to jump to pages, server consoles and files
- Collapsible sidebar (Ctrl B)
- Custom panel logo
- Privacy Settings: blur IP addresses, emails, keys and names (and optionally console output) until hovered, set from the dashboard sidebar and saved per browser
- Panel Appearance: presets, colors, corner rounding, glass, font, background image and custom CSS
- Redesigned dashboard and account pages
- Dashboard with every server you can access, pinned servers, shared tags and split drop-downs
- Redesigned two-factor page and login card with provider logos
- Themed modals and confirmations, including sign out

**Server tools**
- File manager with drag and drop uploads, right-click menu, keyboard shortcuts and previews
- Recycle bin: recover deleted files for 3 days
- Config editor for server.properties and other config files
- Bedrock addon installer (.mcaddon, .mcpack, .zip)
- Bandwidth usage per server
- Plugin installer (Modrinth, Hangar) and modpack installer (Modrinth), with uninstall
- Version changer, including your own server jars
- Server Splitter: divide one server's resources and ports into several
- Startup command editor (off by default)
- Egg changer: move a server to another egg in the same nest (on by default)

**Administration and accounts**
- Announcements: banners in the panel
- Admin Roles: limit what each administrator can see and change
- Split and subdomain slots per server, also through the application API and Paymenter
- Version and new release notice on the admin overview
- Egg Catalog: install, update and remove eggs from the official Pterodactyl repositories
- Player Manager: online players, inventories, operator, whitelist, kick, ban and giving items
- Environment variables: encrypted, masked and shown only to the server owner
- Server Importer over SFTP or an archive link (off by default)
- Subdomains through Cloudflare (off by default)
- Cloudflare Turnstile on the login and password reset forms
- Sign in with Google, Discord, GitHub or a custom OpenID Connect provider
- SSO Rules: give Discord roles or call a webhook when a linked user matches conditions

## Requirements
- Pterodactyl Panel **1.15.2**. The installer refuses other versions.
- What you need to build the panel's frontend (Node.js and Yarn).
- The panel's usual cron entry for the scheduler, for SSO Rules, bandwidth and recycle bin cleanup.
- A current Wings, for the recycle bin.
- Outbound access to github.com for the Egg Catalog, and to api.github.com for the update notice. The installers, version lists, images and fonts also load from third-party services.

## Install
Run from this folder, with your panel's path:
```sh
sh install.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```

The installer overwrites some panel files, including any you have customised. Originals are saved in `.smokepane-backup` inside the panel folder. It also adds routes and a scheduled task, and runs the theme's database migrations.

To reapply or update the theme, run the same commands again. After installing, restart Wings on every node so the recycle bin takes effect.

## Dashboard
The dashboard lists every server you own or that is shared with you. Pinned servers come first, then your own, then shared ones, which carry a **Shared** tag. Each card shows the node name and CPU, RAM and disk usage against the server's limits.

On servers shared with you, the start, restart, stop and console buttons appear only if you have that permission.

A main server with splits has a button that opens them underneath it. A split shared with you without its main server is listed on its own.

Pins are saved per browser. Administrators no longer see other users' servers here; use the admin panel or search in the command palette (Ctrl K).

## Console
Below CPU and Memory, the **Uptime** card shows how long the server has run and graphs CPU and memory use, from the readings received while the page is open.

Network figures come from Wings. A replacement node that does not measure traffic, and reports zero, shows 0 Bytes.

## Sign-in page
The two-factor page takes the 6-digit code or a 10-character recovery code in separate boxes, supports paste and autofill, and submits when the last character is entered.

## Updates
**Admin > Overview** shows the installed Smokepane version and tells you when [a newer release](https://github.com/firesmasher-c6/SmokePane/releases) is on GitHub. The panel server asks `api.github.com` and remembers the answer for 6 hours. Release tags are the theme version, such as `1.3.1`. Nothing is updated automatically.

## Panel Appearance
Open **Admin > Panel Appearance**. Pick a preset or set the background, menu, sidebar, panel tint, text, accent and button colors, corner rounding, tint strength, blur, glow and font. You can also add a background image (`https://` URL) and custom CSS. **Save appearance** applies it to the client area and login page; users see it on their next page load. **Reset to default** restores the original look. The admin panel follows the background, menu, text and corner settings. Images hosted elsewhere are loaded directly by each visitor's browser.

The settings are saved in `public/smokepane/appearance.json` and `appearance.css`, which anyone can read. Changes need no frontend rebuild.

## Recycle bin
On by default (**Admin > Add-ons > Installers**). Files deleted in the file manager move to `.smokepane-bin`, which is hidden from the file manager and SFTP, and are removed after 3 days. They still use disk space.

Open **Files > Trash bin** to search, restore or permanently delete items. Restoring puts an item back where it was, and fails if something with that name is already there. Restoring needs the file create permission, and permanent deletion needs file delete. Folders are restored or deleted whole; their contents cannot be browsed.

Until Wings enforces the hidden folder (restart it once after installing), delete removes files permanently, and the trash bin shows a warning. Deleting over SFTP is always permanent.

## Add-ons
Open **Admin > Add-ons** to set the logo, turn the plugin, modpack and version installers on or off, hide built-in server types and set up sign-in.

**Version changer.** Built-in types: Paper, Folia, Velocity, Purpur, Vanilla, Snapshot, Fabric, Leaf, DivineMC, Canvas, Leaves, Pufferfish, ASPaper, Mohist, Arclight, Sponge, BungeeCord and Waterfall. Add your own under **Your versions**, one `version URL` per line. The server must be stopped, and its server jar is replaced.

Do not put private download links or tokens there: these settings are saved in `public/smokepane/addons.json`, which anyone can read.

**Modpacks.** Stop the server before installing one.

**Startup command.** Switch editing on, then optionally limit it to certain nests or eggs. With nothing ticked, every egg is allowed. Users need permission to update startup settings. An edited command runs inside the server's container, so only enable this for users you trust with that.

**Egg changer.** Found in a server's **Settings**. Users need both the reinstall and startup update permissions. The startup command and Docker image reset to the new egg's defaults, and reinstalling can overwrite or delete files.

**Installer targets.** Under **Which servers get each installer**, tick whole nests or single eggs for the plugin, modpack, version and Bedrock addon installers. Until saved, the Java installers use the Minecraft nest and the Bedrock installer appears nowhere.

## Bedrock addons
On a Bedrock server, open **Addons** and upload a `.mcaddon`, `.mcpack` or `.zip` file. Every pack inside is turned on for the current world.

## Configs
Open **Configs** to edit `server.properties` and other config files as settings or as text. Type a path to open a file that is not listed.

## Bandwidth
Open **Bandwidth** to see a server's network traffic. It is sampled every five minutes by the scheduler and kept for 31 days.

## Announcements
Open **Admin > Announcements**. Each banner has a title, message, style, optional link, start and end time, and can be limited to administrators or to users with servers on chosen nodes. Choose whether it can be dismissed for good, for a number of hours, until the tab closes, or not at all.

## Admin Roles
Open **Admin > Admin Roles**. An administrator with no role is a super admin with full access. Settings, Application API, Add-ons, Panel Appearance, SSO Rules and Admin Roles are always super admin only. To add a limited administrator, mark the user as an administrator, then assign a role. Node tokens, mounts and eggs give control over your machines, so grant them only to people you trust.

## Server Importer
Switch it on under **Admin > Add-ons > Installers**. Stop the server, then open **Importer**. SFTP copies up to 5,000 files of 32 MB each through the panel; use an archive link for bigger servers. Passwords are not stored.

## Subdomains
Under **Admin > Add-ons > Subdomains**, enter a Cloudflare API token (Zone Read and DNS Edit), your domains and the limit per server. Each name gets an address record and a Minecraft SRV record. Uninstalling does not remove DNS records, so delete them first.

## Player Manager
For Java Edition servers. Actions are console commands, so the server must be running. Inventories show the last saved data. Item textures load from blockrender.dev and player heads from mc-heads.net, so player names are sent to that service.

## Environment variables
On a server, open **Environment**. Variables reach the server's processes after a restart. Administrators and subusers cannot list or show them, and they are not passed to a new owner.

This protects the panel page, not the server itself. An administrator can still read values through the console, files or startup command, by signing in as the owner, or with access to the database and `APP_KEY` or the node.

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

A split can use the main server's type (egg), or any egg in its nest while the egg changer is on.

Only the server owner or an administrator can manage splits. Splits stay on the main server's node, are suspended and unsuspended with it, and cannot be split again.

Deleting a split permanently deletes its files, databases and backups, and returns its resources and ports. **Deleting the main server also deletes all of its splits.**

## Split and subdomain slots

Set them per server on **Admin > Servers > (server) > Build Configuration**. Empty uses the default.

The application API accepts `feature_limits.splits` and `feature_limits.subdomains` when creating a server or changing its build. A build change on a server with splits takes what the splits hold out of the new values.

Paymenter: run `php paymenter/patch.php /var/www/paymenter`, then set Splits and Subdomains on each product.

## Other panel changes
The limit on remote file downloads is raised to 100 per 10 minutes per server, for the installers.

## Uninstall
> [!WARNING]
> **Remove Smokepane only with `uninstall.sh`.** Deleting this folder, or deleting theme files by hand, does not undo the install. The copied files stay in your panel, so do the lines added to its route files and the scheduled task. Deleting only some of them can break the panel.
>
> Keep the `.smokepane-backup` folder inside your panel. The uninstaller needs it to restore the original files, and it changes nothing without it.

```sh
sh uninstall.sh /var/www/pterodactyl
cd /var/www/pterodactyl
yarn build:production
```
Add `--purge` after the panel path to also drop the splitter, SSO link, subdomain, environment variable, announcement dismissal and bandwidth tables. The subdomain limit and recycle bin tables are kept. Files still in a server's `.smokepane-bin` folder stay on the node and are no longer hidden or cleaned up, so restore or delete them first. Split servers are not deleted by uninstalling.

The sign-in settings (`storage/app/smokepane-sso.json`, with encrypted secrets) and the list of installed catalog eggs (`storage/app/smokepane-eggs-installed.json`) are left behind. Delete them by hand if you don't want them.

## Credits
- Claude (Anthropic): AI-written code and documentation.
- Built on [Pterodactyl Panel](https://github.com/pterodactyl/panel).

## License
MIT. See [LICENSE](LICENSE). Changes are listed in [CHANGELOG.md](CHANGELOG.md).
