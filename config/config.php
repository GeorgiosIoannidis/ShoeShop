<?php
date_default_timezone_set('Europe/Berlin');

mb_internal_encoding('UTF-8');

if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

    $scriptDir = preg_replace('#/(ajax|api)$#', '', $scriptDir);
    define('BASE_URL', $protocol . '://' . $host . rtrim($scriptDir, '/'));
}

define('SITE_NAME', 'ShoeShop');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
