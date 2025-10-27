<?php
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
requireLogin();

// Sayfa başlığı
$page_title = "Rezervasyon Detayı";

// Rezervasyon ID'sini al ve doğrula
$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : null);
if (!$reservation_id) {
    setFlashMessage('error', 'Rezervasyon ID belirtilmedi.');
    redirect('reservation_list.php');
}

include '../header.php';

// POST işlemi - Rezervasyon işlemleri (onay, reddet, iptal)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('reservation_view.php?id=' . $reservation_id);
    }
    
    $action = $_POST['action'] ?? '';
    $rejection_reason = trim($_POST['rejection_reason'] ?? '');
    
    switch ($action) {
        case 'approve':
            // Sadece admin onaylayabilir
            if (!isAdmin()) {
                setFlashMessage('error', 'Bu işlem için yetkiniz yok.');
                break;
            }
            // Onay öncesi: aynı salonda aynı zaman aralığında onaylı çakışma var mı?
            $info_stmt = getDB()->prepare("SELECT room_id, date_start, date_end FROM reservations WHERE id = ?");
            $info_stmt->execute([$reservation_id]);
            $res_info = $info_stmt->fetch();
            if (!$res_info) {
                setFlashMessage('error', 'Rezervasyon bulunamadı.');
                break;
            }
            if (hasApprovedConflict($res_info['room_id'], $res_info['date_start'], $res_info['date_end'], $reservation_id)) {
                setFlashMessage('error', 'Bu saatlerde aynı salonda ONAYLI bir rezervasyon mevcut. Onaylanamaz.');
                break;
            }
            
            $approve_stmt = getDB()->prepare("
                UPDATE reservations 
                SET status = 'approved', approved_by = ?, approved_at = NOW(), updated_at = NOW()
                WHERE id = ? AND status = 'pending'
            ");
            
            if ($approve_stmt->execute([$_SESSION['user_id'], $reservation_id])) {
                setFlashMessage('success', 'Rezervasyon başarıyla onaylandı.');
                
                // Log kaydı
                logAction('reservation_approved', 'reservations', $reservation_id, "Rezervasyon onaylandı");
            } else {
                setFlashMessage('error', 'Onaylama işlemi başarısız oldu.');
            }
            break;
            
        case 'reject':
            // Sadece admin reddedebilir
            if (!isAdmin()) {
                setFlashMessage('error', 'Bu işlem için yetkiniz yok.');
                break;
            }
            
            if (empty($rejection_reason)) {
                setFlashMessage('error', 'Red sebebini belirtmelisiniz.');
                break;
            }
            
            $reject_stmt = getDB()->prepare("
                UPDATE reservations 
                SET status = 'rejected', approved_by = ?, approved_at = NOW(), 
                    rejection_reason = ?, updated_at = NOW()
                WHERE id = ? AND status = 'pending'
            ");
            
            if ($reject_stmt->execute([$_SESSION['user_id'], $rejection_reason, $reservation_id])) {
                setFlashMessage('success', 'Rezervasyon reddedildi.');
                
                // Log kaydı
                logAction('reservation_rejected', 'reservations', $reservation_id, "Sebep: {$rejection_reason}");
            } else {
                setFlashMessage('error', 'Reddetme işlemi başarısız oldu.');
            }
            break;
            
        case 'cancel':
            // Admin veya rezervasyon sahibi iptal edebilir
            $cancel_stmt = getDB()->prepare("
                SELECT user_id, status, date_start FROM reservations WHERE id = ?
            ");
            $cancel_stmt->execute([$reservation_id]);
            $res_to_cancel = $cancel_stmt->fetch();
            
            if (!$res_to_cancel) {
                setFlashMessage('error', 'Rezervasyon bulunamadı.');
                break;
            }
            
            if (!isAdmin() && $res_to_cancel['user_id'] != $_SESSION['user_id']) {
                setFlashMessage('error', 'Bu rezervasyonu iptal etme yetkiniz yok.');
                break;
            }
            
            if ($res_to_cancel['status'] === 'cancelled') {
                setFlashMessage('error', 'Rezervasyon zaten iptal edilmiş.');
                break;
            }
            
            // Geçmiş rezervasyonları iptal etme (sadece admin)
            if (!isAdmin() && strtotime($res_to_cancel['date_start']) < time()) {
                setFlashMessage('error', 'Geçmiş rezervasyonlar iptal edilemez.');
                break;
            }
            
            $cancel_update_stmt = getDB()->prepare("
                UPDATE reservations 
                SET status = 'cancelled', updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($cancel_update_stmt->execute([$reservation_id])) {
                setFlashMessage('success', 'Rezervasyon başarıyla iptal edildi.');
                
                // Log kaydı
                logAction('reservation_cancelled', 'reservations', $reservation_id, "Rezervasyon iptal edildi");
            } else {
                setFlashMessage('error', 'İptal işlemi başarısız oldu.');
            }
            break;
            
        default:
            setFlashMessage('error', 'Geçersiz işlem.');
            break;
    }
    
    // İşlem sonrası aynı sayfaya yönlendir
    redirect('reservation_view.php?id=' . $reservation_id);
}

// Rezervasyon detayını getir
$stmt = getDB()->prepare("
    SELECT r.*, u.name as user_name, u.email as user_email, u.unit_id,
           unit.name as unit_name,
           room.name as room_name, room.type as room_type, room.capacity, room.location,
           creator.name as created_by_name,
           approver.name as approved_by_name
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN units unit ON u.unit_id = unit.id
    JOIN rooms room ON r.room_id = room.id
    LEFT JOIN users creator ON r.user_id = creator.id
    LEFT JOIN users approver ON r.approved_by = approver.id
    WHERE r.id = ?
");
$stmt->execute([$reservation_id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    setFlashMessage('error', 'Rezervasyon bulunamadı.');
    redirect('reservation_list.php');
}

// Yetki kontrolü
if (!isAdmin() && $reservation['user_id'] != $_SESSION['user_id']) {
    setFlashMessage('error', 'Bu rezervasyonu görüntüleme yetkiniz yok.');
    redirect('reservation_list.php');
}

$status_colors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'approved' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

$status_text = [
    'pending' => 'Bekliyor',
    'approved' => 'Onaylı',
    'rejected' => 'Reddedildi',
    'cancelled' => 'İptal Edildi'
];

$type_labels = [
    'konferans' => 'Konferans',
    'toplanti' => 'Toplantı',
    'senato' => 'Senato',
    'laboratuvar' => 'Laboratuvar',
    'sinif' => 'Derslik',
    'workshop' => 'Workshop',
    'diger' => 'Diğer'
];

$can_edit = (
    isAdmin()
        ? in_array($reservation['status'], ['pending', 'approved'])
        : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] === 'pending')
) && strtotime($reservation['date_start']) > time();

$can_cancel = isAdmin()
    ? $reservation['status'] !== 'cancelled'
    : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] !== 'approved' && $reservation['status'] !== 'cancelled');

$can_approve = isAdmin() && $reservation['status'] === 'pending';
$can_reject = isAdmin() && $reservation['status'] === 'pending';
?>

<!-- Rezervasyon Detayları -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Rezervasyon Detayları
            </h3>
            <div class="flex items-center space-x-2">
                <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>">
                    <?php echo $status_text[$reservation['status']]; ?>
                </span>
            </div>
        </div>
        
        <!-- Ana Bilgiler -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Rezervasyon Başlığı</label>
                    <p class="mt-1 text-sm text-gray-900"><?php echo escape($reservation['title']); ?></p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Açıklama</label>
                    <p class="mt-1 text-sm text-gray-900">
                        <?php echo $reservation['description'] ? escape($reservation['description']) : '<span class="text-gray-400">Açıklama yok</span>'; ?>
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Salon</label>
                    <div class="mt-1">
                        <p class="text-sm text-gray-900"><?php echo escape($reservation['room_name']); ?></p>
                        <p class="text-xs text-gray-500">
                            <?php echo $type_labels[$reservation['room_type']]; ?> • 
                            <?php echo $reservation['capacity']; ?> Kişi
                            <?php if ($reservation['location']): ?>
                                • <?php echo escape($reservation['location']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tarih ve Saat</label>
                    <div class="mt-1">
                        <p class="text-sm text-gray-900">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            <?php echo formatDate($reservation['date_start'], 'd.m.Y'); ?>
                        </p>
                        <p class="text-sm text-gray-900">
                            <i class="fas fa-clock mr-1"></i>
                            <?php echo formatDate($reservation['date_start'], 'H:i'); ?> - 
                            <?php echo formatDate($reservation['date_end'], 'H:i'); ?>
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            Süre: <?php echo (strtotime($reservation['date_end']) - strtotime($reservation['date_start'])) / 3600; ?> saat
                        </p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Kullanıcı Bilgileri</label>
                    <div class="mt-1">
                        <p class="text-sm text-gray-900"><?php echo escape($reservation['user_name']); ?></p>
                        <p class="text-xs text-gray-500"><?php echo escape($reservation['user_email']); ?></p>
                        <p class="text-xs text-gray-500"><?php echo escape($reservation['unit_name']); ?></p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Oluşturulma</label>
                    <p class="mt-1 text-sm text-gray-900">
                        <?php echo formatDate($reservation['created_at'], 'd.m.Y H:i'); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- İşlem Bilgileri -->
        <?php if ($reservation['approved_by'] || $reservation['rejection_reason']): ?>
            <div class="border-t border-gray-200 pt-6 mb-6">
                <h4 class="text-sm font-medium text-gray-900 mb-4">İşlem Bilgileri</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php if ($reservation['approved_by']): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                <?php echo $reservation['status'] === 'approved' ? 'Onaylayan' : 'İşlem Yapan'; ?>
                            </label>
                            <p class="mt-1 text-sm text-gray-900">
                                <?php echo escape($reservation['approved_by_name']); ?>
                            </p>
                            <p class="text-xs text-gray-500">
                                <?php echo formatDate($reservation['approved_at'], 'd.m.Y H:i'); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($reservation['rejection_reason']): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Red Sebebi</label>
                            <p class="mt-1 text-sm text-red-600">
                                <?php echo escape($reservation['rejection_reason']); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- İşlemler -->
        <div class="border-t border-gray-200 pt-6">
            <div class="flex flex-wrap gap-2">
                <?php if ($can_edit): ?>
                    <a href="reservation_edit.php?id=<?php echo $reservation['id']; ?>" 
                       class="inline-flex items-center px-3 py-2 border border-yellow-300 text-sm font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100 transition">
                        <i class="fas fa-edit mr-1"></i>
                        Düzenle
                    </a>
                <?php endif; ?>
                
                <?php if ($can_cancel): ?>
                    <button onclick="cancelReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" 
                            class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-red-50 hover:bg-red-100 transition">
                        <i class="fas fa-times mr-1"></i>
                        İptal Et
                    </button>
                <?php endif; ?>
                
                <?php if ($can_approve): ?>
                    <button onclick="approveReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" 
                            class="inline-flex items-center px-3 py-2 border border-green-300 text-sm font-medium rounded-md text-green-700 bg-green-50 hover:bg-green-100 transition">
                        <i class="fas fa-check mr-1"></i>
                        Onayla
                    </button>
                <?php endif; ?>
                
                <?php if ($can_reject): ?>
                    <button onclick="rejectReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" 
                            class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-red-50 hover:bg-red-100 transition">
                        <i class="fas fa-ban mr-1"></i>
                        Reddet
                    </button>
                <?php endif; ?>
                
                <a href="reservation_list.php" 
                   class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Listeye Dön
                </a>
            </div>
        </div>
    </div>
</div>

<!-- İlgili Rezervasyonlar -->
<?php if (isAdmin()): ?>
    <div class="bg-white shadow rounded-lg mt-6">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Kullanıcının Diğer Rezervasyonları
            </h3>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Başlık
                            </th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Salon
                            </th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tarih
                            </th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Durum
                            </th>
                            <th class="relative px-4 py-2">
                                <span class="sr-only">İşlem</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php
                        $stmt = getDB()->prepare("
                            SELECT r.*, room.name as room_name 
                            FROM reservations r
                            JOIN rooms room ON r.room_id = room.id
                            WHERE r.user_id = ? AND r.id != ?
                            ORDER BY r.date_start DESC
                            LIMIT 5
                        ");
                        $stmt->execute([$reservation['user_id'], $reservation['id']]);
                        $other_reservations = $stmt->fetchAll();
                        
                        if (!empty($other_reservations)):
                            foreach ($other_reservations as $other):
                        ?>
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo escape($other['title']); ?>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo escape($other['room_name']); ?>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo formatDate($other['date_start'], 'd.m.Y H:i'); ?>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$other['status']]; ?>">
                                            <?php echo $status_text[$other['status']]; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="reservation_view.php?id=<?php echo $other['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                        <?php
                            endforeach;
                        else:
                        ?>
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-center text-sm text-gray-500">
                                    Bu kullanıcının başka rezervasyonu bulunmamaktadır.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
// Rezervasyon iptal
function cancelReservation(reservationId, reservationTitle) {
    showConfirmModal(
        'Rezervasyonu İptal Et',
        `"${reservationTitle}" rezervasyonunu iptal etmek istediğinizden emin misiniz?`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reservation_view.php?id=' + reservationId;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo generateCSRFToken(); ?>';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = reservationId;

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'cancel';
            
            form.appendChild(csrfInput);
            form.appendChild(idInput);
            form.appendChild(actionInput);
            document.body.appendChild(form);
            form.submit();
        }
    );
}

// Rezervasyon onayla (sadece admin)
function approveReservation(reservationId, reservationTitle) {
    showConfirmModal(
        'Rezervasyonu Onayla',
        `"${reservationTitle}" rezervasyonunu onaylamak istediğinizden emin misiniz?`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reservation_view.php?id=' + reservationId;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo generateCSRFToken(); ?>';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = reservationId;

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'approve';
            
            form.appendChild(csrfInput);
            form.appendChild(idInput);
            form.appendChild(actionInput);
            document.body.appendChild(form);
            form.submit();
        }
    );
}

// Rezervasyon reddet (sadece admin)
function rejectReservation(reservationId, reservationTitle) {
    const submitWithReason = function(reason) {
        if (!reason || !reason.trim()) {
            showNotification('Red sebebi girmelisiniz.', 'error');
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'reservation_view.php?id=' + reservationId;

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = '<?php echo generateCSRFToken(); ?>';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = reservationId;

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'reject';

        const reasonInput = document.createElement('input');
        reasonInput.type = 'hidden';
        reasonInput.name = 'rejection_reason';
        reasonInput.value = reason.trim();

        form.appendChild(csrfInput);
        form.appendChild(idInput);
        form.appendChild(actionInput);
        form.appendChild(reasonInput);
        document.body.appendChild(form);
        form.submit();
    };

    if (typeof showPromptModal === 'function') {
        showPromptModal(
            'Rezervasyonu Reddet',
            `"${reservationTitle}" rezervasyonunu reddetme sebebini belirtin:`,
            function(reason) { submitWithReason(reason); }
        );
    } else {
        const reason = window.prompt(`"${reservationTitle}" rezervasyonunu reddetme sebebini belirtin:`);
        if (reason === null) { return; }
        submitWithReason(reason);
    }
  }
</script>

<?php include '../footer.php'; ?>
