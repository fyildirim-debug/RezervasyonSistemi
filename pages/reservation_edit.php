<?php
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
requireLogin();

// Sayfa başlığı
$page_title = "Rezervasyon Düzenle";

// Rezervasyon ID'sini al
$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$reservation_id) {
    setFlashMessage('error', 'Rezervasyon ID belirtilmedi.');
    redirect('reservation_list.php');
}

include '../header.php';

// POST işlemi - Rezervasyon güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('reservation_edit.php?id=' . $reservation_id);
    }
    
    // Yetki ve durum kontrolü (güvenlik)
    $curStmt = getDB()->prepare("SELECT user_id, status, date_start FROM reservations WHERE id = ?");
    $curStmt->execute([$reservation_id]);
    $current = $curStmt->fetch();
    if (!$current) {
        setFlashMessage('error', 'Rezervasyon bulunamadı.');
        redirect('reservation_list.php');
    }
    if (!isAdmin() && $current['user_id'] != $_SESSION['user_id']) {
        setFlashMessage('error', 'Bu rezervasyonu düzenleme yetkiniz yok.');
        redirect('reservation_list.php');
    }
    if (!isAdmin() && $current['status'] !== 'pending') {
        setFlashMessage('error', 'Onaylı veya bu durumda olan rezervasyonlar düzenlenemez.');
        redirect('reservation_list.php');
    }
    if (strtotime($current['date_start']) < time()) {
        setFlashMessage('error', 'Geçmiş rezervasyonlar düzenlenemez.');
        redirect('reservation_list.php');
    }

    // Form verilerini al
    $room_id = (int)($_POST['room_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_start = $_POST['date_start'] ?? '';
    $date_end = $_POST['date_end'] ?? '';
    
    // Validasyon
    $errors = [];
    if (!$room_id) $errors[] = 'Salon seçiniz.';
    if (empty($title)) $errors[] = 'Rezervasyon başlığı giriniz.';
    if (empty($date_start)) $errors[] = 'Başlangıç tarihi seçiniz.';
    if (empty($date_end)) $errors[] = 'Bitiş tarihi seçiniz.';
    
    if (strtotime($date_start) >= strtotime($date_end)) {
        $errors[] = 'Bitiş tarihi başlangıç tarihinden sonra olmalıdır.';
    }
    
    if (strtotime($date_start) < time()) {
        $errors[] = 'Geçmiş tarih için rezervasyon yapılamaz.';
    }
    
    // Çakışma kontrolü
    $conflict_check = getDB()->prepare("
        SELECT COUNT(*) as count 
        FROM reservations 
        WHERE room_id = ? AND id != ? AND status IN ('pending', 'approved')
        AND ((date_start <= ? AND date_end > ?) OR (date_start < ? AND date_end >= ?))
    ");
    $conflict_check->execute([$room_id, $reservation_id, $date_start, $date_start, $date_end, $date_end]);
    $conflict = $conflict_check->fetch()['count'];
    
    if ($conflict > 0) {
        $errors[] = 'Seçilen tarihlerde bu salon için başka bir rezervasyon bulunmaktadır.';
    }
    
    if (empty($errors)) {
        // Rezervasyonu güncelle
        $update_stmt = getDB()->prepare("
            UPDATE reservations 
            SET room_id = ?, title = ?, description = ?, date_start = ?, date_end = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        if ($update_stmt->execute([$room_id, $title, $description, $date_start, $date_end, $reservation_id])) {
            setFlashMessage('success', 'Rezervasyon başarıyla güncellendi.');
            redirect('reservation_view.php?id=' . $reservation_id);
        } else {
            $errors[] = 'Güncelleme işlemi başarısız oldu.';
        }
    }
    
    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

// Rezervasyon bilgilerini getir
$reservation = null;
if ($reservation_id) {
    $stmt = getDB()->prepare("
        SELECT r.*, u.name as user_name, u.email as user_email, 
               room.name as room_name, room.type as room_type, room.capacity
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        JOIN rooms room ON r.room_id = room.id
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
        setFlashMessage('error', 'Bu rezervasyonu düzenleme yetkiniz yok.');
        redirect('reservation_list.php');
    }
    
    // Durum kontrolü (sayfa erişimi)
    if (isAdmin()) {
        if (!in_array($reservation['status'], ['pending', 'approved'])) {
            setFlashMessage('error', 'Sadece bekleyen veya onaylı rezervasyonlar düzenlenebilir.');
            redirect('reservation_list.php');
        }
    } else {
        if ($reservation['status'] !== 'pending') {
            setFlashMessage('error', 'Onaylı rezervasyonlar düzenlenemez.');
            redirect('reservation_list.php');
        }
    }
    
    // Tarih kontrolü
    if (strtotime($reservation['date_start']) < time()) {
        setFlashMessage('error', 'Geçmiş rezervasyonlar düzenlenemez.');
        redirect('reservation_list.php');
    }
}
?>

<!-- Rezervasyon Düzenleme Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Rezervasyon Düzenle
        </h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="room_id" class="block text-sm font-medium text-gray-700">
                        Salon <span class="text-red-500">*</span>
                    </label>
                    <select id="room_id" name="room_id" required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">Salon seçin</option>
                        <?php
                        $rooms = getAllRooms();
                        foreach ($rooms as $room):
                            if ($room['is_active']):
                        ?>
                                <option value="<?php echo $room['id']; ?>" 
                                        data-capacity="<?php echo $room['capacity']; ?>"
                                        data-type="<?php echo $room['type']; ?>"
                                        data-features="<?php echo htmlspecialchars(json_encode($room['features_array'])); ?>"
                                        <?php echo ($reservation['room_id'] ?? '') == $room['id'] ? 'selected' : ''; ?>>
                                    <?php echo escape($room['name']); ?> (<?php echo $room['capacity']; ?> Kişi)
                                </option>
                        <?php
                            endif;
                        endforeach;
                        ?>
                    </select>
                </div>
                
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700">
                        Rezervasyon Başlığı <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" required
                           value="<?php echo escape($reservation['title'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Örn: Proje Toplantısı">
                </div>
                
                <div>
                    <label for="date_start" class="block text-sm font-medium text-gray-700">
                        Başlangıç Tarihi ve Saati <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" id="date_start" name="date_start" required
                           value="<?php echo date('Y-m-d\TH:i', strtotime($reservation['date_start'] ?? '')); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="date_end" class="block text-sm font-medium text-gray-700">
                        Bitiş Tarihi ve Saati <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" id="date_end" name="date_end" required
                           value="<?php echo date('Y-m-d\TH:i', strtotime($reservation['date_end'] ?? '')); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">
                    Açıklama
                </label>
                <textarea id="description" name="description" rows="3"
                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                          placeholder="Rezervasyon hakkında açıklama..."><?php echo escape($reservation['description'] ?? ''); ?></textarea>
            </div>
            
            <!-- Rezervasyon Bilgileri -->
            <div class="bg-gray-50 border border-gray-200 rounded-md p-4">
                <h4 class="text-sm font-medium text-gray-900 mb-3">Rezervasyon Bilgileri</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="font-medium text-gray-700">Oluşturan:</span>
                        <span class="text-gray-500 ml-2"><?php echo escape($reservation['user_name']); ?></span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">E-posta:</span>
                        <span class="text-gray-500 ml-2"><?php echo escape($reservation['user_email']); ?></span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Durum:</span>
                        <?php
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
                        ?>
                        <span class="ml-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>">
                            <?php echo $status_text[$reservation['status']]; ?>
                        </span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Oluşturulma:</span>
                        <span class="text-gray-500 ml-2"><?php echo formatDate($reservation['created_at'], 'd.m.Y H:i'); ?></span>
                    </div>
                    <?php if ($reservation['approved_by']): ?>
                        <div class="md:col-span-2">
                            <span class="font-medium text-gray-700">Onaylayan:</span>
                            <span class="text-gray-500 ml-2">
                                <?php 
                                $approver = getUser($reservation['approved_by']);
                                echo escape($approver['name'] ?? 'Bilinmiyor');
                                ?> (<?php echo formatDate($reservation['approved_at'], 'd.m.Y H:i'); ?>)
                            </span>
                        </div>
                    <?php endif; ?>
                    <?php if ($reservation['rejection_reason']): ?>
                        <div class="md:col-span-2">
                            <span class="font-medium text-red-700">Red Sebebi:</span>
                            <span class="text-red-600 ml-2"><?php echo escape($reservation['rejection_reason']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Salon Bilgileri -->
            <div id="room-info" class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">
                            Salon Bilgileri
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <div id="room-details"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Çakışma Kontrolü -->
            <div id="conflict-check" class="hidden bg-red-50 border border-red-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-times-circle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">
                            Çakışma Tespit Edildi
                        </h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p id="conflict-message"></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <a href="reservation_list.php" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    İptal
                </a>
                <button type="submit" id="submit-btn" class="px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    Güncelle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roomSelect = document.getElementById('room_id');
    const dateStartInput = document.getElementById('date_start');
    const dateEndInput = document.getElementById('date_end');
    const submitBtn = document.getElementById('submit-btn');
    
    // Minimum tarihi bugün olarak ayarla
    const now = new Date();
    const localDateTime = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    dateStartInput.min = localDateTime;
    dateEndInput.min = localDateTime;
    
    // Salon seçildiğinde bilgileri göster
    roomSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const roomInfo = document.getElementById('room-info');
        const roomDetails = document.getElementById('room-details');
        
        if (this.value) {
            const capacity = selectedOption.dataset.capacity;
            const type = selectedOption.dataset.type;
            const features = JSON.parse(selectedOption.dataset.features || '[]');
            
            const typeLabels = {
                'konferans': 'Konferans',
                'toplanti': 'Toplantı',
                'senato': 'Senato',
                'laboratuvar': 'Laboratuvar',
                'diger': 'Diğer'
            };
            
            let detailsHtml = `
                <p><strong>Tip:</strong> ${typeLabels[type]}</p>
                <p><strong>Kapasite:</strong> ${capacity} Kişi</p>
            `;
            
            if (features.length > 0) {
                detailsHtml += `<p><strong>Özellikler:</strong> ${features.join(', ')}</p>`;
            }
            
            roomDetails.innerHTML = detailsHtml;
            roomInfo.classList.remove('hidden');
        } else {
            roomInfo.classList.add('hidden');
        }
        
        checkConflicts();
    });
    
    // Tarih değiştiğinde çakışmaları kontrol et
    dateStartInput.addEventListener('change', function() {
        // Bitiş tarihini başlangıç tarihinden sonra ayarla
        if (dateEndInput.value && dateEndInput.value <= this.value) {
            const startDate = new Date(this.value);
            startDate.setHours(startDate.getHours() + 1);
            dateEndInput.value = startDate.toISOString().slice(0, 16);
        }
        dateEndInput.min = this.value;
        checkConflicts();
    });
    
    dateEndInput.addEventListener('change', checkConflicts);
    
    // Çakışma kontrolü
    function checkConflicts() {
        const roomId = roomSelect.value;
        const dateStart = dateStartInput.value;
        const dateEnd = dateEndInput.value;
        const conflictCheck = document.getElementById('conflict-check');
        const conflictMessage = document.getElementById('conflict-message');
        
        if (!roomId || !dateStart || !dateEnd) {
            conflictCheck.classList.add('hidden');
            submitBtn.disabled = false;
            return;
        }
        
        // AJAX ile çakışma kontrolü (mevcut rezervasyon hariç)
        const formData = new FormData();
        formData.append('room_id', roomId);
        formData.append('date_start', dateStart);
        formData.append('date_end', dateEnd);
        formData.append('exclude_id', '<?php echo $reservation_id; ?>');
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
        
        fetch('../ajax/check_conflict.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.conflict) {
                conflictMessage.textContent = data.message;
                conflictCheck.classList.remove('hidden');
                submitBtn.disabled = true;
            } else {
                conflictCheck.classList.add('hidden');
                submitBtn.disabled = false;
            }
        })
        .catch(() => {
            // Hata durumunda sessizce devam et - güvenlik için log yapılmıyor
            conflictCheck.classList.add('hidden');
            submitBtn.disabled = false;
        });
    }
    
    // Form validasyonu
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const dateStart = new Date(dateStartInput.value);
        const dateEnd = new Date(dateEndInput.value);
        const now = new Date();
        
        if (dateStart < now) {
            e.preventDefault();
            showNotification('Geçmiş tarih için rezervasyon yapılamaz.', 'error');
            return;
        }
        
        if (dateStart >= dateEnd) {
            e.preventDefault();
            showNotification('Bitiş tarihi başlangıç tarihinden sonra olmalıdır.', 'error');
            return;
        }
    });
    
    // Sayfa yüklendiğinde mevcut salon bilgilerini göster
    if (roomSelect.value) {
        roomSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php include '../footer.php'; ?>
