<?php
// ═══════════════════════════════════════════════════════════════
// GÜVENLİK AYARLARI - PROD için error display kapalı
// ═══════════════════════════════════════════════════════════════
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // Loglar için aktif, display kapalı
ini_set('log_errors', 1);

// Session güvenlik ayarları
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);

// ═══════════════════════════════════════════════════════════════
// VERİTABANI AYARLARI
// ═══════════════════════════════════════════════════════════════
$db_host = 'localhost';
$db_name = 'rezervasyon';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

// ═══════════════════════════════════════════════════════════════
// SİSTEM AYARLARI
// ═══════════════════════════════════════════════════════════════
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

