<?php
require_once 'config.php';
require_once 'functions.php';

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log kaydı
if (isLoggedIn()) {
    logAction('logout', 'users', $_SESSION['user_id'], 'Kullanıcı çıkış yaptı');
}

// Remember me cookie'sini temizle
if (isset($_COOKIE['remember_token'])) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL, remember_token_expires = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (PDOException $e) {
        // Hata durumunda sessizce geç
    }
    
    setcookie('remember_token', '', time() - 3600, '/');
}

// Session verilerini temizle
$_SESSION = [];

// Session cookie'sini yok et
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session'ı yok et
session_destroy();

// Flash mesajı ayarla
session_start();
setFlashMessage('success', 'Başarıyla çıkış yapıldı. Giriş yapmak için <a href="login.php" class="underline">tıklayın</a>.');

// Ana sayfaya yönlendir
header("Location: index.php");
exit();
?>
