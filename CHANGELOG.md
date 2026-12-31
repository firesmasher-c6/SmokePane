# Changelog

## 1.3.0

### Added
- Pin servers to the top of the dashboard (saved per browser)
- **Shared** tag on servers shared with you
- **Console output** option in Privacy Settings, off by default, to blur console lines
- Drop-down on a main server's card listing its splits, with start, stop and console buttons
- CPU, RAM and disk bars on dashboard server cards
- Live CPU and memory graph in the console's Uptime card
- Smokepane version and new release notice on the admin overview, checked against GitHub
- Confirmation before signing out from the client area
- Client API route `GET /api/client/smokepane/split-map`

### Changed
- The dashboard shows all your own and shared servers on one page, with your own above shared ones
- Server cards are redesigned and more compact, with the status beside the server name, and long node names wrap instead of stretching a tag
- Privacy blur is lighter
- **Privacy Settings** is only in the sidebar on the dashboard
- Server Splitter: a new split can use any egg in the main server's nest, replacing the **Extra server types** setting
- Two-factor page: segmented code and recovery code boxes that submit when filled
- Login card restyled, with colored logos on the sign-in provider buttons
- Modals and popups in the client area and admin panel share one style, with aligned close buttons

### Fixed
- Dashboard cards and split rows only show the start, restart, stop and console buttons you have permission to use
- Privacy blur no longer hides console output by default or long blocks of text, and usernames only match as whole words
- Admin Roles: the **Save roles** button no longer sits on a solid black bar
- The admin panel footer now matches the client dashboard footer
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
