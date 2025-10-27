<?php
require_once '../config.php';
require_once '../functions.php';

// Session ve yetki kontrolü
session_start();
requireAdmin();

// Sayfa başlığı
$page_title = 'Sistem Logları';
include '../header.php';

// Logları getir
$logs = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT l.*, u.name as user_name 
        FROM logs l 
        LEFT JOIN users u ON l.user_id = u.id 
        ORDER BY l.created_at DESC 
        LIMIT 100
    ");
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    // Hata durumunda sessizce geç
}

// Action ikonları
$action_icons = [
    'create' => 'fas fa-plus text-green-500',
    'update' => 'fas fa-edit text-blue-500',
    'delete' => 'fas fa-trash text-red-500',
    'login' => 'fas fa-sign-in-alt text-purple-500',
    'logout' => 'fas fa-sign-out-alt text-gray-500',
    'approve' => 'fas fa-check text-green-500',
    'reject' => 'fas fa-times text-red-500'
];

// Action renkleri
$action_colors = [
    'create' => 'bg-green-100 text-green-800',
    'update' => 'bg-blue-100 text-blue-800',
    'delete' => 'bg-red-100 text-red-800',
    'login' => 'bg-purple-100 text-purple-800',
    'logout' => 'bg-gray-100 text-gray-800',
    'approve' => 'bg-green-100 text-green-800',
    'reject' => 'bg-red-100 text-red-800'
];
?>

<!-- Sistem Logları -->
<div class="bg-white shadow-xl rounded-xl overflow-hidden">
    <!-- Başlık -->
    <div class="bg-gradient-to-r from-orange-600 to-orange-700 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-history text-white text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-medium text-white">Sistem Logları</h3>
                    <p class="text-orange-100 text-sm">Son 100 işlem kaydı</p>
                </div>
            </div>
            <button onclick="location.reload()" class="bg-white bg-opacity-20 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-opacity-30 transition">
                <i class="fas fa-sync-alt mr-2"></i>
                Yenile
            </button>
        </div>
    </div>
    
    <!-- Filtreler -->
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center space-x-2">
                <label for="filter-action" class="text-sm font-medium text-gray-700">
                    <i class="fas fa-filter text-gray-400 mr-1"></i>
                    İşlem:
                </label>
                <select id="filter-action" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 text-sm">
                    <option value="">Tümü</option>
                    <option value="create">✅ Oluşturma</option>
                    <option value="update">✏️ Güncelleme</option>
                    <option value="delete">🗑️ Silme</option>
                    <option value="login">🔐 Giriş</option>
                    <option value="logout">🚪 Çıkış</option>
                    <option value="approve">✅ Onay</option>
                    <option value="reject">❌ Red</option>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <label for="filter-table" class="text-sm font-medium text-gray-700">
                    Tablo:
                </label>
                <select id="filter-table" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 text-sm">
                    <option value="">Tümü</option>
                    <option value="users">Kullanıcılar</option>
                    <option value="rooms">Salonlar</option>
                    <option value="reservations">Rezervasyonlar</option>
                    <option value="units">Birimler</option>
                    <option value="features">Özellikler</option>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <label for="filter-date" class="text-sm font-medium text-gray-700">
                    Tarih:
                </label>
                <select id="filter-date" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 text-sm">
                    <option value="">Tümü</option>
                    <option value="today">Bugün</option>
                    <option value="yesterday">Dün</option>
                    <option value="week">Son 7 Gün</option>
                    <option value="month">Son 30 Gün</option>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <div class="relative">
                    <input type="text" id="search-input" placeholder="Kullanıcı ara..." 
                           class="block w-48 px-4 py-2 pl-10 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 text-sm">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <button onclick="resetFilters()" class="text-gray-500 hover:text-gray-700 text-sm">
                <i class="fas fa-redo mr-1"></i>
                Sıfırla
            </button>
        </div>
    </div>
    
    <!-- Log Tablosu -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="logs-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tarih & Saat
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kullanıcı
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        İşlem
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tablo
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Açıklama
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        IP Adresi
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-gray-50 transition-colors" 
                            data-action="<?php echo escape($log['action']); ?>"
                            data-table="<?php echo escape($log['table_name'] ?? ''); ?>"
                            data-date="<?php echo date('Y-m-d', strtotime($log['created_at'])); ?>"
                            data-user="<?php echo escape(strtolower($log['user_name'] ?? '')); ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo formatDate($log['created_at'], 'd.m.Y H:i:s'); ?>
                                </div>
                                <div class="text-xs text-gray-500">
                                    <?php echo timeAgo($log['created_at']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-8 w-8 bg-gray-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-gray-500 text-xs"></i>
                                    </div>
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo escape($log['user_name'] ?? 'Sistem'); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $action_colors[$log['action']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <i class="<?php echo $action_icons[$log['action']] ?? 'fas fa-cog text-gray-500'; ?> mr-1"></i>
                                    <?php echo ucfirst(escape($log['action'])); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php 
                                    $table_labels = [
                                        'users' => 'Kullanıcılar',
                                        'rooms' => 'Salonlar',
                                        'reservations' => 'Rezervasyonlar',
                                        'units' => 'Birimler',
                                        'features' => 'Özellikler'
                                    ];
                                    echo $table_labels[$log['table_name']] ?? ucfirst($log['table_name'] ?? '');
                                    ?>
                                </div>
                                <?php if ($log['record_id']): ?>
                                    <div class="text-xs text-gray-500">
                                        ID: <?php echo $log['record_id']; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 max-w-xs truncate" title="<?php echo escape($log['description'] ?? ''); ?>">
                                    <?php echo escape($log['description'] ?? '-'); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500">
                                    <?php echo escape($log['ip_address'] ?? '-'); ?>
                                </div>
                                <?php if ($log['user_agent']): ?>
                                    <div class="text-xs text-gray-400 truncate max-w-xs" title="<?php echo escape($log['user_agent']); ?>">
                                        <?php echo getBrowserName($log['user_agent']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-history text-gray-300 text-5xl mb-4"></i>
                                <p class="text-gray-500 text-lg font-medium">Henüz log kaydı bulunmuyor</p>
                                <p class="text-gray-400 text-sm mt-2">Sistemdeki işlemler burada görünecek</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Sayfalama -->
    <?php if (!empty($logs)): ?>
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Son <span class="font-medium"><?php echo count($logs); ?></span> kayıt gösteriliyor
                </div>
                <div class="flex items-center space-x-2">
                    <button class="px-3 py-1 text-sm text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50" disabled>
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <span class="px-3 py-1 text-sm text-gray-700 bg-blue-50 border border-blue-300 rounded-md">1</span>
                    <button class="px-3 py-1 text-sm text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50" disabled>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php 
// Yardımcı fonksiyonlar
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Az önce';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' dakika önce';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' saat önce';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' gün önce';
    } else {
        return formatDate($datetime, 'd.m.Y');
    }
}

function getBrowserName($user_agent) {
    if (strpos($user_agent, 'Chrome') !== false) {
        return 'Chrome';
    } elseif (strpos($user_agent, 'Firefox') !== false) {
        return 'Firefox';
    } elseif (strpos($user_agent, 'Safari') !== false) {
        return 'Safari';
    } elseif (strpos($user_agent, 'Edge') !== false) {
        return 'Edge';
    } else {
        return 'Diğer';
    }
}
?>

<script>
// Filtreleme fonksiyonları
function filterLogs() {
    const actionFilter = document.getElementById('filter-action').value.toLowerCase();
    const tableFilter = document.getElementById('filter-table').value.toLowerCase();
    const dateFilter = document.getElementById('filter-date').value;
    const searchFilter = document.getElementById('search-input').value.toLowerCase();
    
    const rows = document.querySelectorAll('#logs-table tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) {
            // Boş mesaj satırı
            row.style.display = visibleCount === 0 ? '' : 'none';
            return;
        }
        
        const action = row.dataset.action;
        const table = row.dataset.table;
        const date = row.dataset.date;
        const user = row.dataset.user;
        
        const matchesAction = !actionFilter || action === actionFilter;
        const matchesTable = !tableFilter || table === tableFilter;
        const matchesSearch = !searchFilter || user.includes(searchFilter);
        
        let matchesDate = true;
        if (dateFilter) {
            const today = new Date().toISOString().split('T')[0];
            const yesterday = new Date(Date.now() - 86400000).toISOString().split('T')[0];
            const weekAgo = new Date(Date.now() - 604800000).toISOString().split('T')[0];
            const monthAgo = new Date(Date.now() - 2592000000).toISOString().split('T')[0];
            
            switch(dateFilter) {
                case 'today':
                    matchesDate = date === today;
                    break;
                case 'yesterday':
                    matchesDate = date === yesterday;
                    break;
                case 'week':
                    matchesDate = date >= weekAgo;
                    break;
                case 'month':
                    matchesDate = date >= monthAgo;
                    break;
            }
        }
        
        if (matchesAction && matchesTable && matchesDate && matchesSearch) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Boş mesajını göster/gizle
    const emptyRow = document.querySelector('#logs-table tbody td[colspan]');
    if (emptyRow) {
        emptyRow.parentElement.style.display = visibleCount === 0 ? '' : 'none';
    }
}

// Event listeners
document.getElementById('filter-action').addEventListener('change', filterLogs);
document.getElementById('filter-table').addEventListener('change', filterLogs);
document.getElementById('filter-date').addEventListener('change', filterLogs);
document.getElementById('search-input').addEventListener('input', filterLogs);

function resetFilters() {
    document.getElementById('filter-action').value = '';
    document.getElementById('filter-table').value = '';
    document.getElementById('filter-date').value = '';
    document.getElementById('search-input').value = '';
    filterLogs();
}
</script>

<?php include '../footer.php'; ?>
