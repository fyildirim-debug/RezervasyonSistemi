<?php
// AJAX endpoint for resending invites
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// JSON header
header('Content-Type: application/json');

// POST kontrolü
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// CSRF token kontrolü
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit();
}

// Parametreleri al
$user_id = (int)($_POST['user_id'] ?? 0);

if (empty($user_id)) {
    echo json_encode(['error' => 'Kullanıcı ID zorunludur.']);
    exit();
}

try {
    $pdo = getDB();
    
    // Kullanıcı bilgilerini al
    $stmt = $pdo->prepare("
        SELECT id, name, email, invite_token, invite_token_expires 
        FROM users 
        WHERE id = ? AND invite_token IS NOT NULL
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['error' => 'Davet bekleyen kullanıcı bulunamadı.']);
        exit();
    }
    
    // Yeni davet token oluştur
    $new_token = generateRandomString(64);
    $new_expires = date('Y-m-d H:i:s', strtotime('+7 days'));
    
    // Token'ı güncelle
    $update_stmt = $pdo->prepare("
        UPDATE users 
        SET invite_token = ?, invite_token_expires = ? 
        WHERE id = ?
    ");
    $update_stmt->execute([$new_token, $new_expires, $user_id]);
    
    // Davet linki oluştur (HTTPS zorunlu)
    $base = (strpos($site_url, '//') === 0)
        ? ('https:' . $site_url)
        : (strpos($site_url, 'http://') === 0 ? preg_replace('/^http:/', 'https:', $site_url) : $site_url);
    $invite_link = $base . 'register.php?token=' . $new_token;
    
    // Log kaydı
    logAction('resend_invite', 'users', $user_id, "Davet yeniden gönderildi: {$user['email']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Davet süresi başarıyla uzatıldı.',
        'invite_link' => $invite_link,
        'expires_at' => $new_expires
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Davet gönderilemedi: ' . $e->getMessage()]);
}
?>
