<?php
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
requireLogin();

// POST: Rezervasyon oluşturma
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
        redirect('reservation_add.php');
    }

    $room_id = (int)($_POST['room_id'] ?? 0);
    $title = cleanInput($_POST['title'] ?? '');
    $description = cleanInput($_POST['description'] ?? '');
    $date_start_raw = $_POST['date_start'] ?? '';
    $date_end_raw = $_POST['date_end'] ?? '';

    // datetime-local formatını dönüştür
    $normalize = function($v) {
        $v = trim($v);
        if ($v === '') return '';
        $v = str_replace('T', ' ', $v);
        if (strlen($v) === 16) { // YYYY-MM-DD HH:MM
            $v .= ':00';
        }
        return $v;
    };

    $date_start = $normalize($date_start_raw);
    $date_end = $normalize($date_end_raw);

    // Sunucu tarafı doğrulamaları
    if (!$room_id || !$title || !$date_start || !$date_end) {
        setFlashMessage('error', 'Zorunlu alanları doldurunuz.');
        redirect('reservation_add.php');
    }

    if (strtotime($date_end) <= strtotime($date_start)) {
        setFlashMessage('error', 'Bitiş tarihi başlangıç tarihinden sonra olmalıdır.');
        redirect('reservation_add.php');
    }

    if (strtotime($date_start) < time()) {
        setFlashMessage('error', 'Geçmiş tarih için rezervasyon yapılamaz.');
        redirect('reservation_add.php');
    }

    $result = createReservation($_SESSION['user_id'], $room_id, $title, $description, $date_start, $date_end);
    if (!empty($result['success'])) {
        setFlashMessage('success', 'Rezervasyon talebiniz oluşturuldu. Onay bekliyor.');
        redirect('reservation_list.php');
    } else {
        setFlashMessage('error', $result['message'] ?? 'Rezervasyon oluşturulamadı.');
        redirect('reservation_add.php');
    }
}

// Sayfa başlığı
$page_title = "Yeni Rezervasyon";
include '../header.php';
?>

<!-- Rezervasyon Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Yeni Rezervasyon Oluştur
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
                                        data-features="<?php echo htmlspecialchars(json_encode($room['features_array'])); ?>">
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
                           value="<?php echo escape($_GET['title'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Örn: Proje Toplantısı">
                </div>
                
                <div>
                    <label for="date_start" class="block text-sm font-medium text-gray-700">
                        Başlangıç Tarihi ve Saati <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" id="date_start" name="date_start" required
                           value="<?php echo escape($_GET['date_start'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="date_end" class="block text-sm font-medium text-gray-700">
                        Bitiş Tarihi ve Saati <span class="text-red-500">*</span>
                    </label>
                    <input type="datetime-local" id="date_end" name="date_end" required
                           value="<?php echo escape($_GET['date_end'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">
                    Açıklama
                </label>
                <textarea id="description" name="description" rows="3"
                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                          placeholder="Rezervasyon hakkında açıklama..."><?php echo escape($_GET['description'] ?? ''); ?></textarea>
            </div>
            
            <!-- Salon Bilgileri -->
            <div id="room-info" class="hidden bg-blue-50 border border-blue-200 rounded-md p-4">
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
            
            <!-- Haftalık Limit Bilgisi -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-yellow-800">
                            Haftalık Limit
                        </h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p>Biriminizin haftalık rezervasyon limiti: <strong><?php 
                                $user = getUser($_SESSION['user_id']);
                                $unit = getUnit($user['unit_id']);
                                echo $unit['weekly_limit'] ?? 5; 
                            ?></strong></p>
                            <p>Bu haftaki kullanımınız: <strong><?php echo getWeeklyReservationCount($_SESSION['user_id']); ?></strong></p>
                            <p class="mt-1">Limiti dolduğunuzda yeni rezervasyon yapamazsınız.</p>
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
                    <i class="fas fa-calendar-plus mr-2"></i>
                    Rezervasyon Oluştur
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
    const IS_ADMIN = <?php echo isAdmin() ? 'true' : 'false'; ?>;
    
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
        
        // AJAX ile çakışma kontrolü
        const formData = new FormData();
        formData.append('room_id', roomId);
        formData.append('date_start', dateStart);
        formData.append('date_end', dateEnd);
        formData.append('exclude_id', '');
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
        
        // Haftalık limit kontrolü (Admin için atla)
        if (!IS_ADMIN) {
            const weeklyLimit = <?php echo $unit['weekly_limit'] ?? 5; ?>;
            const currentUsage = <?php echo getWeeklyReservationCount($_SESSION['user_id']); ?>;
            if (currentUsage >= weeklyLimit) {
                e.preventDefault();
                showNotification('Haftalık rezervasyon limitinizi doldurdunuz.', 'error');
                return;
            }
        }
    });
});
</script>

<?php include '../footer.php'; ?>
