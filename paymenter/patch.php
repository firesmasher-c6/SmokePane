<?php

// Usage: php paymenter/patch.php /var/www/paymenter
// Adds "Splits" and "Subdomains" to Paymenter's Pterodactyl product settings. Run again after updating Paymenter.
$file = rtrim($argv[1] ?? '', '/') . '/extensions/Servers/Pterodactyl/Pterodactyl.php';
if (!is_file($file)) {
    exit("Usage: php patch.php /path/to/paymenter\n");
}
$code = file_get_contents($file);
if (str_contains($code, "'splits'")) {
    exit("Already patched.\n");
}

$fields = '';
foreach (['splits' => 'Splits', 'subdomains' => 'Subdomains'] as $name => $label) {
    $fields .= "[\n                'name' => '$name',\n                'label' => '$label',\n                'type' => 'number',\n                'required' => false,\n                'min_value' => 0,\n            ],\n            ";
}
$code = preg_replace_callback("/\[\s*'name' => 'port_array'/", fn ($m) => $fields . $m[0], $code, 1, $added);

$extra = " + array_filter(['splits' => \$settings['splits'] ?? null, 'subdomains' => \$settings['subdomains'] ?? null], 'is_numeric')";
$code = preg_replace_callback("/'feature_limits' => \[[^\]]*?\n\s*\]\),?|'feature_limits' => \[(?:[^\[\]]|\[[^\[\]]*\])*\]/", fn ($m) => $m[0] . $extra, $code, -1, $limits);

if (!$added || !$limits) {
    exit("Paymenter's extension has changed; nothing was modified.\n");
}
copy($file, "$file.bak");
file_put_contents($file, $code);
echo "Patched. Set Splits and Subdomains on each product.\n";
