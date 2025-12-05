<?php
$page_title = "Takvim";
$page_header = "Rezervasyon Takvimi";
$page_description = "Salonların rezervasyon durumunu takvim üzerinden görüntüleyin";

require_once 'header.php';
requireLogin();

// Salonları getir
$rooms = getAllRooms();
?>

<!-- Takvim Filtreleri -->
<div class="bg-white shadow-sm border border-gray-200 rounded-lg mb-6">
    <div class="px-6 py-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <label for="room-filter" class="text-sm font-semibold text-gray-700">Salon Filtresi</label>
                <select id="room-filter" class="block w-64 px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <option value="all">Tüm Salonlar</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['id']; ?>">
                            <?php echo escape($room['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-50 text-green-700 border border-green-200">
                        <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                        Onaylı
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-yellow-50 text-yellow-700 border border-yellow-200">
                        <span class="w-2 h-2 bg-yellow-500 rounded-full"></span>
                        Bekleyen
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Takvim -->
<div class="bg-white shadow-sm border border-gray-200 rounded-lg">
    <div class="p-6">
        <div id="calendar"></div>
    </div>
</div>

<!-- Rezervasyon Detay Modal -->
<div id="reservation-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50" onclick="closeReservationModal()">
    <div class="bg-white rounded-xl shadow-2xl max-w-lg mx-4 w-full" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Rezervasyon Detayları</h3>
            <button onclick="closeReservationModal()" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="reservation-details" class="px-6 py-4"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const roomFilter = document.getElementById('room-filter');
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'tr',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'Bugün',
            month: 'Ay',
            week: 'Hafta',
            day: 'Gün'
        },
        height: 'auto',
        nowIndicator: true,
        navLinks: true,
        editable: false,
        dayMaxEvents: true,
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        },
        events: function(fetchInfo, successCallback, failureCallback) {
            const roomId = roomFilter.value;
            const url = 'calendar_ajax.php?start=' + fetchInfo.startStr + '&end=' + fetchInfo.endStr + '&room_id=' + roomId;
            
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    successCallback(data.events || []);
                })
                .catch((error) => {
                    // Hata durumunda sessizce devam et - güvenlik için log yapılmıyor
                    failureCallback(error);
                });
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            showReservationDetails(info.event);
        },
        selectable: true,
        selectMirror: true,
        select: function(info) {
            const now = new Date();
            if (info.start < now) {
                alert('Geçmiş tarih için rezervasyon yapılamaz.');
                calendar.unselect();
                return;
            }
            
            const startDate = info.start.toISOString().slice(0, 16);
            const endDate = info.end.toISOString().slice(0, 16);
            window.location.href = '<?php echo $site_url; ?>pages/reservation_add.php?date_start=' + startDate + '&date_end=' + endDate;
        }
    });
    
    calendar.render();
    
    // Salon filtresi değiştiğinde takvimi güncelle
    roomFilter.addEventListener('change', function() {
        calendar.refetchEvents();
    });
    
    // Global calendar nesnesini erişilebilir yap
    window.calendar = calendar;
});

// Rezervasyon detaylarını göster
function showReservationDetails(event) {
    const modal = document.getElementById('reservation-modal');
    const details = document.getElementById('reservation-details');
    
    const props = event.extendedProps;
    const statusColors = {
        'pending': 'bg-yellow-100 text-yellow-800 border-yellow-200',
        'approved': 'bg-green-100 text-green-800 border-green-200',
        'rejected': 'bg-red-100 text-red-800 border-red-200',
        'cancelled': 'bg-gray-100 text-gray-800 border-gray-200'
    };
    
    const statusText = {
        'pending': 'Bekliyor',
        'approved': 'Onaylı',
        'rejected': 'Reddedildi',
        'cancelled': 'İptal Edildi'
    };
    
    const startDate = new Date(event.start);
    const endDate = new Date(event.end || event.start);
    
    details.innerHTML = `
        <div class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Rezervasyon Başlığı</label>
                <p class="text-sm font-medium text-gray-900">${event.title || '-'}</p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Salon</label>
                    <p class="text-sm text-gray-900">${props.room_name || '-'}</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Kullanıcı</label>
                    <p class="text-sm text-gray-900">${props.user_name || '-'}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Başlangıç</label>
                    <p class="text-sm text-gray-900">${startDate.toLocaleString('tr-TR', {dateStyle: 'short', timeStyle: 'short'})}</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Bitiş</label>
                    <p class="text-sm text-gray-900">${endDate.toLocaleString('tr-TR', {dateStyle: 'short', timeStyle: 'short'})}</p>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Durum</label>
                <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full border ${statusColors[props.status] || statusColors.pending}">
                    ${statusText[props.status] || 'Bekliyor'}
                </span>
            </div>
        </div>
        <div class="mt-6 pt-4 border-t border-gray-200 flex justify-end gap-2">
            <button onclick="closeReservationModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                Kapat
            </button>
            <a href="<?php echo $site_url; ?>pages/reservation_view.php?id=${props.id || ''}" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                Detaylı Görünüm
            </a>
        </div>
    `;
    
    modal.style.display = 'flex';
}

// Modal kapat
function closeReservationModal() {
    document.getElementById('reservation-modal').style.display = 'none';
}
</script>

<?php require_once 'footer.php'; ?>
