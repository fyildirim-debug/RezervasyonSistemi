<?php
$page_title = "Salon Yönetimi";
$page_header = "Salon Yönetimi";
$page_description = "Salonları ekleyin, düzenleyin ve yönetin";

require_once '../header.php';
requireAdmin();

// İşlem parametreleri
$action = $_GET['action'] ?? 'list';
$room_id = $_GET['id'] ?? null;

// POST işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('rooms.php');
    }
    
    if ($action === 'add') {
        $name = cleanInput($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'toplanti';
        $capacity = (int)($_POST['capacity'] ?? 0);
        $location = cleanInput($_POST['location'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');
        $features = $_POST['features'] ?? [];
        
        if (empty($name) || empty($capacity)) {
            setFlashMessage('error', 'Salon adı ve kapasite zorunludur.');
        } else {
            try {
                $pdo = getDB();
                
                // Salonu ekle
                $stmt = $pdo->prepare("
                    INSERT INTO rooms (name, type, capacity, location, description) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $type, $capacity, $location, $description]);
                
                $room_id = $pdo->lastInsertId();
                
                // Özellikleri ekle
                if (!empty($features)) {
                    foreach ($features as $feature_id) {
                        $feature_stmt = $pdo->prepare("
                            INSERT INTO room_features (room_id, feature_id) 
                            VALUES (?, ?)
                        ");
                        $feature_stmt->execute([$room_id, $feature_id]);
                    }
                }
                
                // Log kaydı
                logAction('create', 'rooms', $room_id, "Yeni salon eklendi: $name");
                
                setFlashMessage('success', 'Salon başarıyla eklendi.');
                redirect('rooms.php');
                
            } catch (PDOException $e) {
                setFlashMessage('error', 'Salon eklenemedi: ' . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'edit' && $room_id) {
        $name = cleanInput($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'toplanti';
        $capacity = (int)($_POST['capacity'] ?? 0);
        $location = cleanInput($_POST['location'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $features = $_POST['features'] ?? [];
        
        if (empty($name) || empty($capacity)) {
            setFlashMessage('error', 'Salon adı ve kapasite zorunludur.');
        } else {
            try {
                $pdo = getDB();
                
                // Salonu güncelle
                $stmt = $pdo->prepare("
                    UPDATE rooms 
                    SET name = ?, type = ?, capacity = ?, location = ?, description = ?, is_active = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $type, $capacity, $location, $description, $is_active, $room_id]);
                
                // Mevcut özellikleri sil
                $delete_stmt = $pdo->prepare("DELETE FROM room_features WHERE room_id = ?");
                $delete_stmt->execute([$room_id]);
                
                // Yeni özellikleri ekle
                if (!empty($features)) {
                    foreach ($features as $feature_id) {
                        $feature_stmt = $pdo->prepare("
                            INSERT INTO room_features (room_id, feature_id) 
                            VALUES (?, ?)
                        ");
                        $feature_stmt->execute([$room_id, $feature_id]);
                    }
                }
                
                // Log kaydı
                logAction('update', 'rooms', $room_id, "Salon güncellendi: $name");
                
                setFlashMessage('success', 'Salon başarıyla güncellendi.');
                redirect('rooms.php');
                
            } catch (PDOException $e) {
                setFlashMessage('error', 'Salon güncellenemedi: ' . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'delete' && $room_id) {
        try {
            $pdo = getDB();
            
            // Salon bilgilerini al
            $stmt = $pdo->prepare("SELECT name FROM rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();
            
            if (!$room) {
                setFlashMessage('error', 'Salon bulunamadı.');
            } else {
                // İlişkili rezervasyonları kontrol et
                $reservation_stmt = $pdo->prepare("
                    SELECT COUNT(*) as count FROM reservations 
                    WHERE room_id = ? AND status IN ('pending', 'approved')
                ");
                $reservation_stmt->execute([$room_id]);
                $reservation_count = $reservation_stmt->fetch()['count'];
                
                if ($reservation_count > 0) {
                    setFlashMessage('error', 'Bu salona ait aktif rezervasyon bulunmaktadır. Önce rezervasyonları iptal edin.');
                } else {
                    // Salonu sil (özellikler cascade ile silinecek)
                    $delete_stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                    $delete_stmt->execute([$room_id]);
                    
                    // Log kaydı
                    logAction('delete', 'rooms', $room_id, "Salon silindi: {$room['name']}");
                    
                    setFlashMessage('success', 'Salon başarıyla silindi.');
                }
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Salon silinemedi: ' . $e->getMessage());
        }
        
        redirect('rooms.php');
    }
}

// Sayfa içeriği
switch ($action) {
    case 'add':
        include 'room_form.php';
        break;
        
    case 'edit':
        if ($room_id) {
            include 'room_form.php';
        } else {
            redirect('rooms.php');
        }
        break;
        
    default:
        $rooms = getAllRooms(false);
        include 'room_list.php';
        break;
}

require_once '../footer.php';
?>
