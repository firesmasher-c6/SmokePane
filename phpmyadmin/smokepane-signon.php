<?php

// Copy this and smokepane-config.php into the phpMyAdmin folder.
$config = require __DIR__ . '/smokepane-config.php';

function stop(string $message): never
{
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

$panel = parse_url($config['panel']);
// Browsers send the origin in lower case and leave out the default port.
$scheme = strtolower($panel['scheme']);
$port = $panel['port'] ?? null;
$default = $scheme === 'https' ? 443 : 80;
$origin = $scheme . '://' . strtolower($panel['host']) . ($port !== null && $port !== $default ? ':' . $port : '');
$token = $_POST['token'] ?? '';

// Only the panel may start a session, so another site cannot sign a visitor in.
if (!is_string($token) || $token === '' || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
    stop('Open phpMyAdmin from the Databases page in the panel.');
}

$curl = curl_init(rtrim($config['panel'], '/') . '/auth/smokepane-pma');
curl_setopt_array($curl, [
    CURLOPT_POSTFIELDS => http_build_query(['token' => $token, 'secret' => $config['secret']]),
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
]);
$body = curl_exec($curl);
$login = curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200 ? json_decode((string) $body, true) : null;
if (!is_array($login)) {
    stop('The sign-in expired or was refused. Try again from the panel.');
}

$secure = !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['', 'off'], true)
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(0, '/', '', $secure, true);
session_name('SmokepaneSignon');
session_start();
session_regenerate_id(true);
$_SESSION['PMA_single_signon_user'] = $login['user'];
$_SESSION['PMA_single_signon_password'] = $login['password'];
$_SESSION['PMA_single_signon_host'] = $login['host'];
$_SESSION['PMA_single_signon_port'] = $login['port'];
$_SESSION['PMA_single_signon_HMAC_secret'] = bin2hex(random_bytes(20));
session_write_close();

header('Location: index.php?route=/database/structure&db=' . rawurlencode($login['database']), true, 303);
