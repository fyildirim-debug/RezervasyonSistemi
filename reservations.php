<?php
// Rezervasyon sayfalarını yönlendir
require_once 'config.php';
require_once 'functions.php';

// Session kontrolü
session_start();
requireLogin();

// İşlem parametrelerini al
$action = $_GET['action'] ?? 'list';
$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Sayfa yönlendirmesi
switch ($action) {
    case 'add':
        header('Location: pages/reservation_add.php');
        exit();
        
    case 'edit':
        if ($reservation_id) {
            header('Location: pages/reservation_edit.php?id=' . $reservation_id);
        } else {
            setFlashMessage('error', 'Rezervasyon ID belirtilmedi.');
            header('Location: pages/reservation_list.php');
        }
        exit();
        
    case 'view':
        if ($reservation_id) {
            header('Location: pages/reservation_view.php?id=' . $reservation_id);
        } else {
            setFlashMessage('error', 'Rezervasyon ID belirtilmedi.');
            header('Location: pages/reservation_list.php');
        }
        exit();

    // POST işlemleri: liste sayfası butonları için
    case 'cancel':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: pages/reservation_list.php'); exit(); }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) { setFlashMessage('error', 'Güvenlik doğrulaması başarısız.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!$reservation_id) { setFlashMessage('error', 'Rezervasyon ID belirtilmedi.'); header('Location: pages/reservation_list.php'); exit(); }
        
        $stmt = getDB()->prepare("SELECT user_id, status, date_start FROM reservations WHERE id = ?");
        $stmt->execute([$reservation_id]);
        $res = $stmt->fetch();
        if (!$res) { setFlashMessage('error', 'Rezervasyon bulunamadı.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!isAdmin() && $res['user_id'] != $_SESSION['user_id']) { setFlashMessage('error', 'Bu rezervasyonu iptal etme yetkiniz yok.'); header('Location: pages/reservation_list.php'); exit(); }
        if ($res['status'] === 'cancelled') { setFlashMessage('error', 'Rezervasyon zaten iptal edilmiş.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!isAdmin()) {
            if ($res['status'] !== 'pending') { setFlashMessage('error', 'Onaylı rezervasyonlar iptal edilemez.'); header('Location: pages/reservation_list.php'); exit(); }
            if (strtotime($res['date_start']) < time()) { setFlashMessage('error', 'Geçmiş rezervasyonlar iptal edilemez.'); header('Location: pages/reservation_list.php'); exit(); }
        }
        $upd = getDB()->prepare("UPDATE reservations SET status='cancelled', updated_at = NOW() WHERE id = ?");
        if ($upd->execute([$reservation_id])) { setFlashMessage('success', 'Rezervasyon iptal edildi.'); logAction('reservation_cancelled', 'reservations', $reservation_id, 'Liste üzerinden iptal'); }
        else { setFlashMessage('error', 'İptal işlemi başarısız oldu.'); }
        header('Location: pages/reservation_list.php');
        exit();

    case 'approve':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: pages/reservation_list.php'); exit(); }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) { setFlashMessage('error', 'Güvenlik doğrulaması başarısız.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!isAdmin()) { setFlashMessage('error', 'Bu işlem için yetkiniz yok.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!$reservation_id) { setFlashMessage('error', 'Rezervasyon ID belirtilmedi.'); header('Location: pages/reservation_list.php'); exit(); }
        $info = getDB()->prepare("SELECT room_id, date_start, date_end, status FROM reservations WHERE id = ?");
        $info->execute([$reservation_id]);
        $r = $info->fetch();
        if (!$r) { setFlashMessage('error', 'Rezervasyon bulunamadı.'); header('Location: pages/reservation_list.php'); exit(); }
        if ($r['status'] !== 'pending') { setFlashMessage('error', 'Sadece bekleyen rezervasyonlar onaylanabilir.'); header('Location: pages/reservation_list.php'); exit(); }
        if (hasApprovedConflict($r['room_id'], $r['date_start'], $r['date_end'], $reservation_id)) { setFlashMessage('error', 'Aynı saatlerde onaylı bir rezervasyon var. Onaylanamaz.'); header('Location: pages/reservation_list.php'); exit(); }
        $ok = getDB()->prepare("UPDATE reservations SET status='approved', approved_by = ?, approved_at = NOW(), updated_at = NOW() WHERE id = ? AND status='pending'");
        if ($ok->execute([$_SESSION['user_id'], $reservation_id])) { setFlashMessage('success', 'Rezervasyon onaylandı.'); logAction('reservation_approved', 'reservations', $reservation_id, 'Liste üzerinden onay'); }
        else { setFlashMessage('error', 'Onay işlemi başarısız oldu.'); }
        header('Location: pages/reservation_list.php');
        exit();

    case 'reject':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: pages/reservation_list.php'); exit(); }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) { setFlashMessage('error', 'Güvenlik doğrulaması başarısız.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!isAdmin()) { setFlashMessage('error', 'Bu işlem için yetkiniz yok.'); header('Location: pages/reservation_list.php'); exit(); }
        if (!$reservation_id) { setFlashMessage('error', 'Rezervasyon ID belirtilmedi.'); header('Location: pages/reservation_list.php'); exit(); }
        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') { setFlashMessage('error', 'Red sebebi belirtilmelidir.'); header('Location: pages/reservation_list.php'); exit(); }
        $rej = getDB()->prepare("UPDATE reservations SET status='rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ?, updated_at = NOW() WHERE id = ? AND status='pending'");
        if ($rej->execute([$_SESSION['user_id'], $reason, $reservation_id])) { setFlashMessage('success', 'Rezervasyon reddedildi.'); logAction('reservation_rejected', 'reservations', $reservation_id, 'Liste üzerinden red'); }
        else { setFlashMessage('error', 'Reddetme işlemi başarısız oldu.'); }
        header('Location: pages/reservation_list.php');
        exit();
        
    case 'list':
    default:
        header('Location: pages/reservation_list.php');
        exit();
}
?>
