<?php
require_once '../config.php';
require_once '../functions.php';

// Session kontrolü
session_start();
requireLogin();

// Sayfa başlığı
$page_title = "Rezervasyonlar";
include '../header.php';
?>

<!-- Filtreler ve Arama -->
<div class="bg-white shadow rounded-lg mb-6">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                <?php echo isAdmin() ? 'Tüm Rezervasyonlar' : 'Rezervasyonlarım'; ?>
            </h3>
            <a href="reservation_add.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>
                Yeni Rezervasyon
            </a>
        </div>
        
        <!-- Filtreler -->
        <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
            <div class="flex items-center space-x-4">
                <label for="filter-status" class="text-sm font-medium text-gray-700">
                    Durum:
                </label>
                <select id="filter-status" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <option value="pending">Bekleyen</option>
                    <option value="approved">Onaylı</option>
                    <option value="rejected">Reddedildi</option>
                    <option value="cancelled">İptal Edildi</option>
                </select>
                
                <?php if (isAdmin()): ?>
                    <label for="filter-user" class="text-sm font-medium text-gray-700">
                        Kullanıcı:
                    </label>
                    <select id="filter-user" class="block w-40 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">Tümü</option>
                        <?php
                        $stmt = getDB()->query("SELECT id, name FROM users WHERE is_active = 1 ORDER BY name");
                        $users = $stmt->fetchAll();
                        foreach ($users as $user):
                        ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo escape($user['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                
                <label for="filter-room" class="text-sm font-medium text-gray-700">
                    Salon:
                </label>
                <select id="filter-room" class="block w-40 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <?php
                    $rooms = getAllRooms();
                    foreach ($rooms as $room):
                    ?>
                        <option value="<?php echo $room['id']; ?>"><?php echo escape($room['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <div class="relative">
                    <input type="text" id="search-input" placeholder="Rezervasyon ara..." 
                           class="block w-64 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rezervasyon Listesi -->
<div class="bg-white shadow rounded-lg">
    <div class="overflow-x-auto">
        <?php
        $pdo = getDB();
        $now = date('Y-m-d H:i:s');
        $base_where = [];
        $base_params = [];
        if (!isAdmin()) {
            $base_where[] = 'r.user_id = ?';
            $base_params[] = $_SESSION['user_id'];
        }

        // Helper to fetch lists
        $fetchList = function($status, $timeFilterSql, $order, $extraWhere = '', $extraParams = []) use ($pdo, $base_where, $base_params) {
            $where = $base_where;
            $params = $base_params;
            if ($status) {
                $where[] = 'r.status = ?';
                $params[] = $status;
            }
            if ($timeFilterSql) {
                $where[] = $timeFilterSql;
            }
            if ($extraWhere) {
                $where[] = $extraWhere;
            }
            if (!empty($extraParams)) {
                $params = array_merge($params, $extraParams);
            }
            $where_clause = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
            $sql = "SELECT r.*, u.name as user_name, u.email as user_email, room.name as room_name, room.type as room_type
                    FROM reservations r
                    JOIN users u ON r.user_id = u.id
                    JOIN rooms room ON r.room_id = room.id
                    $where_clause
                    ORDER BY $order";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        };

        // Lists
        $approved_upcoming = $fetchList('approved', 'r.date_start >= ?', 'r.date_start ASC', '', [$now]);
        $pending_upcoming = $fetchList('pending', 'r.date_start >= ?', 'r.date_start ASC', '', [$now]);
        $cancelled_list   = $fetchList('cancelled', null, 'r.date_start DESC');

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

        <!-- Yaklaşan Onaylılar -->
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
            <h4 class="text-sm font-semibold text-gray-700">Yaklaşan Onaylılar</h4>
        </div>
        <table class="min-w-full divide-y divide-gray-200" id="reservations-table-approved">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rezervasyon</th>
                    <?php if (isAdmin()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kullanıcı</th>
                    <?php endif; ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salon</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih ve Saat</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oluşturulma</th>
                    <th class="relative px-6 py-3"><span class="sr-only">İşlemler</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
            <?php if (!empty($approved_upcoming)): foreach ($approved_upcoming as $reservation):
                $can_edit = (isAdmin() ? in_array($reservation['status'], ['pending', 'approved']) : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] === 'pending')) && strtotime($reservation['date_start']) > time();
                $can_cancel = isAdmin() ? $reservation['status'] !== 'cancelled' : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] === 'pending');
                $can_approve = isAdmin() && $reservation['status'] === 'pending';
                $can_reject = isAdmin() && $reservation['status'] === 'pending';
            ?>
                <tr class="reservation-row" data-status="<?php echo $reservation['status']; ?>" data-user="<?php echo $reservation['user_id']; ?>" data-room="<?php echo $reservation['room_id']; ?>" data-title="<?php echo strtolower($reservation['title']); ?>">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo escape($reservation['title']); ?></div>
                        <?php if ($reservation['description']): ?><div class="text-sm text-gray-500"><?php echo escape(substr($reservation['description'], 0, 50)) . '...'; ?></div><?php endif; ?>
                    </td>
                    <?php if (isAdmin()): ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['user_name']); ?></div><div class="text-sm text-gray-500"><?php echo escape($reservation['user_email']); ?></div></td>
                    <?php endif; ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['room_name']); ?></div><div class="text-sm text-gray-500"><?php echo ucfirst($reservation['room_type']); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><div><i class="fas fa-calendar-alt mr-1"></i><?php echo formatDate($reservation['date_start'], 'd.m.Y'); ?></div><div><i class="fas fa-clock mr-1"></i><?php echo formatDate($reservation['date_start'], 'H:i'); ?> - <?php echo formatDate($reservation['date_end'], 'H:i'); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>"><?php echo $status_text[$reservation['status']]; ?></span></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($reservation['created_at'], 'd.m.Y H:i'); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex items-center justify-end space-x-2">
                            <a href="reservation_view.php?id=<?php echo $reservation['id']; ?>" class="text-blue-600 hover:text-blue-900" title="Detaylar"><i class="fas fa-eye"></i></a>
                            <?php if ($can_edit): ?><a href="reservation_edit.php?id=<?php echo $reservation['id']; ?>" class="text-yellow-600 hover:text-yellow-900" title="Düzenle"><i class="fas fa-edit"></i></a><?php endif; ?>
                            <?php if ($can_cancel): ?><button onclick="cancelReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" class="text-red-600 hover:text-red-900" title="İptal Et"><i class="fas fa-times"></i></button><?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?php echo isAdmin() ? 7 : 6; ?>" class="px-6 py-6 text-center text-sm text-gray-500">Yaklaşan onaylı rezervasyon bulunmuyor.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <!-- Bekleyenler -->
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 mt-8">
            <h4 class="text-sm font-semibold text-gray-700">Onay Bekleyenler</h4>
        </div>
        <table class="min-w-full divide-y divide-gray-200" id="reservations-table-pending">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rezervasyon</th>
                    <?php if (isAdmin()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kullanıcı</th>
                    <?php endif; ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salon</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih ve Saat</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oluşturulma</th>
                    <th class="relative px-6 py-3"><span class="sr-only">İşlemler</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
            <?php if (!empty($pending_upcoming)): foreach ($pending_upcoming as $reservation):
                $can_edit = (isAdmin() ? in_array($reservation['status'], ['pending', 'approved']) : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] === 'pending')) && strtotime($reservation['date_start']) > time();
                $can_cancel = isAdmin() ? $reservation['status'] !== 'cancelled' : ($reservation['user_id'] == $_SESSION['user_id'] && $reservation['status'] === 'pending');
                $can_approve = isAdmin() && $reservation['status'] === 'pending';
                $can_reject = isAdmin() && $reservation['status'] === 'pending';
            ?>
                <tr class="reservation-row" data-status="<?php echo $reservation['status']; ?>" data-user="<?php echo $reservation['user_id']; ?>" data-room="<?php echo $reservation['room_id']; ?>" data-title="<?php echo strtolower($reservation['title']); ?>">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo escape($reservation['title']); ?></div>
                        <?php if ($reservation['description']): ?><div class="text-sm text-gray-500"><?php echo escape(substr($reservation['description'], 0, 50)) . '...'; ?></div><?php endif; ?>
                    </td>
                    <?php if (isAdmin()): ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['user_name']); ?></div><div class="text-sm text-gray-500"><?php echo escape($reservation['user_email']); ?></div></td>
                    <?php endif; ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['room_name']); ?></div><div class="text-sm text-gray-500"><?php echo ucfirst($reservation['room_type']); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><div><i class="fas fa-calendar-alt mr-1"></i><?php echo formatDate($reservation['date_start'], 'd.m.Y'); ?></div><div><i class="fas fa-clock mr-1"></i><?php echo formatDate($reservation['date_start'], 'H:i'); ?> - <?php echo formatDate($reservation['date_end'], 'H:i'); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>"><?php echo $status_text[$reservation['status']]; ?></span></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($reservation['created_at'], 'd.m.Y H:i'); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex items-center justify-end space-x-2">
                            <a href="reservation_view.php?id=<?php echo $reservation['id']; ?>" class="text-blue-600 hover:text-blue-900" title="Detaylar"><i class="fas fa-eye"></i></a>
                            <?php if ($can_edit): ?><a href="reservation_edit.php?id=<?php echo $reservation['id']; ?>" class="text-yellow-600 hover:text-yellow-900" title="Düzenle"><i class="fas fa-edit"></i></a><?php endif; ?>
                            <?php if ($can_cancel): ?><button onclick="cancelReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" class="text-red-600 hover:text-red-900" title="İptal Et"><i class="fas fa-times"></i></button><?php endif; ?>
                            <?php if ($can_approve): ?><button onclick="approveReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" class="text-green-600 hover:text-green-900" title="Onayla"><i class="fas fa-check"></i></button><?php endif; ?>
                            <?php if ($can_reject): ?><button onclick="rejectReservation(<?php echo $reservation['id']; ?>, '<?php echo escape($reservation['title']); ?>')" class="text-red-600 hover:text-red-900" title="Reddet"><i class="fas fa-ban"></i></button><?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?php echo isAdmin() ? 7 : 6; ?>" class="px-6 py-6 text-center text-sm text-gray-500">Onay bekleyen rezervasyon bulunmuyor.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <!-- İptal Edilenler -->
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 mt-8">
            <h4 class="text-sm font-semibold text-gray-700">İptal Edilenler</h4>
        </div>
        <table class="min-w-full divide-y divide-gray-200" id="reservations-table-cancelled">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rezervasyon</th>
                    <?php if (isAdmin()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kullanıcı</th>
                    <?php endif; ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Salon</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih ve Saat</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oluşturulma</th>
                    <th class="relative px-6 py-3"><span class="sr-only">İşlemler</span></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
            <?php if (!empty($cancelled_list)): foreach ($cancelled_list as $reservation):
                $can_edit = false; $can_cancel = false; $can_approve = false; $can_reject = false;
            ?>
                <tr class="reservation-row" data-status="<?php echo $reservation['status']; ?>" data-user="<?php echo $reservation['user_id']; ?>" data-room="<?php echo $reservation['room_id']; ?>" data-title="<?php echo strtolower($reservation['title']); ?>">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo escape($reservation['title']); ?></div>
                        <?php if ($reservation['description']): ?><div class="text-sm text-gray-500"><?php echo escape(substr($reservation['description'], 0, 50)) . '...'; ?></div><?php endif; ?>
                    </td>
                    <?php if (isAdmin()): ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['user_name']); ?></div><div class="text-sm text-gray-500"><?php echo escape($reservation['user_email']); ?></div></td>
                    <?php endif; ?>
                    <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm text-gray-900"><?php echo escape($reservation['room_name']); ?></div><div class="text-sm text-gray-500"><?php echo ucfirst($reservation['room_type']); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><div><i class="fas fa-calendar-alt mr-1"></i><?php echo formatDate($reservation['date_start'], 'd.m.Y'); ?></div><div><i class="fas fa-clock mr-1"></i><?php echo formatDate($reservation['date_start'], 'H:i'); ?> - <?php echo formatDate($reservation['date_end'], 'H:i'); ?></div></td>
                    <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>"><?php echo $status_text[$reservation['status']]; ?></span></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($reservation['created_at'], 'd.m.Y H:i'); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex items-center justify-end space-x-2 text-gray-400">
                            <span class="text-xs">—</span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?php echo isAdmin() ? 7 : 6; ?>" class="px-6 py-6 text-center text-sm text-gray-500">İptal edilmiş rezervasyon yok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Filtreleme ve arama
document.getElementById('filter-status').addEventListener('change', filterReservations);
document.getElementById('filter-user')?.addEventListener('change', filterReservations);
document.getElementById('filter-room').addEventListener('change', filterReservations);
document.getElementById('search-input').addEventListener('input', filterReservations);

// URL parametrelerinden başlangıç filtrelerini uygula
document.addEventListener('DOMContentLoaded', function () {
    const params = new URLSearchParams(window.location.search);
    const status = params.get('status');
    const user = params.get('user');
    const room = params.get('room');
    const q = params.get('q');

    if (status) document.getElementById('filter-status').value = status;
    if (user && document.getElementById('filter-user')) document.getElementById('filter-user').value = user;
    if (room) document.getElementById('filter-room').value = room;
    if (q) document.getElementById('search-input').value = q;
    
    filterReservations();
});

function filterReservations() {
    const statusFilter = document.getElementById('filter-status').value;
    const userFilter = document.getElementById('filter-user')?.value || '';
    const roomFilter = document.getElementById('filter-room').value;
    const searchFilter = document.getElementById('search-input').value.toLowerCase();
    
    const rows = document.querySelectorAll('.reservation-row');
    
    rows.forEach(row => {
        const status = row.dataset.status;
        const user = row.dataset.user;
        const room = row.dataset.room;
        const title = row.dataset.title;
        
        let show = true;
        
        if (statusFilter && status !== statusFilter) {
            show = false;
        }
        
        if (userFilter && user !== userFilter) {
            show = false;
        }
        
        if (roomFilter && room !== roomFilter) {
            show = false;
        }
        
        if (searchFilter && !title.includes(searchFilter)) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
}

// Rezervasyon iptal
function cancelReservation(reservationId, reservationTitle) {
    showConfirmModal(
        'Rezervasyonu İptal Et',
        `"${reservationTitle}" rezervasyonunu iptal etmek istediğinizden emin misiniz?`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?php echo $site_url; ?>reservations.php?action=cancel&id=' + reservationId;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo generateCSRFToken(); ?>';
            
            form.appendChild(csrfInput);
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
            form.action = '<?php echo $site_url; ?>reservations.php?action=approve&id=' + reservationId;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo generateCSRFToken(); ?>';
            
            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        }
    );
}

// Rezervasyon reddet (sadece admin)
function rejectReservation(reservationId, reservationTitle) {
    showPromptModal(
        'Rezervasyonu Reddet',
        `"${reservationTitle}" rezervasyonunu reddetme sebebini belirtin:`,
        function(reason) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?php echo $site_url; ?>reservations.php?action=reject&id=' + reservationId;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo generateCSRFToken(); ?>';
            
            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'rejection_reason';
            reasonInput.value = reason;
            
            form.appendChild(csrfInput);
            form.appendChild(reasonInput);
            document.body.appendChild(form);
            form.submit();
        }
    );
}
</script>

<?php include '../footer.php'; ?>
