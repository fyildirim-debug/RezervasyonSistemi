<?php
// AJAX endpoint for conflict checking
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
if (!isLoggedIn()) {
    http_response_code(401);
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
$room_id = (int)($_POST['room_id'] ?? 0);
$date_start = $_POST['date_start'] ?? '';
$date_end = $_POST['date_end'] ?? '';
$exclude_id = $_POST['exclude_id'] ?? '';

if (empty($room_id) || empty($date_start) || empty($date_end)) {
    echo json_encode(['conflict' => false, 'message' => 'Missing parameters']);
    exit();
}

// Tarih formatını kontrol et
if (!strtotime($date_start) || !strtotime($date_end)) {
    echo json_encode(['conflict' => false, 'message' => 'Invalid date format']);
    exit();
}

// Çakışma kontrolü (sadece onaylı rezervasyonlar)
$conflict = hasApprovedConflict($room_id, $date_start, $date_end, $exclude_id);

if ($conflict) {
    // Çakışan rezervasyonları getir
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT r.title, u.name as user_name, r.date_start, r.date_end
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            WHERE r.room_id = ? 
            AND r.status = 'approved'
            AND r.id != ?
            AND (
                (r.date_start < ? AND r.date_end > ?) OR
                (r.date_start < ? AND r.date_end > ?) OR
                (r.date_start >= ? AND r.date_end <= ?)
            )
            ORDER BY r.date_start
        ");
        $stmt->execute([
            $room_id, 
            $exclude_id,
            $date_start, $date_start,
            $date_end, $date_end,
            $date_start, $date_end
        ]);
        $conflicting_reservations = $stmt->fetchAll();
        
        $conflict_details = [];
        foreach ($conflicting_reservations as $res) {
            $conflict_details[] = sprintf(
                '%s - %s (%s)',
                formatDate($res['date_start'], 'd.m.Y H:i'),
                formatDate($res['date_end'], 'd.m.Y H:i'),
                escape($res['title'])
            );
        }
        
        $message = 'Bu tarihlerde ONAYLI bir rezervasyon bulunduğundan talep oluşturulamaz: ' . implode(', ', $conflict_details);
        
        echo json_encode([
            'conflict' => true,
            'message' => $message,
            'conflicts' => $conflicting_reservations
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['conflict' => true, 'message' => 'Çakışma kontrolü sırasında hata oluştu.']);
    }
} else {
    echo json_encode(['conflict' => false, 'message' => 'No conflicts found']);
}
?>
