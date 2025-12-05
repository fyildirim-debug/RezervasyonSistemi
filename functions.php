<?php
// Ortak PHP fonksiyonları

// HTML güvenlik fonksiyonu
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// E-posta istemeyen davet akışı için yardımcılar
function ensureInvitesTable() {
    try {
        $pdo = getDB();
        $pdo->exec("CREATE TABLE IF NOT EXISTS invites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(255) UNIQUE NOT NULL,
            role ENUM('admin','user') NOT NULL DEFAULT 'user',
            unit_id INT NULL,
            invited_by INT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (unit_id), INDEX (invited_by), INDEX (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (PDOException $e) {
        // ignore
    }
}

function createInvite($role, $unit_id, $invited_by, $valid_for = '+7 days') {
    ensureInvitesTable();
    $token = generateRandomString(64);
    $expires = date('Y-m-d H:i:s', strtotime($valid_for));
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO invites (token, role, unit_id, invited_by, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$token, $role, $unit_id ?: null, $invited_by ?: null, $expires]);
        return ['token' => $token, 'expires_at' => $expires];
    } catch (PDOException $e) {
        return false;
    }
}

function getInviteByToken($token) {
    ensureInvitesTable();
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM invites WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

// URL yönlendirme
function redirect($url, $statusCode = 302) {
    // Scheme-relative URL'leri mevcut şema ile tam hale getir
    if (strpos($url, '//') === 0) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https:' : 'http:';
        $url = $scheme . $url;
    }
    if (!headers_sent()) {
        header("Location: $url", true, $statusCode);
        exit();
    } else {
        // Header zaten gönderildiyse JavaScript ile yönlendir
        echo "<script>window.location.href = '" . addslashes($url) . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . addslashes($url) . "'></noscript>";
        exit();
    }
}

// Rastgele string oluştur
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

// Davet token oluştur
function generateInviteToken($user_id) {
    $token = generateRandomString(64);
    $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
    
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE users SET invite_token = ?, invite_token_expires = ? WHERE id = ?");
        $stmt->execute([$token, $expires, $user_id]);
        
        return $token;
    } catch (PDOException $e) {
        return false;
    }
}

// Davet token doğrula
function verifyInviteToken($token) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT id FROM users 
            WHERE invite_token = ? 
            AND invite_token_expires > NOW() 
            AND is_active = 1
        ");
        $stmt->execute([$token]);
        $result = $stmt->fetch();
        
        return $result ? $result['id'] : false;
    } catch (PDOException $e) {
        return false;
    }
}

// Kullanıcı bilgilerini getir
function getUser($user_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT u.*, unit.name as unit_name 
            FROM users u 
            LEFT JOIN units unit ON u.unit_id = unit.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

// Salon bilgilerini getir
function getRoom($room_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   GROUP_CONCAT(f.name) as features
            FROM rooms r
            LEFT JOIN room_features rf ON r.id = rf.room_id
            LEFT JOIN features f ON rf.feature_id = f.id
            WHERE r.id = ?
            GROUP BY r.id
        ");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch();
        
        if ($room && $room['features']) {
            $room['features_array'] = explode(',', $room['features']);
        } else {
            $room['features_array'] = [];
        }
        
        return $room;
    } catch (PDOException $e) {
        return false;
    }
}

// Tüm salonları getir
function getAllRooms($active_only = true) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT r.*, 
                   GROUP_CONCAT(f.name) as features
            FROM rooms r
            LEFT JOIN room_features rf ON r.id = rf.room_id
            LEFT JOIN features f ON rf.feature_id = f.id
        ";
        
        if ($active_only) {
            $sql .= " WHERE r.is_active = 1";
        }
        
        $sql .= " GROUP BY r.id ORDER BY r.name";
        
        $stmt = $pdo->query($sql);
        $rooms = $stmt->fetchAll();
        
        foreach ($rooms as &$room) {
            if ($room['features']) {
                $room['features_array'] = explode(',', $room['features']);
            } else {
                $room['features_array'] = [];
            }
        }
        
        return $rooms;
    } catch (PDOException $e) {
        return [];
    }
}

// Birim bilgilerini getir
function getUnit($unit_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM units WHERE id = ?");
        $stmt->execute([$unit_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

// Tüm birimleri getir
function getAllUnits() {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT * FROM units ORDER BY name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// Rezervasyon oluştur
function createReservation($user_id, $room_id, $title, $description, $date_start, $date_end) {
    try {
        $pdo = getDB();
        
        // Çakışma kontrolü (sadece onaylı rezervasyonlar için engelle)
        if (hasApprovedConflict($room_id, $date_start, $date_end)) {
            return ['success' => false, 'message' => 'Bu tarihlerde onaylı bir rezervasyon bulunduğundan talep oluşturulamaz.'];
        }
        
        // Haftalık limit kontrolü
        if (!canMakeReservation($user_id)) {
            return ['success' => false, 'message' => 'Haftalık rezervasyon limitinizi doldurdunuz.'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO reservations (user_id, room_id, title, description, date_start, date_end, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$user_id, $room_id, $title, $description, $date_start, $date_end]);
        
        $reservation_id = $pdo->lastInsertId();
        
        // Log kaydı
        logAction('create', 'reservations', $reservation_id, "Yeni rezervasyon: $title");
        
        return ['success' => true, 'reservation_id' => $reservation_id];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Rezervasyon oluşturulamadı: ' . $e->getMessage()];
    }
}

// Rezervasyon güncelle
function updateReservation($reservation_id, $data) {
    try {
        $pdo = getDB();
        
        $set_clauses = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $set_clauses[] = "$key = ?";
            $params[] = $value;
        }
        
        $params[] = $reservation_id;
        
        $stmt = $pdo->prepare("
            UPDATE reservations 
            SET " . implode(', ', $set_clauses) . ", updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute($params);
        
        // Log kaydı
        logAction('update', 'reservations', $reservation_id, "Rezervasyon güncellendi");
        
        return true;
        
    } catch (PDOException $e) {
        return false;
    }
}

// Kullanıcının rezervasyonlarını getir
function getUserReservations($user_id, $status = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT r.*, room.name as room_name, room.type as room_type
            FROM reservations r
            JOIN rooms room ON r.room_id = room.id
            WHERE r.user_id = ?
        ";
        
        $params = [$user_id];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.date_start DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        return [];
    }
}

// Tüm rezervasyonları getir
function getAllReservations($status = null, $date_filter = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT r.*, 
                   user.name as user_name, user.email as user_email,
                   room.name as room_name, room.type as room_type,
                   unit.name as unit_name
            FROM reservations r
            JOIN users user ON r.user_id = user.id
            JOIN rooms room ON r.room_id = room.id
            LEFT JOIN units unit ON user.unit_id = unit.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        if ($date_filter) {
            switch ($date_filter) {
                case 'today':
                    $sql .= " AND DATE(r.date_start) = CURDATE()";
                    break;
                case 'week':
                    $sql .= " AND r.date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case 'month':
                    $sql .= " AND r.date_start >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
            }
        }
        
        $sql .= " ORDER BY r.date_start DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
        
    } catch (PDOException $e) {
        return [];
    }
}

// Takvim için rezervasyonları getir
function getCalendarReservations($room_id = null, $start_date = null, $end_date = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT r.*, 
                   user.name as user_name,
                   room.name as room_name,
                   room.type as room_type
            FROM reservations r
            JOIN users user ON r.user_id = user.id
            JOIN rooms room ON r.room_id = room.id
            WHERE r.status IN ('approved', 'pending')
        ";
        
        $params = [];
        
        if ($room_id) {
            $sql .= " AND r.room_id = ?";
            $params[] = $room_id;
        }
        
        if ($start_date) {
            $sql .= " AND r.date_start >= ?";
            $params[] = $start_date;
        }
        
        if ($end_date) {
            $sql .= " AND r.date_end <= ?";
            $params[] = $end_date;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $events = [];
        foreach ($stmt->fetchAll() as $reservation) {
            $events[] = [
                'id' => $reservation['id'],
                'title' => $reservation['title'],
                'start' => $reservation['date_start'],
                'end' => $reservation['date_end'],
                'color' => $reservation['status'] == 'approved' ? '#28a745' : '#ffc107',
                'extendedProps' => [
                    'room_name' => $reservation['room_name'],
                    'user_name' => $reservation['user_name'],
                    'status' => $reservation['status']
                ]
            ];
        }
        
        return $events;
        
    } catch (PDOException $e) {
        return [];
    }
}

// İstatistikler
function getDashboardStats() {
    try {
        $pdo = getDB();
        
        // Toplam salon sayısı
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE is_active = 1");
        $stats['total_rooms'] = $stmt->fetch()['count'];
        
        // Toplam kullanıcı sayısı
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
        $stats['total_users'] = $stmt->fetch()['count'];
        
        // Bekleyen rezervasyonlar
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'");
        $stats['pending_reservations'] = $stmt->fetch()['count'];
        
        // Bugünkü rezervasyonlar
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE DATE(date_start) = CURDATE() AND status = 'approved'");
        $stats['today_reservations'] = $stmt->fetch()['count'];
        
        // Haftalık rezervasyon grafiği
        $stmt = $pdo->query("
            SELECT DATE(date_start) as date, COUNT(*) as count
            FROM reservations 
            WHERE date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            AND status = 'approved'
            GROUP BY DATE(date_start)
            ORDER BY date
        ");
        $stats['weekly_chart'] = $stmt->fetchAll();
        
        // Popüler salonlar
        $stmt = $pdo->query("
            SELECT room.name, COUNT(*) as reservation_count
            FROM reservations r
            JOIN rooms room ON r.room_id = room.id
            WHERE r.status = 'approved'
            AND r.date_start >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY room.id, room.name
            ORDER BY reservation_count DESC
            LIMIT 5
        ");
        $stats['popular_rooms'] = $stmt->fetchAll();
        
        return $stats;
        
    } catch (PDOException $e) {
        return [];
    }
}

// Dosya yükleme
function uploadFile($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Dosya yüklenemedi.'];
    }
    
    $file_name = basename($file['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'Geçersiz dosya türü.'];
    }
    
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_file = $target_dir . '/' . $new_file_name;
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'file_name' => $new_file_name];
    } else {
        return ['success' => false, 'message' => 'Dosya kaydedilemedi.'];
    }
}

// Veritabanı bağlantı fonksiyonu
function getDB() {
    global $db_host, $db_name, $db_user, $db_pass, $db_charset;
    
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=$db_charset", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        // Güvenlik: Detaylı hata mesajı kullanıcıya gösterilmiyor
        error_log("Veritabanı bağlantı hatası: " . $e->getMessage());
        die("Sistem hatası oluştu. Lütfen yöneticiyle iletişime geçin.");
    }
}

// CSRF token fonksiyonu
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Güvenlik fonksiyonları
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect("login.php");
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect("index.php");
    }
}

// Log fonksiyonu
function logAction($action, $table_name = null, $record_id = null, $description = null) {
    if (!isLoggedIn()) return;
    
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO logs (user_id, action, table_name, record_id, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $table_name,
            $record_id,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (PDOException $e) {
        // Güvenlik: Detaylı hata mesajı loglanmıyor
        error_log("Log kayıt hatası - ID: " . ($_SESSION['user_id'] ?? 'unknown'));
    }
}

// Bildirim fonksiyonu
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Tarih formatı
function formatDate($date, $format = 'd.m.Y H:i') {
    return date($format, strtotime($date));
}

// Haftalık limit kontrolü
function getWeeklyReservationCount($user_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM reservations 
            WHERE user_id = ? 
            AND status = 'approved' 
            AND date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            AND date_start <= NOW()
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result['count'];
    } catch (PDOException $e) {
        return 0;
    }
}

function canMakeReservation($user_id) {
    if (isAdmin()) {
        return true;
    }
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT COALESCE(unit.weekly_limit, 5) as weekly_limit, COUNT(r.id) as current_count
            FROM users u
            LEFT JOIN units unit ON u.unit_id = unit.id
            LEFT JOIN reservations r ON u.id = r.user_id 
                AND r.status = 'approved' 
                AND r.date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                AND r.date_start <= NOW()
            WHERE u.id = ?
            GROUP BY u.id, unit.weekly_limit
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        
        if (!$result) return true;
        return (int)$result['current_count'] < (int)$result['weekly_limit'];
    } catch (PDOException $e) {
        return false;
    }
}

// Çakışma kontrolü
function hasTimeConflict($room_id, $date_start, $date_end, $exclude_id = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT COUNT(*) as count 
            FROM reservations 
            WHERE room_id = ? 
            AND status IN ('pending', 'approved')
            AND (
                (date_start < ? AND date_end > ?) OR
                (date_start < ? AND date_end > ?) OR
                (date_start >= ? AND date_end <= ?)
            )
        ";
        $params = [$room_id, $date_end, $date_start, $date_start, $date_end, $date_start, $date_end];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    } catch (PDOException $e) {
        return true; // Hata durumunda çakışma var say
    }
}

// Sadece onaylı rezervasyonlarla çakışmayı kontrol eder
function hasApprovedConflict($room_id, $date_start, $date_end, $exclude_id = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT COUNT(*) as count 
            FROM reservations 
            WHERE room_id = ? 
            AND status = 'approved'
            AND (
                (date_start < ? AND date_end > ?) OR
                (date_start < ? AND date_end > ?) OR
                (date_start >= ? AND date_end <= ?)
            )
        ";
        $params = [$room_id, $date_end, $date_start, $date_start, $date_end, $date_start, $date_end];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    } catch (PDOException $e) {
        return true;
    }
}

// Email gönderim fonksiyonu (basit)
function sendEmail($to, $subject, $message) {
    $headers = "From: noreply@rezervasyon.edu.tr\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Sayfa başlıkları
$page_titles = [
    'index' => 'Ana Sayfa',
    'login' => 'Giriş Yap',
    'register' => 'Kayıt Ol',
    'dashboard' => 'Panel',
    'reservations' => 'Rezervasyonlar',
    'rooms' => 'Salonlar',
    'users' => 'Kullanıcılar',
    'units' => 'Birimler',
    'profile' => 'Profil',
    'settings' => 'Ayarlar'
];

function getPageTitle($page) {
    global $page_titles;
    return $page_titles[$page] ?? 'Rezervasyon Sistemi';
}
?>
