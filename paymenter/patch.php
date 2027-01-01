<?php

// Usage: php paymenter/patch.php /var/www/paymenter
// Adds "Splits", "Subdomains" and "Reverse Proxies" to Paymenter's Pterodactyl product settings. Run again after updating Paymenter.
$file = rtrim($argv[1] ?? '', '/') . '/extensions/Servers/Pterodactyl/Pterodactyl.php';
if (!is_file($file)) {
    exit("Usage: php patch.php /path/to/paymenter\n");
}
$code = file_get_contents($file);
if (str_contains($code, "'proxies'")) {
    exit("Already patched.\n");
}
// Patched by an earlier version: start again from the untouched copy.
if (str_contains($code, "'splits'")) {
    if (!is_file("$file.bak")) {
        exit("Restore the original Pterodactyl.php first, then run this again.\n");
    }
    $code = file_get_contents("$file.bak");
}
$original = $code;

$fields = '';
foreach (['splits' => 'Splits', 'subdomains' => 'Subdomains', 'proxies' => 'Reverse Proxies'] as $name => $label) {
    $fields .= "[\n                'name' => '$name',\n                'label' => '$label',\n                'type' => 'number',\n                'required' => false,\n                'min_value' => 0,\n            ],\n            ";
}
$code = preg_replace_callback("/\[\s*'name' => 'port_array'/", fn ($m) => $fields . $m[0], $code, 1, $added);

$extra = " + array_filter(['splits' => \$settings['splits'] ?? null, 'subdomains' => \$settings['subdomains'] ?? null, 'proxies' => \$settings['proxies'] ?? null], 'is_numeric')";
$code = preg_replace_callback("/'feature_limits' => \[[^\]]*?\n\s*\]\),?|'feature_limits' => \[(?:[^\[\]]|\[[^\[\]]*\])*\]/", fn ($m) => $m[0] . $extra, $code, -1, $limits);

if (!$added || !$limits) {
    exit("Paymenter's extension has changed; nothing was modified.\n");
}
file_put_contents("$file.bak", $original);
file_put_contents($file, $code);
echo "Patched. Set Splits, Subdomains and Reverse Proxies on each product.\n";
