# Changelog

## 1.3.0

### Added
- Admin Panel Appearance page: presets, colors, corner rounding, glass, font, background image and custom CSS
- Trash bin in the file manager: search, restore and permanently delete

### Changed
- Subdomains page uses the full width, and links root admins to setup when not configured
- Top loading bar follows the accent color

### Upgrading
Run `install.sh` again, run `yarn build:production`, and restart Wings if you have not since installing the recycle bin.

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
