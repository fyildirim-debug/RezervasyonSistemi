<?php
// AJAX endpoint for adding features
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
$name = cleanInput($_POST['name'] ?? '');
$icon = cleanInput($_POST['icon'] ?? 'fas fa-check');
$category = cleanInput($_POST['category'] ?? 'diğer');
$description = cleanInput($_POST['description'] ?? '');
$color = cleanInput($_POST['color'] ?? 'gray');

if (empty($name)) {
    echo json_encode(['error' => 'Özellik adı zorunludur.']);
    exit();
}

try {
    $pdo = getDB();
    
    // Sıralama numarasını belirle
    $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM features WHERE category = ?");
    $stmt->execute([$category]);
    $result = $stmt->fetch();
    $sort_order = ($result['max_order'] ?? 0) + 1;
    
    // Özelliği ekle
    $stmt = $pdo->prepare("
        INSERT INTO features (name, icon, category, description, color, sort_order) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $icon, $category, $description, $color, $sort_order]);
    
    $feature_id = $pdo->lastInsertId();
    
    // Log kaydı
    logAction('create', 'features', $feature_id, "Yeni özellik eklendi: $name ($category)");
    
    echo json_encode([
        'success' => true,
        'message' => 'Özellik başarıyla eklendi.',
        'feature_id' => $feature_id,
        'feature' => [
            'id' => $feature_id,
            'name' => $name,
            'icon' => $icon,
            'category' => $category,
            'description' => $description,
            'color' => $color,
            'sort_order' => $sort_order
        ]
    ]);
    
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['error' => 'Bu özellik adı zaten kullanılıyor.']);
    } else {
        echo json_encode(['error' => 'Özellik eklenemedi: ' . $e->getMessage()]);
    }
}
?>
