<?php
// AJAX endpoint for deleting features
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
$feature_id = (int)($_POST['id'] ?? 0);

if (empty($feature_id)) {
    echo json_encode(['error' => 'Özellik ID zorunludur.']);
    exit();
}

try {
    $pdo = getDB();
    
    // Özellik bilgilerini al
    $stmt = $pdo->prepare("SELECT name FROM features WHERE id = ?");
    $stmt->execute([$feature_id]);
    $feature = $stmt->fetch();
    
    if (!$feature) {
        echo json_encode(['error' => 'Özellik bulunamadı.']);
        exit();
    }
    
    // İlişkili salonları kontrol et
    $room_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM room_features WHERE feature_id = ?");
    $room_stmt->execute([$feature_id]);
    $room_count = $room_stmt->fetch()['count'];
    
    if ($room_count > 0) {
        echo json_encode(['error' => 'Bu özellik kullanıldığı için silinemez.']);
        exit();
    }
    
    // Özelliği sil
    $delete_stmt = $pdo->prepare("DELETE FROM features WHERE id = ?");
    $delete_stmt->execute([$feature_id]);
    
    // Log kaydı
    logAction('delete', 'features', $feature_id, "Özellik silindi: {$feature['name']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Özellik başarıyla silindi.'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Özellik silinemedi: ' . $e->getMessage()]);
}
?>
