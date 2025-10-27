<?php
$page_title = "Kullanıcı Yönetimi";
$page_header = "Kullanıcı Yönetimi";
$page_description = "Kullanıcıları davet edin, düzenleyin ve yönetin";

require_once '../header.php';
requireAdmin();

// İşlem parametreleri
$action = $_GET['action'] ?? 'list';
$user_id = $_GET['id'] ?? null;

// POST işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('users.php');
    }
    
    if ($action === 'invite') {
        $email = cleanInput($_POST['email'] ?? '');
        $unit_id = (int)($_POST['unit_id'] ?? 0);
        $role = $_POST['role'] ?? 'user';
        
        if (empty($email)) {
            // E-posta istemeyen davet akışı: sadece rol + birim ile link üret
            if (empty($unit_id)) {
                setFlashMessage('error', 'Birim seçimi zorunludur.');
            } else {
                $invite = createInvite($role, $unit_id, $_SESSION['user_id'] ?? null, '+1 hour');
                if ($invite) {
                    $token = $invite['token'];
                    redirect('users.php?action=invite&token=' . urlencode($token));
                } else {
                    setFlashMessage('error', 'Davet oluşturulamadı.');
                }
            }
        } else {
            // Mevcut e-posta ile davet akışı (opsiyonel)
            if (empty($unit_id)) {
                setFlashMessage('error', 'E-posta ve birim zorunludur.');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlashMessage('error', 'Geçerli bir e-posta adresi girin.');
            } else {
                try {
                    $pdo = getDB();
                    
                    // E-posta benzersizlik kontrolü
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    
                    if ($stmt->fetch()) {
                        setFlashMessage('error', 'Bu e-posta adresi zaten kayıtlı.');
                    } else {
                        // Davet token oluştur
                        $token = generateRandomString(64);
                        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
                        
                        // Kullanıcıyı davet olarak ekle
                        $stmt = $pdo->prepare("
                            INSERT INTO users (email, role, unit_id, invite_token, invite_token_expires, is_active) 
                            VALUES (?, ?, ?, ?, ?, 1)
                        ");
                        $stmt->execute([$email, $role, $unit_id, $token, $expires]);
                        
                        $user_id = $pdo->lastInsertId();
                        
                        // Log kaydı
                        logAction('invite_user', 'users', $user_id, "Kullanıcı davet edildi: $email");
                        
                        // Davet linki oluştur
                        $invite_link = $site_url . 'register.php?token=' . $token;
                        
                        setFlashMessage('success', 'Kullanıcı başarıyla davet edildi. Davet linki: ' . $invite_link);
                        redirect('users.php');
                    }
                    
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Kullanıcı davet edilemedi: ' . $e->getMessage());
                }
            }
        }
    }
    
    elseif ($action === 'edit' && $user_id) {
        $name = cleanInput($_POST['name'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $unit_id = (int)($_POST['unit_id'] ?? 0);
        $role = $_POST['role'] ?? 'user';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name) || empty($email)) {
            setFlashMessage('error', 'Ad ve e-posta zorunludur.');
        } else {
            try {
                $pdo = getDB();
                
                // E-posta benzersizlik kontrolü (mevcut kullanıcı hariç)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                
                if ($stmt->fetch()) {
                    setFlashMessage('error', 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.');
                } else {
                    // Kullanıcıyı güncelle
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, unit_id = ?, role = ?, is_active = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $unit_id, $role, $is_active, $user_id]);
                    
                    // Log kaydı
                    logAction('update_user', 'users', $user_id, "Kullanıcı güncellendi: $name");
                    
                    setFlashMessage('success', 'Kullanıcı başarıyla güncellendi.');
                    redirect('users.php');
                }
                
            } catch (PDOException $e) {
                setFlashMessage('error', 'Kullanıcı güncellenemedi: ' . $e->getMessage());
            }
        }
    }
    
    elseif ($action === 'delete' && $user_id) {
        try {
            $pdo = getDB();
            
            // Kullanıcı bilgilerini al
            $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                setFlashMessage('error', 'Kullanıcı bulunamadı.');
            } elseif ($user_id == $_SESSION['user_id']) {
                setFlashMessage('error', 'Kendi hesabınızı silemezsiniz.');
            } else {
                // İlişkili rezervasyonları kontrol et
                $reservation_stmt = $pdo->prepare("
                    SELECT COUNT(*) as count FROM reservations 
                    WHERE user_id = ? AND status IN ('pending', 'approved')
                ");
                $reservation_stmt->execute([$user_id]);
                $reservation_count = $reservation_stmt->fetch()['count'];
                
                if ($reservation_count > 0) {
                    setFlashMessage('error', 'Bu kullanıcıya ait aktif rezervasyon bulunmaktadır. Önce rezervasyonları iptal edin.');
                } else {
                    // Kullanıcıyı sil
                    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $delete_stmt->execute([$user_id]);
                    
                    // Log kaydı
                    logAction('delete_user', 'users', $user_id, "Kullanıcı silindi: {$user['name']}");
                    
                    setFlashMessage('success', 'Kullanıcı başarıyla silindi.');
                }
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Kullanıcı silinemedi: ' . $e->getMessage());
        }
        
        redirect('users.php');
    }
    
    elseif ($action === 'reset_password' && $user_id) {
        try {
            $pdo = getDB();
            
            // Kullanıcı bilgilerini al
            $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                setFlashMessage('error', 'Kullanıcı bulunamadı.');
            } else {
                // Yeni şifre oluştur
                $new_password = generateRandomString(8);
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Şifreyi güncelle
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                // Log kaydı
                logAction('reset_password', 'users', $user_id, "Şifre sıfırlandı: {$user['name']}");
                
                setFlashMessage('success', "Şifre başarıyla sıfırlandı. Yeni şifre: $new_password");
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Şifre sıfırlanamadı: ' . $e->getMessage());
        }
        
        redirect('users.php');
    }
}

// Sayfa içeriği
switch ($action) {
    case 'invite':
        include 'user_invite.php';
        break;
        
    case 'edit':
        if ($user_id) {
            include 'user_edit.php';
        } else {
            redirect('users.php');
        }
        break;
        
    default:
        include 'user_list.php';
        break;
}

require_once '../footer.php';
?>
