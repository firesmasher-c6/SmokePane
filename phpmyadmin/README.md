# phpMyAdmin sign-on

The same steps are under **Setup guide** in the panel, with your panel address and secret filled in.

1. Install phpMyAdmin 5.2 or newer on a web server that can reach your database hosts.
2. Copy `smokepane-signon.php` into its folder, and `smokepane-config.example.php` as `smokepane-config.php`.
3. In the panel, open **Admin > Add-ons > phpMyAdmin**, enter the phpMyAdmin address, turn it on and press **Save changes**.
4. Put the panel address and the secret shown there into `smokepane-config.php`.
5. In phpMyAdmin's `config.inc.php`, replace the server block with:

```php
$i = 1;
$cfg['Servers'][$i]['auth_type'] = 'signon';
$cfg['Servers'][$i]['SignonSession'] = 'SmokepaneSignon';
$cfg['Servers'][$i]['SignonURL'] = 'smokepane-signon.php';
$cfg['Servers'][$i]['LogoutURL'] = 'https://panel.example.com';
$cfg['Servers'][$i]['AllowNoPassword'] = false;
$cfg['Servers'][$i]['AllowRoot'] = false;
```

Use HTTPS, and keep phpMyAdmin up to date.
