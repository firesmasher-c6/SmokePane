# Paymenter

Smokepane lets Paymenter products set each server’s **Splits**, **Subdomains** and **Reverse Proxies** limits.

## How it works

`paymenter/patch.php` edits `extensions/Servers/Pterodactyl/Pterodactyl.php`. It adds the three product settings and sends them as `feature_limits.splits`, `feature_limits.subdomains` and `feature_limits.proxies` to the panel’s application API, which Smokepane reads. It does not add pages to Paymenter.

## Requirements

- Smokepane installed on the panel, with migrations run (`install.sh`).
- Paymenter with its Pterodactyl server extension, connected using a panel Application API key that can read and write servers.

## Apply the patch

Same machine or any server with a normal Paymenter install (copy `patch.php` there if needed):

```sh
php paymenter/patch.php /var/www/paymenter
```

Then open each product’s server settings in Paymenter, fill in the numbers and save.

| Value | Result |
| --- | --- |
| A number from 0 to 100 | That limit; 0 allows none |
| Empty | Nothing is sent; a new server uses the panel default |

Emptying a field does not reset an existing server. Clear it in **Build Configuration** on the panel.

## Check it

Order a test product, then open **Admin > Servers > (server) > Build Configuration** on the panel. The three fields should match the product.

## Updating and removing

- Run the patch again after updating Paymenter or Smokepane. `Already patched.` means nothing is needed.
- The untouched file is saved as `Pterodactyl.php.bak`. To remove the patch, copy it back:
  ```sh
  cd /var/www/paymenter/extensions/Servers/Pterodactyl && cp Pterodactyl.php.bak Pterodactyl.php
  ```
  Only do this if Paymenter has not been updated since patching.

## Problems

| Message | Meaning |
| --- | --- |
| `Usage: php patch.php /path/to/paymenter` | The path has no Pterodactyl extension. |
| `Paymenter's extension has changed` | This Paymenter version is not supported by the patch; nothing was modified. |
| `Restore the original Pterodactyl.php first` | An older patch is present without its backup. Reinstall that file from your Paymenter release. |

## Without Paymenter

Any billing system can send the same `feature_limits` keys when creating a server or changing its build.
