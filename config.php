<?php
// Veritabanı Ayarları
$db_host = 'localhost';
$db_name = 'rezervasyon';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

// Sistem Ayarları
// Proje kök URL'sini normalize et (subfolderlarda çalışsa bile /admin, /pages, /ajax son segmentlerini temizle)
$scriptDir = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$lastSeg = basename($scriptDir);
if (in_array($lastSeg, ['admin', 'pages', 'ajax'])) {
    $basePath = dirname($scriptDir);
} else {
    $basePath = $scriptDir;
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$site_url = '//' . $_SERVER['HTTP_HOST'] . rtrim($basePath, '/\\') . '/';

$session_lifetime = 3600; // 1 saat
$timezone = 'Europe/Istanbul';
date_default_timezone_set($timezone);
