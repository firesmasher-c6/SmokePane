# Smokepane 1.7.0

A dark theme for Pterodactyl Panel **1.15.2** and **1.15.3**, with built-in addons for Minecraft.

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

| | |
|---|---|
| ![Dashboard with split servers](images/dashboard-splits.png) | ![Server Splitter](images/server-splitter.png) |
| ![Reverse Proxy with a temporary link](images/reverse-proxy.png) | ![Startup settings with the Docker image picker](images/startup-docker-image.png) |
| ![Admin overview](images/admin-overview.png) | ![Panel Appearance](images/admin-appearance.png) |

## Features

**Look and navigation**
- User registration (off by default), with an optional Paymenter sign-up page
- Redesigned client area, login and admin panel
- Database export and import as `.sql` files
- Optional phpMyAdmin sign-in for server databases
- Command palette (Ctrl K) to jump to pages, server consoles and files
- Collapsible sidebar (Ctrl B)
- Custom panel logo
- Privacy Settings: blur IP addresses, emails, keys and names (and optionally console output) until hovered, tapped or focused, set from the dashboard sidebar and saved per browser
- Panel Appearance: presets, colors, corner rounding, glass, font, background image and custom CSS
- Menus & Footer: arrange every sidebar, add your own links and edit the footer
- Redesigned dashboard and account pages
- Dashboard with every server you can access, pinned servers, a shared-server icon, an ownership filter and split drop-downs
- Redesigned two-factor page and login card with provider logos
- Themed modals and confirmations, including sign out

**Server tools**
- File manager with drag and drop uploads, right-click menu, keyboard shortcuts and previews
- Recycle bin: recover deleted files for 3 days
- Server Wiper: reset a server on a schedule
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
- Email Templates: custom HTML and CSS for the panel’s emails, with five designs and Gmail and Outlook previews
- Admin Roles: limit what each administrator can see and change
- Split, subdomain and reverse proxy slots per server, also through the application API and Paymenter
- Version and new release notice on the admin overview
- Egg Catalog: install, update and remove eggs from the official Pterodactyl repositories
- Player Manager: online players, inventories, operator, whitelist, kick, ban and giving items
- Environment variables: encrypted, masked and shown only to the server owner
- Server Importer over SFTP or an archive link (off by default)
- Subdomains through Cloudflare, devs.surf or dynv6 (off by default)
- Cloudflare Turnstile on the login, two-factor, forgot password and password reset forms
- Sign in with Google, Discord, GitHub or a custom OpenID Connect provider
- SSO Rules: give Discord roles or call a webhook when a linked user matches conditions

## Requirements
- Pterodactyl Panel **1.15.2** or **1.15.3**. The installer refuses other versions. 1.15.3 is a security release, so use it if you can.
- What you need to build the panel's frontend (Node.js and Yarn).
- The panel's usual cron entry for the scheduler, for SSO Rules, bandwidth, recycle bin cleanup and Server Wiper.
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

## Database import and export
On a server, open **Databases** and use **Export** to download a database as a `.sql` file, or **Import** to run one against it. Exporting needs the database read and view password permissions; importing needs update and view password. Both use the database's own MySQL user.

Imports can be up to 100 MB, run one statement at a time and are not undone if one fails, so export first. `USE` and `CREATE` or `DROP DATABASE` lines are skipped. For large files, raise PHP `upload_max_filesize` and `post_max_size`, the web server body limit and timeouts.

## phpMyAdmin
Off by default. Super admins turn it on in **Admin > Add-ons > phpMyAdmin**, enter its address and press **Save changes**. This adds a sign-in button to each server database. Users need the database read and view password permissions.

phpMyAdmin is installed separately: press **Setup guide** in that card, or follow [phpmyadmin/README.md](phpmyadmin/README.md).

## Dashboard
The dashboard lists every server you own or that is shared with you. Pinned servers come first, then your own, then shared ones, which carry a shared icon. The filter button next to the search box shows **All servers**, **My servers** or **Shared with me**, and the choice is saved per browser. Each card shows the node name and CPU, RAM and disk usage against the server's limits.

On servers shared with you, the start, restart, stop and console buttons appear only if you have that permission.

A main server with splits has a button that opens them underneath it. They start collapsed, and clicking a split card opens that server. Searching or filtering opens the splits that match. A split shared with you without its main server is listed on its own.

Pins are saved per browser. Administrators no longer see other users' servers here; use the admin panel or search in the command palette (Ctrl K).

## Console
Below CPU and Memory, the **Uptime** card shows how long the server has run and graphs CPU and memory use, from the readings received while the page is open.

Network figures come from Wings. A replacement node that does not measure traffic, and reports zero, shows 0 Bytes.

**Sharing logs.** **Share** uploads the lines in the console view (up to the last 1,500) to [mclo.gs](https://mclo.gs) after a confirmation, then shows the link. Anyone with the link can read it.

## Confirmations
Typing a phrase is only asked for account API keys, backups and removing eggs from the Egg Catalog. Click the phrase to copy it. Other actions need one click to confirm.

## Sign-in page
The two-factor page takes the 6-digit code or a 10-character recovery code in separate boxes, supports paste and autofill, and submits when the last character is entered.

## Updates
**Admin > Overview** shows the installed Smokepane version and tells you when [a newer release](https://github.com/firesmasher-c6/SmokePane/releases) is on GitHub. The panel server asks `api.github.com` and remembers the answer for 6 hours. Release tags are the theme version, such as `1.7.0`. Nothing is updated automatically.

## Menus and footer

Open **Admin > Menus & Footer**. Pick a sidebar and edit the preview: click a name to rename it, drag items to move them, and right-click (or press ⋯) to change the icon, hide an item, or add links and groups. The footer is edited the same way. **+ Button** adds a footer button or text link with its own text, address, icon and color; presets cover Discord, store, status, support and more. Server pages still follow each user's permissions and your per-egg settings. Hiding an item only removes it from the menu; it does not block the page. The footer text accepts `{year}` and `{name}`.

## Panel Appearance
Open **Admin > Panel Appearance**. Pick a preset or set the background, menu, sidebar, panel tint, text, accent and button colors, corner rounding, tint strength, blur, glow and font. You can also add a background image (`https://` URL) and custom CSS. **Save appearance** applies it to the client area and login page; users see it on their next page load. **Reset to default** restores the original look. The sections fold, and **CSS guide and examples** under the custom CSS box lists the variables and selectors, with snippets you can add in one click. Custom CSS applies to the user panel only; if a rule has no effect, put `#app` in front of its selector. The admin panel follows the background, menu, text and corner settings. Images hosted elsewhere are loaded directly by each visitor's browser.

The settings are saved in `public/smokepane/appearance.json` and `appearance.css`, which anyone can read. Changes need no frontend rebuild.

## Recycle bin
On by default (**Admin > Add-ons > Features**). Files deleted in the file manager move to `.smokepane-bin`, which is hidden from the file manager and SFTP, and are removed after 3 days. They still use disk space.

Open **Files > Trash bin** to search, restore or permanently delete items. Restoring puts an item back where it was, and fails if something with that name is already there. Restoring needs the file create permission, and permanent deletion needs file delete. Folders are restored or deleted whole; their contents cannot be browsed.

Until Wings enforces the hidden folder (restart it once after installing), delete removes files permanently, and the trash bin shows a warning. Deleting over SFTP is always permanent.

## Server Wiper
Turn it on or off in **Admin > Add-ons**. On a server, open **Server Wiper** and create a schedule. A run stops the server (forcing it after two minutes if it has not stopped), then does what you chose: back up the server, reset the server settings to default, delete all files except the ones you list, run the egg install script, install a server version, and start the server. Deleted files do not go to the recycle bin, so keep **Back up first** on: nothing is deleted unless the backup succeeds, and it needs a free backup slot. Saving a schedule that removes data asks for the server name. A server can have up to 5 schedules, users need the matching permission for each action, and the panel's scheduler cron must be running. A scheduled run is skipped if whoever last saved it no longer has those permissions. They are checked again before anything is deleted and before the version install and start. The recycle bin folder is never wiped. The keep list takes names in the server's main folder, such as `plugins`, not nested paths. Version file links must point to a public address.

A run cut off by a crashed worker is marked failed after an hour and is not repeated until its next scheduled time. While a wipe runs, the server cannot be started or changed from the client area or SFTP. Open consoles and SFTP sessions are disconnected when a wipe starts and ends, and the server's schedules are skipped while it runs. An upload link issued just before the wipe still works until it expires.

Each step takes about a minute. The version file address is saved when you pick it, so edit the schedule to move to a newer build.

## Add-ons
Open **Admin > Add-ons** to set the logo, turn features on or off, hide built-in server types, choose which servers get each feature and set up sign-in. Each has its own tab.

**Version changer.** Built-in types: Paper, Folia, Velocity, Purpur, Vanilla, Snapshot, Fabric, Leaf, DivineMC, Canvas, Leaves, Pufferfish, ASPaper, Mohist, Arclight, Sponge, BungeeCord and Waterfall. Add your own under **Your versions**, one `version URL` per line. The server must be stopped. The old server jar is kept as `<name>.bak`, so replacing one needs file update permission, plus delete permission when a `.bak` already exists.

Do not put private download links or tokens there: these settings are saved in `public/smokepane/addons.json`, which anyone can read.

**Modpacks.** Stop the server before installing one. Downloads are checked against their SHA-512. Files fetched by the node are read back through your browser to check them, which needs file download permission, and are deleted if that fails. Browsers cannot run these checks on a panel served over plain HTTP.

**Startup command.** Switch editing on under **Features**, then optionally limit it to certain nests or eggs under **Server access > Startup editing**. With nothing ticked, every egg is allowed. Users need permission to update startup settings. An edited command runs inside the server's container, so only enable this for users you trust with that.

**Egg changer.** Found in a server's **Settings**. The list shows each egg’s logo. Users need both the reinstall and startup update permissions. The startup command and Docker image reset to the new egg's defaults. Variable values carry over by name; a variable the new egg locks takes that egg's default, so set any other value again under **Admin > Servers > Startup**. Reinstalling can overwrite or delete files.

**Installer targets.** Under **Server access**, pick the plugin, mod, modpack, version or Bedrock addon installer, then tick whole nests or single eggs. The search box finds a nest or egg by name. Until saved, the Java installers use the Minecraft nest and the Bedrock installer appears nowhere.

## Bedrock addons
On a Bedrock server, open **Addons** and upload a `.mcaddon`, `.mcpack` or `.zip` file, paste a direct link, or install from CurseForge. Every pack inside is turned on for the current world. Assign the Bedrock Addon Installer to your vanilla Bedrock egg under **Admin > Add-ons > Server access**.

## CurseForge and Spigot
| Installer | Providers |
|---|---|
| Plugins | Modrinth, Hangar, CurseForge, Spigot (via SpiGet) |
| Mods | Modrinth, CurseForge |
| Modpacks | Modrinth, CurseForge |
| Bedrock addons | CurseForge |

- **Mods** go into `/mods`. Pick a file matching the server's loader. Required dependencies are not installed automatically.
- **Server-side only:** Modrinth lists mods and modpacks marked as required or optional on the server. CurseForge hides mods whose files are tagged client-only (untagged ones still show) and modpacks without a server pack.
- CurseForge is hidden from every installer until a key is saved.
- **CurseForge:** enter an API key under **Admin > Add-ons**. It is stored in `storage/app`, never in the public settings. The sort order and the game and category IDs for each installer can be changed there.
- **CurseForge modpacks** install from the author's server pack, so files without one cannot be installed. Some packs unpack into a subfolder; move its contents up if so. Uninstall removes only the new top-level files and folders.
- Some CurseForge authors block downloads by other apps.
- **Spigot** offers only the latest version of free `.jar` resources hosted on SpigotMC. Switch it off under **Features**.

## Configs
Open **Configs** to edit `server.properties` and other config files as settings or as text. Type a path to open a file that is not listed.

## Bandwidth
Open **Bandwidth** to see a server's network traffic. It is sampled every five minutes by the scheduler and kept for 31 days.

## Low resources warning

Off by default. In **Admin > Add-ons > Low resources**, turn it on and set the memory, disk and CPU percentages, title and message. Memory and CPU must stay high for three readings in a row. It is a slim bar above the page, which stays usable. **Dismiss** hides it for that server until the browser tab is closed.

## Minecraft page

Found in the server sidebar. Any uploaded image is cropped to a square and saved as `server-icon.png` at 64×64. The MOTD can be built in the **MOTD Editor** or written as MiniMessage. It is saved to `velocity.toml` as MiniMessage, or to `server.properties` as colour codes. Hex colours there need Spigot, Paper or a fork. Restart the server to apply changes. Saving needs the file create permission.

## Email templates

**Set up mail first.** The panel needs a working SMTP server. On a normal install, set these in the panel's `.env` (example for Brevo, with its SMTP key rather than an API key), then run `php artisan config:clear` and `php artisan queue:restart`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-login
MAIL_PASSWORD=your-smtp-key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@yourdomain.com
```


The designs are **Clean**, **Midnight**, **Accent**, **Paper** and **Forest**.

Off until you turn it on in **Admin > Email Templates**. Select a template thumbnail to preview it without changing your draft; **Use** copies it into the editor, and **Undo template change** restores what you had. Viewing needs the role’s view permission; changing and test sending need its update permission. It replaces the HTML of the panel's notification emails; the plain-text part and subjects stay as they are. The Gmail and Outlook previews are approximations, so send yourself a test too. `{action_url}` may only be a link's whole `href`, or plain text on its own line. **Send saved version to me** uses the saved template even while it is turned off. Banner images are served from your panel at `/themes/pterodactyl/smokepane-mail/`, so the panel must be reachable from the internet (preferably over HTTPS) for email apps to load them. Select **Use** and save to apply a new design to an already saved template. Emails carry password reset links, so give the **Email Templates** role permission only to people you trust fully. Run `install.sh` again after a panel update.

## Announcements

A banner can use a preset style or a custom colour, and its link button text can be changed. Tick nodes to limit who sees it. **Where** shows it on every page to users with a server on those nodes, or only on the pages of servers on them. No ticked nodes means all nodes.
Open **Admin > Announcements**. Each banner has a title, message, style, optional link, start and end time, and can be limited to administrators or to users with servers on chosen nodes. Choose whether it can be dismissed for good, for a number of hours, until the tab closes, or not at all.

Messages support Markdown (up to 5000 characters): headings, bold, italic, strikethrough, links, lists, quotes, code, tables and dividers. Raw HTML is shown as text.

- **Images and videos:** `![description](https://…)` or a direct link ending in an image or video extension (`png`, `jpg`, `gif`, `webp`, `avif`, `svg`, `mp4`, `webm`, `ogv`, `mov`, `m4v`). Media links must use `https`. Playback depends on the browser. Page links such as YouTube are not embedded.
- **Icons:** write `:name:` with one of `layout-grid`, `list`, `search`, `menu`, `x`, `panel-close`, `panel-open`, `chevron-left`, `user`, `shield`, `log-out`, `terminal`, `folder`, `database`, `calendar`, `users`, `archive`, `network`, `rocket`, `settings`, `history`, `key`, `play`, `square`, `restart`, `server`, `plus`, `copy`, `download`, `check`, `alert`, `puzzle`, `package`, `layers`, `eye`, `eye-off`, `pencil`, `trash`, `lock`, `save`, `code`, `file-text`, `crown`, `ban`, `gift`, `heart`, `star`, `pickaxe`, `chevron-down`, `gauge`, `link2`, `box`, `filter`.

## Admin Roles
Open **Admin > Admin Roles**. An administrator with no role is a super admin with full access. Settings, Application API, Add-ons, Panel Appearance, SSO Rules and Admin Roles are always super admin only. To add a limited administrator, mark the user as an administrator, then assign a role. A role without server access cannot change another user's email or password. Node tokens, mounts and eggs give control over your machines, so grant them only to people you trust.

## Server Importer
Switch it on under **Admin > Add-ons > Features**. Stop the server, then open **Importer**. SFTP copies up to 5,000 files of 32 MB each through the panel, on ports 22, 222, 2022, 2222 or 8022; use an archive link for bigger servers. Passwords are not stored.

## Sidebar icons
Network shows a globe, Subdomains a link and Reverse Proxy a site map. If they still show globes after an update, run `install.sh` again, then `yarn build:production` in the panel folder and hard-refresh the browser. An icon picked in **Admin > Menus & Footer** overrides the default; choose **Use default icon** to reset it.

## Subdomains
Under **Admin > Add-ons > Subdomains**, enter a token, your domains and the limit per server:

- **Cloudflare:** API token with Zone Read and DNS Edit.
- **devs.surf:** API token, for domains ending in `.devs.surf`. It has no SRV records.
- **dynv6:** HTTP token from dynv6.com, for `.dynv6.net` and other dynv6 zones, including your own domains hosted there.

Users choose which of the server’s allocations a name points to. **Allow custom targets** also lets them enter a public IPv4 address or hostname; administrators can always do this. Except on devs.surf, each name gets an address record and a Minecraft SRV record. The console and dashboard show the subdomain as the server’s address (names with a custom target are not used). Records follow a changed port, IP address or node, and failed removals are retried, both hourly. Uninstalling does not remove DNS records, so delete them first.

### Setting up dynv6
1. Create a free account at [dynv6.com](https://dynv6.com) and a zone, such as `yourname.dynv6.net`.
2. Under **Keys**, create an **HTTP token**.
3. In **Admin > Add-ons > Subdomains**, paste the token, add the zone to the domains and save.
4. For reverse proxies, also add the zone under **Reverse Proxy**. An empty dynv6 token there uses the Subdomains one.

Leave the zone’s IPv4 address and IPv6 prefix empty, and don’t add records by hand. The panel creates them.

### A subdomain does not connect
1. Join with the server’s `IP:port`. If that fails too, check that the server is running and listening on that port.
2. Run `nslookup -type=SRV _minecraft._tcp.NAME.ZONE 8.8.8.8`. The hostname and port shown must match your subdomain and allocation, with the zone appearing only once.
3. If the record is right, flush your DNS cache (`ipconfig /flushdns` on Windows), restart Minecraft and allow a few minutes.

If the record is wrong, delete the subdomain and create it again.

## Reverse Proxy
Off by default. Gives servers a domain for web traffic (HTTP and WebSocket) through nginx, with no SSL, Let’s Encrypt or a custom certificate. It does not proxy the Minecraft port. Turn on **Temporary links** for servers without a domain. Each server can have its own limit (see the slots section below).

The agent has two modes, root (`sh install.sh --agent`) and no-root (`sh install.sh --agent --no-root`). **Full setup, troubleshooting: [docs/PROXY_AGENT.md](docs/PROXY_AGENT.md).**

The panel’s scheduler removes a proxy within about a minute once its server no longer holds the port. Changing the allocation’s IP alias removes it as well. When you update Smokepane, run `sh install.sh --agent` on each node again.

- **Own domains:** the user points the domain at the node, then adds the TXT record the page shows, which proves ownership.
- **Cloudflare or dynv6 zones:** users can take a free single name under them. The panel creates the A record using the node's public IPv4. The token needs DNS edit permission, and the Subdomains token is used if none is entered. dynv6 zones use a dynv6 HTTP token the same way (the orange cloud does not apply to them). With the orange cloud on, use Let’s Encrypt or a custom certificate and set the zone to Full (strict).
- Let’s Encrypt can fail while new DNS records spread. Try again after a few minutes.
- Proxies are removed with their server. After a transfer, a port change or a suspension they are not updated, so delete and recreate them.
- **Temporary links:** off by default. When on, every new proxy is a `cloudflared` Quick Tunnel and users are not asked for a domain. The server’s page shows how long each link has been up and has a **New link** button. Automatic renewal is off by default; set **Renew temporary links every** to turn it on. The address changes after restarts. For testing only. They are removed on suspension.
- Users need the allocation read, create and delete permissions.

## Avatars
The sidebar, admin area, account page and activity logs show the same profile picture for each user. Profile pictures are generated by Gravatar from the account ID. To show users' own Gravatars, which sends a hash of their email, set `"gravatar": true` in `public/smokepane/addons.json`.

## Player Manager
For Java Edition servers. Actions are console commands, so the server must be running. Inventories show the last saved data. Item textures load from blockrender.dev and player heads from mc-heads.net, so player names are sent to that service.

## Environment variables
On a server, open **Environment**. Variables reach the server's processes after a restart. Names that make a runtime load extra code, such as `NODE_OPTIONS`, `JAVA_TOOL_OPTIONS` and `BASH_ENV`, are not allowed. Administrators and subusers cannot list or show them, and they are not passed to a new owner.

This protects the panel page, not the server itself. An administrator can still read values through the console, files or startup command, by signing in as the owner, or with access to the database and `APP_KEY` or the node.

## Egg Catalog
Open **Admin > Egg Catalog**. An egg that servers or other eggs still use cannot be removed. Use **Refresh** to download the latest catalog. Replacing an installed egg needs the egg update permission. To pin a repository, add its commit to `public/smokepane/addons.json`: `"eggrefs": {"pterodactyl/game-eggs": "<40-character commit hash>"}`.

## Sign-in
1. In **Admin > Add-ons > Sign-in**, copy the provider's redirect URL and register it with the provider. It is built from your panel's `APP_URL`.
2. Enter the client ID and secret, switch the provider on and save.

Sign-in never creates accounts. It works only for an existing user who has linked the provider on their **Account** page (password required). Accounts are not matched by email, because the panel does not verify email changes. Someone who has no password yet can set one with **Forgot password**, then link. Accounts with two-factor authentication must use their password.

## User registration
Off by default. Turn on **User registration** in **Admin > Add-ons**, under security. The login page then shows **Create an account**. The panel makes the username from the email address and emails a link to set the password, so set up mail first. At most 5 sign-ups an hour per IP address and 30 in total are accepted. reCAPTCHA and Turnstile apply when they are on.

**With Paymenter:** Paymenter gives a new order to the panel account with the same email. To have users sign up in Paymenter instead, enter its registration page under **Paymenter sign-up page**. The panel's own sign-up form is then closed.

## Cloudflare Turnstile
Create a widget for your panel's domain in the Cloudflare dashboard, then enter both keys under **Admin > Add-ons > Security** and switch it on. It covers the password login, two-factor, forgot password and password reset forms, not outside sign-in providers. The panel must be able to reach challenges.cloudflare.com.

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

## Split, subdomain and reverse proxy slots

Set them per server on **Admin > Servers > (server) > Build Configuration**. Empty uses the default, and 0 allows none. Lowering a proxy limit keeps existing proxies but blocks new ones.

The application API accepts `feature_limits.splits`, `feature_limits.subdomains` and `feature_limits.proxies` when creating a server or changing its build. A build change on a server with splits takes what the splits hold out of the new values, once. A plan too small for the splits is refused.

Billing with Paymenter: see [docs/PAYMENTER.md](docs/PAYMENTER.md).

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
Add `--purge` after the panel path to also drop the theme's database tables and added columns. If a table cannot be dropped, the uninstall stops before removing any files; fix the error and run it again. Files still in a server's `.smokepane-bin` folder stay on the node and are no longer hidden or cleaned up, so restore or delete them first. Split servers are not deleted by uninstalling.

The sign-in settings and the list of installed catalog eggs are removed with the other theme settings.

## Credits
- Claude (Anthropic): AI-written code and documentation.
- Built on [Pterodactyl Panel](https://github.com/pterodactyl/panel).

## License
MIT. See [LICENSE](LICENSE). Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## Added in 1.7.0

- **Reverse Proxy**: zones can be on dynv6.
- **Subdomains**: dynv6 support, a choice of what each name points to, click to copy, and the subdomain shown as the server’s address.

## Added in 1.6.0

- **User registration**: off by default. See **User registration** above.
- **Splits**: collapsed until you click the split button; the whole card opens the server.
- **Installers and version changer**: dropdown lists are no longer cut off by their windows.
- **Dropdowns**: every dropdown in the client and admin areas uses the theme’s own list.
- **Dashboard**: filter by all, own or shared servers; shared servers are marked with an icon.
- **Dashboard**: split servers sit under their main server with their own CPU, RAM and disk meters.
- **Recycle Bin**: set retention (1 to 90 days) and delete-at-once patterns in **Admin > Add-ons**.
- **Server Importer**: saved connection profiles (passwords encrypted) and an admin list of allowed SFTP ports.
- **URL downloads**: the panel checks the link's address, but the node looks the name up again. If you do not trust your users, block the node's access to private networks with a firewall.
- **.env files**: values are masked in the file manager. The owner can unmask them for 5 minutes. `/.env` is loaded into the server’s environment; the panel, egg and Environment page take priority. Saving, renaming, pulling from a URL or importing a file to `/.env` needs the startup update permission. Direct uploads go straight to the node and are not checked. Only the owner can archive a folder that holds a `.env` file (very large selections are refused too, because they cannot all be checked). SFTP, backups and the server’s own processes can still read or change the file, so give file access only to people you trust with it.

- **Menus & Footer**: the preview shows your real icons and servers, and marks pages that are off in Add-ons.
- **Server sidebar**: shows the server’s egg artwork.
- **Admin > Add-ons**: section tabs wrap onto a second row instead of scrolling sideways.
- **Files**, **Schedules** and **Server Wiper** show a page title like the other pages.
- **Bandwidth**: the title is no longer repeated inside the card.
- **Users**: the page title stays while loading, and **New User** is centred when there are no subusers.
- **Plugins**, **Mods** and **Modpacks**: the search field matches the other search boxes.
- **Admin > Servers**: long owner and node names are shortened instead of cut off.
- **Admin**: Pterodactyl’s popups now look like Smokepane’s confirmation popups.
- **Announcements**: custom banner colour.
- **Announcements**: show a banner only on the pages of servers on chosen nodes.
- **Announcements**: custom link button text.
- **Announcements**: nodes are picked with checkboxes.
- **File Manager**: **Upload from URL** downloads a link into the open folder.
- **Server sidebar**: pages show their full names, such as **File Manager** and **Plugin Installer**.
- **Low resources** warning: an optional warning bar on servers that are nearly out of memory, disk or CPU, set up in **Admin > Add-ons**.
- **Minecraft** page: upload a server icon (resized to 64×64) and build the MOTD with a visual editor or MiniMessage.
- **Admin > Email Templates**: edit the HTML and CSS of the panel’s emails, preview five ready-made templates with banner images and start from any of them, preview your draft as Gmail or Outlook at desktop or phone width, and send yourself a test. Admin roles have their own permission for it.
