# Changelog

## 1.7.0

Run `install.sh` again, then `yarn build:production`. Update the agent on each node too.

**Sign-in change:** outside sign-in no longer matches accounts by email. Users who relied on that must sign in with their password (or use **Forgot password**) and link the provider under **Account**.

### Added
- Subdomains on dynv6
- Reverse proxy zones on dynv6
- dynv6 setup and connection troubleshooting steps in the README
- Choose which allocation a subdomain points to, or a custom address (off by default for users)
- Click to copy on the Subdomains page
- The console and dashboard show a server’s subdomain as its address

### Fixed
- Non-Minecraft subdomains are shown with their port
- Application API build changes took the splits’ resources out of the main server twice
- Subusers could read `.env` files by archiving the folder around them
- Someone could receive another person’s outside sign-in by changing their account email to it
- Server deletion called proxy agents and Cloudflare inside a database transaction
- A main server’s splits could be deleted while the daemon was unreachable
- Failed proxy creation could leave a site or temporary link running
- Proxies on a deleted node could never be removed
- Deleting a zone proxy with no Cloudflare token saved gave a server error
- An interrupted wipe could start again straight away
- Subdomain records did not follow IP address or node changes
- A half-written `tunnels.json` stopped the agent from starting
- The agent installers downloaded an unpinned, unchecked `cloudflared`

## 1.6.0

The Subdomains tab in **Admin > Add-ons** now uses the link icon instead of the globe.

Reverse Proxy and Subdomains have their own icons (a site map and a link) in the sidebar and on their pages; the globe now means Network only.

Temporary links show their uptime and can be replaced with **New link**. Automatic renewal is optional and off by default. Update the agent too.

Reverse proxy limits can be set per server in Build Configuration, the application API and Paymenter (run `paymenter/patch.php` again). The agent can be installed without root with `--no-root`.

Set up the reverse proxy agent with `sh install.sh --agent` on each node. Temporary Cloudflare links can be enabled in **Admin > Add-ons**.

When updating, run `install.sh` again (it adds migrations and routes), then `yarn build:production`. If you use reverse proxies, also update the agent on each node and restart it.

### Added
- **Admin > Email Templates**: edit the HTML and CSS of the panel’s emails, preview five ready-made templates with banner images and start from any of them, preview your draft as Gmail or Outlook at desktop or phone width, and send yourself a test. Admin roles have their own permission for it
- Five email designs (Clean, Midnight, Accent, Paper, Forest), each with its own banner image
- **Minecraft** page: upload a server icon (resized to 64×64) and build the MOTD with a visual editor or MiniMessage
- **Low resources** warning: an optional warning bar on servers that are nearly out of memory, disk or CPU, set up in **Admin > Add-ons**
- **File Manager**: **Upload from URL** downloads a link into the open folder
- **Announcements**: custom banner colour
- **Announcements**: show a banner only on the pages of servers on chosen nodes
- **Announcements**: custom link button text
- **Announcements**: nodes are picked with checkboxes
- Support for Pterodactyl Panel 1.15.3
- User registration, off by default, with an emailed password setup link
- Optional Paymenter sign-up page for the **Create an account** link
- Share console logs through mclo.gs
- Click the confirmation phrase to copy it
- Reverse proxies through nginx with Let’s Encrypt, custom certificates and optional Cloudflare DNS (off by default)
- Mod and modpack searches leave out client-only projects, and the provider is always shown
- Mod Installer with Modrinth and CurseForge
- CurseForge in the Plugin, Modpack and Bedrock Addon installers, with an API key and category settings
- Spigot plugins through SpiGet
- Markdown in announcements, with icons, images and videos from direct links
- Dashboard filter for all, own or shared servers
- Custom dropdowns everywhere
- Saved import profiles and configurable SFTP ports
- Recycle bin retention and delete-at-once patterns
- `.env` masking, owner-only unmasking and automatic loading
- Egg artwork in the server sidebar

### Changed
- **Server sidebar**: pages show their full names, such as **File Manager** and **Plugin Installer**
- Only high-risk confirmations ask you to type a phrase
- Shared servers on the dashboard are marked with an icon instead of text
- **Menus & Footer**: new layout; the preview shows your real icons and servers, and marks pages that are off
- Less glass: cards and resource graphs are near solid
- Split servers are nested under their main server, with animation
- Splits start collapsed and open from the split button
- The whole split card opens its server, and no longer slides on hover
- **Console**: the power buttons are centred in their card
- **Egg changer**: the egg list is a dropdown that shows each egg’s logo
- **Look**: client and admin cards share one surface, tinted to stay readable
- **Admin > Add-ons**: redesigned with tabs, icons and one searchable picker for which nests and eggs get each feature
- **Databases**: Export, Import and phpMyAdmin are now icon buttons inside each database's card
- **Admin > Add-ons**: phpMyAdmin is saved with **Save changes**; its separate save button is gone
- **phpMyAdmin**: the setup guide is in the settings card, hidden behind **Setup guide**

### Fixed
- **Admin > Add-ons**: **Bedrock Addon Installer** and **Spigot plugins** are switches under **Features** again, not empty tabs, and saving no longer turns them off
- Renaming, pulling or importing a file to `/.env` now needs the startup update permission
- The SFTP importer caps each file while reading it, whatever size the remote server reports
- Email templates can no longer place plain `{action_url}` inside another site’s link
- The email test uses the saved template even while it is turned off, and emails keep their sign-off
- Sign-ups are also limited per IP address
- **Admin**: Pterodactyl’s popups now look like Smokepane’s confirmation popups
- **Admin > Add-ons**: section tabs wrap onto a second row instead of scrolling sideways
- **Files**, **Schedules** and **Server Wiper** show a page title like the other pages
- **Bandwidth**: the title is no longer repeated inside the card
- **Users**: the page title stays while loading, and **New User** is centred when there are no subusers
- **Plugins**, **Mods** and **Modpacks**: the search field matches the other search boxes
- **Admin > Servers**: long owner and node names are shortened instead of cut off
- `.env` masking could be bypassed with paths such as `/.env/.`
- Saving `/.env` in the file manager now needs the startup update permission, and more runtime variables are blocked
- Reverse proxies are removed when their server loses the port or moves node
- `install.sh` skipped the import profiles table; `uninstall.sh --purge` left the two newest tables
- Dashboard search and filters open the splits that match
- Sign-up: hourly limit, and no way to test usernames
- The proxy agent refuses domains covered by wildcard or regex `server_name` entries (update the agent on each node)
- Plain `http` agent addresses are limited to loopback
- Profile pictures no longer reveal a hash of another user's email
- Different profile pictures for the same user in the sidebar, admin area, account page and activity logs
- Splits missing from the dashboard
- Misaligned fields on the Admin > Add-ons tabs
- Player Manager panels with unequal heights
- Appearance page save bar, section contrast and colour swatches
- A syntax error written into `routes/api-client.php` that stopped `composer`, migrations and the panel
- `install.sh` removes old Smokepane route blocks first, so a broken one cannot stop an update
- Dropdown lists cut off inside the installer and version changer windows
- The console's share link showing as a boxed alert

## 1.5.0

When updating, run `install.sh` again, then `yarn build:production`.

### Added
- **phpMyAdmin**: optional one-click sign-in from each database, off by default and set up in Admin > Add-ons (see `phpmyadmin/README.md`)
- **Databases**: export a database as a `.sql` file and import one (up to 100 MB). Large imports also need PHP `upload_max_filesize` and `post_max_size`, the web server body limit and timeouts raised
- Fixed database exports that could fail to import when a view used a function or another view
- Fixed phpMyAdmin sign-in being refused when the panel address has capitals or an explicit default port
- Mark the phpMyAdmin sign-on cookie secure behind HTTPS proxies
- Check the 100 MB import limit before uploading
- Removed an unused phpMyAdmin admin route

## 1.4.0

When updating, run `install.sh` again (it adds a database migration), then `yarn build:production`.

After updating:
- Save any wipe schedule that has no saved creator, or it is skipped
- Set custom values for locked variables again after changing a server's egg

### Security
- SSO no longer signs in administrators, or custom OpenID Connect users, by email alone
- Admin roles without server access can no longer change other users' email or password
- Replacing an installed catalog egg needs the egg update permission
- Wipe version links are checked like other remote downloads
- Environment variables that load extra code into a runtime are blocked
- Turnstile also covers two-factor and password reset
- Secret settings files are created private; Gravatar by email is now opt-in
- SFTP import is limited to common SFTP ports

### Added
- **Admin > Menus & Footer**: reorder, rename, regroup, hide and add links in the dashboard, server and admin sidebars, with custom icons for the dashboard and server ones
- Footer text, links and colored buttons (with icons and presets such as Discord) are configurable
- **Server Wiper**: schedule a server to delete its files (with a keep list), rerun the egg install script, install a server version and start again, once, daily, weekly or monthly. It can back up first and reset server settings to default for a new season
- CSS guide with snippets in Panel Appearance, and folding sections
- Checksum verification for modpack downloads
- Old server jar kept as `.bak`
- Egg catalog repositories can be pinned to a commit

### Changed
- Menus & Footer is a visual mockup of the sidebar and footer: click to rename, right-click for options, drag to move
- Schedules are shown as cards with their tasks, next run and quick actions
- Admin theme pages use the full page width

### Fixed
- Recent activity on the dashboard shows a spinner while loading, and an error if it cannot load
- Deleting a split could raise the main server's allocation limit (splits made before this update are unaffected by the fix)
- Parallel requests could exceed the subdomain limit
- Subdomain records now follow a changed port, and failed removals are retried
- Egg changes give locked variables the new egg's default
- Wipes stop servers gracefully, keep the recycle bin and respect current permissions and roles
- Recycle bin rejects unsafe folder paths; import rejects files of unknown size
- `uninstall.sh --purge` drops all theme tables and removes leftover settings
- Reinstalling after a panel update refreshes changed backups
- A failed Bedrock addon install keeps the previous pack
- Privacy blur works with touch and keyboard; search and the mobile menu are keyboard accessible
- Confirmations still appear if the dialog script fails to load
- Fonts no longer delay page rendering
- Wipes check permissions again before deleting and before installing a version or starting
- `uninstall.sh --purge` stops if a rollback fails, and can be run again
- The **Wider login box** CSS example now works
- A server is locked while it is being wiped: power, console, file and setting changes are refused, open sessions are disconnected, schedules are skipped and it is stopped before files are deleted
- Wipes with no saved creator no longer run until they are saved again
- More code-loading environment variables are blocked
- The wipe keep list accepts folders written as `plugins/` or `/plugins`

## 1.3.2

### Fixed
- Schedules and schedule pages no longer show two headings
- Save bars on the Add-ons and SSO Rules pages are now contained floating bars
- Admin forms and boxes stay readable over a background image
- **Privacy Settings** is now a regular sidebar item on the dashboard

## 1.3.1

### Changed
- Server cards are more compact, with the status beside the server name
- Privacy blur is lighter, and console lines are only blurred with the new **Console output** option (off by default)
- **Privacy Settings** is only in the sidebar on the dashboard
- A new split can use any egg in the main server's nest while the egg changer is on. This replaces the **Extra server types** setting
- The admin panel footer matches the client dashboard footer
- New screenshots showing the default and a customized look

### Fixed
- Dashboard cards and split rows only show the power and console buttons you have permission to use
- Failed start, stop and restart requests now show an error
- A server whose stats have not loaded shows as Unknown instead of Offline
- Stats refresh after an install or transfer finishes, without reloading the page
- Creating a split from an egg that inherits its startup command
- The server importer refuses shared (`100.64.0.0/10`) addresses
- Privacy blur no longer hides long blocks of text, and usernames only match as whole words
- Admin Roles: the **Save roles** button no longer sits on a solid black bar
- Recent activity no longer runs off shorter screens

### Upgrading
Run `install.sh` again, then run `yarn build:production`.

## 1.3.0

### Added
- Pin servers to the top of the dashboard (saved per browser)
- **Shared** tag on servers shared with you
- Drop-down on a main server's card listing its splits, with start, stop and console buttons
- CPU, RAM and disk bars on dashboard server cards
- Live CPU and memory graph in the console's Uptime card
- Smokepane version and new release notice on the admin overview, checked against GitHub
- Confirmation before signing out from the client area
- Client API route `GET /api/client/smokepane/split-map`

### Changed
- The dashboard shows all your own and shared servers on one page, with your own above shared ones
- Server cards are redesigned, and long node names wrap instead of stretching a tag
- Two-factor page: segmented code and recovery code boxes that submit when filled
- Login card restyled, with colored logos on the sign-in provider buttons
- Modals and popups in the client area and admin panel share one style, with aligned close buttons

### Fixed
- Schedule form: cron fields line up when a label wraps, and the switch rows run full width

### Removed
- The **Show others' servers** button on the dashboard
- Dashboard pagination
- The bar on the console's Uptime card

### Upgrading
Run `install.sh` again (it adds the new route), then run `yarn build:production`.

## 1.2.0

### Interface

- Redesigned Environment, Configs and Players pages
- Regrouped, foldable server sidebar
- Version changer sorted into categories
- More file and folder icons
- Previews for images, PDF, audio and video in the file manager

### Fixes

- Admin Add-ons page returning a 500 error
- Application API plan changes (such as Paymenter upgrades) now keep resources held by splits

### Added

- Announcements: scheduled, targeted and dismissible banners
- Admin Roles to limit what each administrator can see and change
- Bandwidth usage page per server
- Split and subdomain slots per server, through the admin panel, application API and Paymenter
- Bedrock addon installer
- Admin Panel Appearance page: presets, colors, corner rounding, glass, font, background image and custom CSS
- Trash bin in the file manager: search, restore and permanently delete
- Privacy Settings in the client and admin sidebars
- Account avatar and account link in the sidebar
- Themed confirmation popups; deletions ask you to type the name
- Restyled schedule pages
- Admin sidebar regrouped into foldable sections, and it keeps its scroll position between pages

### Changed

- Subdomains page uses the full width, and links root admins to setup when not configured
- Top loading bar follows the accent color
- Appearance settings reach more of the panel, including the admin panel's main colors and corners
- Add-on pages load only when opened

### Security and reliability

- Uploaded icons and logos get their extension from the file's content
- Remote downloads to private addresses are refused
- Deleted files are recorded before they are moved to the trash bin
- Settings files are replaced atomically
- Background color setting now applies

### Upgrading
Run `install.sh` again, run `yarn build:production`, and restart Wings if you have not since installing the recycle bin.

## 1.1.0

### Interface
- Redesigned dark client area, login and admin panel
- Command palette (Ctrl K) and collapsible sidebar (Ctrl B)
- Custom panel logo

### Server tools
- Plugin installer (Modrinth, Hangar) and modpack installer (Modrinth), with uninstall
- Version changer with built-in server types and your own server jars
- Server Splitter
- Server Importer
- Owner-only environment variables
- Player Manager
- Config editor
- Cloudflare subdomains
- Startup command editor
- Egg changer within the same nest

### Administration and accounts
- Add-ons settings page
- Cloudflare Turnstile on the login and password reset forms
- Egg Catalog for the official Pterodactyl egg repositories
- Sign-in with Google, Discord, GitHub or OpenID Connect, with account linking
- SSO Rules for Discord roles and webhooks

### Panel changes
- Remote file download limit raised to 100 per 10 minutes per server
- Suspending or deleting a main server also applies to its splits
- Supports Pterodactyl Panel 1.15.2
