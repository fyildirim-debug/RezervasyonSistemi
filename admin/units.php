<?php
$page_title = "Birim Yönetimi";
$page_header = "Birim Yönetimi";
$page_description = "Kurumsal birimleri yönetin ve haftalık limitleri belirleyin";

require_once '../header.php';
requireAdmin();

// İşlem parametreleri
$action = $_GET['action'] ?? 'list';
$unit_id = $_GET['id'] ?? null;

// POST işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('units.php');
    }
    
    if ($action === 'add') {
        $name = cleanInput($_POST['name'] ?? '');
        $weekly_limit = (int)($_POST['weekly_limit'] ?? 5);
        
        if (empty($name)) {
            setFlashMessage('error', 'Birim adı zorunludur.');
        } elseif ($weekly_limit < 1 || $weekly_limit > 50) {
            setFlashMessage('error', 'Haftalık limit 1-50 arasında olmalıdır.');
        } else {
            try {
                $pdo = getDB();
                
                // Birimi ekle
                $stmt = $pdo->prepare("
                    INSERT INTO units (name, weekly_limit) 
                    VALUES (?, ?)
                ");
                $stmt->execute([$name, $weekly_limit]);
                
                $unit_id = $pdo->lastInsertId();
                
                // Log kaydı
                logAction('create', 'units', $unit_id, "Yeni birim eklendi: $name");
                
                setFlashMessage('success', 'Birim başarıyla eklendi.');
                redirect('units.php');
                
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('error', 'Bu birim adı zaten kullanılıyor.');
                } else {
                    setFlashMessage('error', 'Birim eklenemedi: ' . $e->getMessage());
                }
            }
        }
    }
    
    elseif ($action === 'edit' && $unit_id) {
        $name = cleanInput($_POST['name'] ?? '');
        $weekly_limit = (int)($_POST['weekly_limit'] ?? 5);
        
        if (empty($name)) {
            setFlashMessage('error', 'Birim adı zorunludur.');
        } elseif ($weekly_limit < 1 || $weekly_limit > 50) {
            setFlashMessage('error', 'Haftalık limit 1-50 arasında olmalıdır.');
        } else {
            try {
                $pdo = getDB();
                
                // Birimi güncelle
                $stmt = $pdo->prepare("
                    UPDATE units 
                    SET name = ?, weekly_limit = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $weekly_limit, $unit_id]);
                
                // Log kaydı
                logAction('update', 'units', $unit_id, "Birim güncellendi: $name");
                
                setFlashMessage('success', 'Birim başarıyla güncellendi.');
                redirect('units.php');
                
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('error', 'Bu birim adı zaten kullanılıyor.');
                } else {
                    setFlashMessage('error', 'Birim güncellenemedi: ' . $e->getMessage());
                }
            }
        }
    }
    
    elseif ($action === 'delete' && $unit_id) {
        try {
            $pdo = getDB();
            
            // Birim bilgilerini al
            $stmt = $pdo->prepare("SELECT name FROM units WHERE id = ?");
            $stmt->execute([$unit_id]);
            $unit = $stmt->fetch();
            
            if (!$unit) {
                setFlashMessage('error', 'Birim bulunamadı.');
            } else {
                // İlişkili kullanıcıları kontrol et
                $user_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE unit_id = ?");
                $user_stmt->execute([$unit_id]);
                $user_count = $user_stmt->fetch()['count'];
                
                if ($user_count > 0) {
                    setFlashMessage('error', 'Bu birime ait kullanıcı bulunmaktadır. Önce kullanıcıları başka birime atayın.');
                } else {
                    // Birimi sil
                    $delete_stmt = $pdo->prepare("DELETE FROM units WHERE id = ?");
                    $delete_stmt->execute([$unit_id]);
                    
                    // Log kaydı
                    logAction('delete', 'units', $unit_id, "Birim silindi: {$unit['name']}");
                    
                    setFlashMessage('success', 'Birim başarıyla silindi.');
                }
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Birim silinemedi: ' . $e->getMessage());
        }
        
        redirect('units.php');
    }
}

// Sayfa içeriği
switch ($action) {
    case 'add':
        include 'unit_form.php';
        break;
        
    case 'edit':
        if ($unit_id) {
            include 'unit_form.php';
        } else {
            redirect('units.php');
        }
        break;
        
    default:
        include 'unit_list.php';
        break;
}

require_once '../footer.php';
?>
