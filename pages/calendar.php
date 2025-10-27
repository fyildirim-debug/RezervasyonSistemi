<?php
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
requireLogin();

// Sayfa başlığı
$page_title = "Takvim";
include '../header.php';

// Tarih parametreleri
$current_date = $_GET['date'] ?? date('Y-m-d');
$current_month = date('Y-m', strtotime($current_date));
$prev_month = date('Y-m', strtotime($current_month . ' -1 month'));
$next_month = date('Y-m', strtotime($current_month . ' +1 month'));

// Salonları getir
$rooms = getAllRooms();
$selected_room = $_GET['room'] ?? '';

// Rezervasyonları getir
$reservations = [];
try {
    $pdo = getDB();
    $sql = "
        SELECT r.*, room.name as room_name, room.type as room_type, 
               u.name as user_name, u.unit_id, unit.name as unit_name
        FROM reservations r
        JOIN rooms room ON r.room_id = room.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN units unit ON u.unit_id = unit.id
        WHERE r.status IN ('approved', 'pending')
        AND (DATE(r.date_start) LIKE ? OR DATE(r.date_end) LIKE ?)
    ";
    
    $params = ["$current_month-%", "$current_month-%"];
    if ($selected_room) {
        $sql .= " AND r.room_id = ?";
        $params[] = $selected_room;
    }
    
    $sql .= " ORDER BY r.date_start";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    // Hata durumunda sessizce geç
}

// Takvim günlerini oluştur
$calendar_days = [];
$first_day = date('Y-m-01', strtotime($current_month));
$last_day = date('Y-m-t', strtotime($current_month));
$start_day = date('N', strtotime($first_day)); // 1 (Pazartesi) - 7 (Pazar)
$total_days = date('t', strtotime($current_month));

// Önceki aydan günler ekle
if ($start_day > 1) {
    $prev_month_days = date('t', strtotime($prev_month));
    for ($i = $start_day - 1; $i >= 1; $i--) {
        $calendar_days[] = [
            'date' => date('Y-m-d', strtotime($prev_month . '-' . ($prev_month_days - $i + 1))),
            'current_month' => false,
            'day' => $prev_month_days - $i + 1
        ];
    }
}

// Mevcut ay günleri
for ($day = 1; $day <= $total_days; $day++) {
    $calendar_days[] = [
        'date' => date('Y-m-d', strtotime($current_month . '-' . $day)),
        'current_month' => true,
        'day' => $day
    ];
}

// Sonraki aydan günler ekle
$remaining_days = 42 - count($calendar_days); // 6 hafta x 7 gün
for ($day = 1; $day <= $remaining_days; $day++) {
    $calendar_days[] = [
        'date' => date('Y-m-d', strtotime($next_month . '-' . $day)),
        'current_month' => false,
        'day' => $day
    ];
}

// Rezervasyonları tarihe göre grupla
$reservations_by_date = [];
foreach ($reservations as $reservation) {
    $start_date = date('Y-m-d', strtotime($reservation['date_start']));
    $end_date = date('Y-m-d', strtotime($reservation['date_end']));
    
    // Tüm gün aralığını ekle
    $current = $start_date;
    while ($current <= $end_date) {
        $reservations_by_date[$current][] = $reservation;
        $current = date('Y-m-d', strtotime($current . ' +1 day'));
    }
}

// Durum renkleri
$status_colors = [
    'approved' => 'bg-green-100 text-green-800 border-green-200',
    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
    'rejected' => 'bg-red-100 text-red-800 border-red-200',
    'cancelled' => 'bg-gray-100 text-gray-800 border-gray-200'
];

$status_icons = [
    'approved' => 'fas fa-check-circle',
    'pending' => 'fas fa-clock',
    'rejected' => 'fas fa-times-circle',
    'cancelled' => 'fas fa-ban'
];
?>

<!-- Takvim -->
<div class="bg-white shadow-xl rounded-lg lg:rounded-xl overflow-hidden">
    <!-- Başlık ve Kontroller -->
    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-4 lg:px-6 py-3 lg:py-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-alt text-white text-xl lg:text-2xl"></i>
                </div>
                <div class="ml-3 lg:ml-4">
                    <h3 class="text-base lg:text-lg font-medium text-white">Takvim</h3>
                    <p class="text-indigo-100 text-xs lg:text-sm"><?php echo formatDate($current_month, 'F Y'); ?></p>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-3">
                <!-- Salon Filtresi -->
                <select id="room-filter" onchange="filterCalendar()" 
                        class="w-full sm:w-auto bg-white bg-opacity-20 text-white border border-white border-opacity-30 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50">
                    <option value="">Tüm Salonlar</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['id']; ?>" <?php echo $selected_room == $room['id'] ? 'selected' : ''; ?>>
                            <?php echo escape($room['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <!-- Navigasyon -->
                <div class="flex items-center space-x-2">
                    <button onclick="navigateMonth('<?php echo $prev_month; ?>')" 
                            class="bg-white bg-opacity-20 text-white p-2 rounded-md hover:bg-opacity-30 transition">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button onclick="navigateMonth('<?php echo date('Y-m'); ?>')" 
                            class="bg-white bg-opacity-20 text-white px-3 py-2 rounded-md text-xs sm:text-sm hover:bg-opacity-30 transition whitespace-nowrap">
                        Bugün
                    </button>
                    <button onclick="navigateMonth('<?php echo $next_month; ?>')" 
                            class="bg-white bg-opacity-20 text-white p-2 rounded-md hover:bg-opacity-30 transition">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- İstatistikler -->
    <div class="px-4 lg:px-6 py-3 lg:py-4 bg-indigo-50 border-b border-indigo-100">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 lg:gap-4">
            <div class="text-center">
                <div class="text-base lg:text-lg font-bold text-indigo-600">
                    <?php echo count(array_filter($reservations, fn($r) => $r['status'] === 'approved')); ?>
                </div>
                <div class="text-xs text-gray-600">Onaylı</div>
            </div>
            <div class="text-center">
                <div class="text-base lg:text-lg font-bold text-yellow-600">
                    <?php echo count(array_filter($reservations, fn($r) => $r['status'] === 'pending')); ?>
                </div>
                <div class="text-xs text-gray-600">Bekleyen</div>
            </div>
            <div class="text-center">
                <div class="text-base lg:text-lg font-bold text-green-600">
                    <?php echo count($rooms); ?>
                </div>
                <div class="text-xs text-gray-600">Toplam Salon</div>
            </div>
            <div class="text-center">
                <div class="text-base lg:text-lg font-bold text-purple-600">
                    <?php echo count($reservations); ?>
                </div>
                <div class="text-xs text-gray-600">Bu Ay</div>
            </div>
        </div>
    </div>
    
    <!-- Takvim Grid -->
    <div class="p-3 lg:p-6">
        <!-- Hafta Günleri -->
        <div class="grid grid-cols-7 gap-px bg-gray-200 rounded-t-lg overflow-hidden">
            <?php 
            $week_days = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
            foreach ($week_days as $day): 
            ?>
                <div class="bg-gray-50 px-1 lg:px-3 py-2 text-center text-xs font-medium text-gray-700">
                    <span class="hidden sm:inline"><?php echo $day; ?></span>
                    <span class="sm:hidden"><?php echo substr($day, 0, 1); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Takvim Günleri -->
        <div class="grid grid-cols-7 gap-px bg-gray-200">
            <?php foreach ($calendar_days as $day_index => $day): 
                $is_today = $day['date'] === date('Y-m-d');
                $day_reservations = $reservations_by_date[$day['date']] ?? [];
                $is_past = $day['date'] < date('Y-m-d');
            ?>
                <div class="bg-white min-h-16 lg:min-h-24 p-1 lg:p-2 <?php echo $is_today ? 'ring-2 ring-indigo-500' : ''; ?> <?php echo !$day['current_month'] ? 'bg-gray-50' : ''; ?> <?php echo $is_past ? 'opacity-60' : ''; ?> hover:bg-gray-50 transition cursor-pointer"
                     onclick="showDayDetails('<?php echo $day['date']; ?>')">
                    <!-- Gün Numarası -->
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs lg:text-sm font-medium <?php echo $is_today ? 'text-indigo-600' : ($day['current_month'] ? 'text-gray-900' : 'text-gray-400'); ?>">
                            <?php echo $day['day']; ?>
                        </span>
                        <?php if ($is_today): ?>
                            <span class="text-xs bg-indigo-100 text-indigo-800 px-1 py-0.5 rounded-full hidden sm:inline">Bugün</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Rezervasyonlar -->
                    <div class="space-y-1">
                        <?php 
                        $display_count = 0;
                        foreach ($day_reservations as $reservation):
                            if ($display_count >= 2) break;
                            $display_count++;
                        ?>
                            <div class="text-xs p-0.5 lg:p-1 rounded <?php echo $status_colors[$reservation['status']]; ?> truncate hidden sm:block"
                                 title="<?php echo escape($reservation['title']); ?> - <?php echo escape($reservation['room_name']); ?>">
                                <i class="<?php echo $status_icons[$reservation['status']]; ?> mr-1"></i>
                                <?php echo escape($reservation['room_name']); ?>
                            </div>
                            <div class="text-xs p-0.5 rounded <?php echo $status_colors[$reservation['status']]; ?> sm:hidden"
                                 title="<?php echo escape($reservation['title']); ?> - <?php echo escape($reservation['room_name']); ?>">
                                <i class="<?php echo $status_icons[$reservation['status']]; ?>"></i>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (count($day_reservations) > 2): ?>
                            <div class="text-xs text-gray-500 text-center hidden sm:block">
                                +<?php echo count($day_reservations) - 2; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Gün Detay Modalı -->
<div id="dayModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen px-2 sm:px-4">
        <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] sm:max-h-[80vh] overflow-hidden">
            <div class="px-4 lg:px-6 py-3 lg:py-4 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-base lg:text-lg font-medium text-gray-900">
                    <i class="fas fa-calendar-day mr-2"></i>
                    <span id="modalDate"></span> Rezervasyonları
                </h3>
                <button onclick="closeDayModal()" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <div class="px-4 lg:px-6 py-4 overflow-y-auto max-h-[70vh] sm:max-h-[60vh]">
                <div id="modalContent" class="space-y-3">
                    <!-- Dinamik içerik -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function navigateMonth(month) {
    const url = new URL(window.location);
    url.searchParams.set('date', month);
    window.location.href = url.toString();
}

function filterCalendar() {
    const roomFilter = document.getElementById('room-filter').value;
    const url = new URL(window.location);
    
    if (roomFilter) {
        url.searchParams.set('room', roomFilter);
    } else {
        url.searchParams.delete('room');
    }
    
    window.location.href = url.toString();
}

function showDayDetails(date) {
    const modal = document.getElementById('dayModal');
    const modalDate = document.getElementById('modalDate');
    const modalContent = document.getElementById('modalContent');
    
    modalDate.textContent = formatDate(date, 'dd MMMM yyyy');
    
    // AJAX ile gün detaylarını getir
    fetch(`../calendar_ajax.php?date=${date}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalContent.innerHTML = data.html;
            } else {
                modalContent.innerHTML = '<p class="text-gray-500">Rezervasyon bulunamadı.</p>';
            }
        })
        .catch(error => {
            modalContent.innerHTML = '<p class="text-red-500">Bir hata oluştu.</p>';
        });
    
    modal.classList.remove('hidden');
}

function closeDayModal() {
    document.getElementById('dayModal').classList.add('hidden');
}

// Tarih formatlama
function formatDate(dateStr, format) {
    const date = new Date(dateStr);
    const months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 
                   'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    
    if (format === 'dd MMMM yyyy') {
        return `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear()}`;
    }
    
    return date.toLocaleDateString('tr-TR');
}

// ESC tuşu ile modal kapat
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDayModal();
    }
});
</script>

<?php include '../footer.php'; ?>
