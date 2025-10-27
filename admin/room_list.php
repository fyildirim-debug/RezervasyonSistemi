<!-- Hızlı İşlemler -->
<div class="bg-white shadow-xl rounded-xl overflow-hidden mb-6">
    <!-- Başlık -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-door-open text-white text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-medium text-white">Salon Yönetimi</h3>
                    <p class="text-blue-100 text-sm">Toplam <?php echo count($rooms); ?> salon</p>
                </div>
            </div>
            <a href="rooms.php?action=add" class="bg-white bg-opacity-20 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-opacity-30 transition">
                <i class="fas fa-plus mr-2"></i>
                Yeni Salon Ekle
            </a>
        </div>
    </div>
    
    <!-- Filtreler -->
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center space-x-2">
                    <label for="filter-type" class="text-sm font-medium text-gray-700">
                        <i class="fas fa-filter text-gray-400 mr-1"></i>
                        Tip:
                    </label>
                    <select id="filter-type" class="block w-36 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="">Tümü</option>
                        <option value="konferans">🏛️ Konferans</option>
                        <option value="toplanti">💼 Toplantı</option>
                        <option value="senato">🏛️ Senato</option>
                        <option value="laboratuvar">🔬 Laboratuvar</option>
                        <option value="sinif">📚 Derslik</option>
                        <option value="workshop">🛠️ Workshop</option>
                        <option value="diger">📦 Diğer</option>
                    </select>
                </div>
                
                <div class="flex items-center space-x-2">
                    <label for="filter-status" class="text-sm font-medium text-gray-700">
                        Durum:
                    </label>
                    <select id="filter-status" class="block w-28 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="">Tümü</option>
                        <option value="1">✅ Aktif</option>
                        <option value="0">❌ Pasif</option>
                    </select>
                </div>
                
                <div class="flex items-center space-x-2">
                    <label for="filter-building" class="text-sm font-medium text-gray-700">
                        Bina:
                    </label>
                    <select id="filter-building" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="">Tümü</option>
                        <?php 
                        $buildings = array_unique(array_column($rooms, 'building'));
                        foreach ($buildings as $building): 
                            if ($building):
                        ?>
                            <option value="<?php echo escape($building); ?>"><?php echo escape($building); ?></option>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="flex items-center space-x-3">
                <div class="relative">
                    <input type="text" id="search-input" placeholder="Salon adı veya konum ara..." 
                           class="block w-64 px-4 py-2 pl-10 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
                <button onclick="resetFilters()" class="text-gray-500 hover:text-gray-700 text-sm">
                    <i class="fas fa-redo mr-1"></i>
                    Sıfırla
                </button>
            </div>
        </div>
    </div>
    
    <!-- İstatistikler -->
    <div class="px-6 py-4 bg-blue-50 border-b border-blue-100">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo count(array_filter($rooms, fn($r) => $r['is_active'])); ?></div>
                <div class="text-sm text-gray-600">Aktif Salon</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-gray-600"><?php echo count(array_filter($rooms, fn($r) => !$r['is_active'])); ?></div>
                <div class="text-sm text-gray-600">Pasif Salon</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo array_sum(array_column($rooms, 'capacity')); ?></div>
                <div class="text-sm text-gray-600">Toplam Kapasite</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo count(array_unique(array_column($rooms, 'building'))); ?></div>
                <div class="text-sm text-gray-600">Bina Sayısı</div>
            </div>
        </div>
    </div>
    
    <!-- Salon Listesi -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="rooms-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Salon Bilgileri
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Konum
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kapasite
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Özellikler
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Durum
                    </th>
                    <th class="relative px-6 py-3">
                        <span class="sr-only">İşlemler</span>
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (!empty($rooms)): ?>
                    <?php foreach ($rooms as $room): ?>
                        <tr class="hover:bg-gray-50 transition-colors" 
                            data-type="<?php echo escape($room['type']); ?>"
                            data-status="<?php echo $room['is_active']; ?>"
                            data-building="<?php echo escape($room['building'] ?? ''); ?>"
                            data-search="<?php echo escape(strtolower($room['name'] . ' ' . ($room['location'] ?? ''))); ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-12 w-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <?php
                                        $type_icons = [
                                            'konferans' => 'fas fa-users',
                                            'toplanti' => 'fas fa-handshake',
                                            'senato' => 'fas fa-landmark',
                                            'laboratuvar' => 'fas fa-flask',
                                            'sinif' => 'fas fa-chalkboard',
                                            'workshop' => 'fas fa-tools',
                                            'diger' => 'fas fa-door-closed'
                                        ];
                                        ?>
                                        <i class="<?php echo $type_icons[$room['type']] ?? 'fas fa-door-closed'; ?> text-blue-600"></i>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo escape($room['name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php 
                                            $type_labels = [
                                                'konferans' => 'Konferans Salonu',
                                                'toplanti' => 'Toplantı Odası',
                                                'senato' => 'Senato Odası',
                                                'laboratuvar' => 'Laboratuvar',
                                                'sinif' => 'Derslik',
                                                'workshop' => 'Workshop Alanı',
                                                'diger' => 'Diğer'
                                            ];
                                            echo $type_labels[$room['type']] ?? 'Diğer';
                                            ?>
                                        </div>
                                        
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php if ($room['building']): ?>
                                        <i class="fas fa-building text-gray-400 mr-1"></i>
                                        <?php echo escape($room['building']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php if ($room['floor']): ?>
                                        <i class="fas fa-layer-group text-gray-400 mr-1"></i>
                                        <?php echo escape($room['floor']); ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo number_format($room['capacity']); ?> kişi
                                    </div>
                                    <div class="ml-2">
                                        <?php
                                        $capacity_color = $room['capacity'] >= 100 ? 'text-red-500' : 
                                                         ($room['capacity'] >= 50 ? 'text-yellow-500' : 'text-green-500');
                                        ?>
                                        <i class="fas fa-users <?php echo $capacity_color; ?>"></i>
                                    </div>
                                </div>
                                <?php if ($room['min_booking_hours'] || $room['max_booking_hours']): ?>
                                    <div class="text-xs text-gray-500">
                                        <?php if ($room['min_booking_hours']): ?>
                                            Min: <?php echo $room['min_booking_hours']; ?>s
                                        <?php endif; ?>
                                        <?php if ($room['max_booking_hours']): ?>
                                            / Max: <?php echo $room['max_booking_hours']; ?>s
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <?php 
                                    $features = $room['features_array'] ?? [];
                                    $display_count = 3;
                                    $shown_features = array_slice($features, 0, $display_count);
                                    $remaining_count = count($features) - $display_count;
                                    
                                    foreach ($shown_features as $feature): 
                                    ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?php echo escape($feature); ?>
                                        </span>
                                    <?php endforeach; ?>
                                    
                                    <?php if ($remaining_count > 0): ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            +<?php echo $remaining_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($room['is_active']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        <i class="fas fa-times-circle mr-1"></i>
                                        Pasif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="rooms.php?action=edit&id=<?php echo $room['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 transition" title="Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($room['is_active']): ?>
                                        <a href="reservations.php?room_id=<?php echo $room['id']; ?>" 
                                           class="text-green-600 hover:text-green-900 transition" title="Rezervasyonlar">
                                            <i class="fas fa-calendar"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo escape($room['name']); ?>')" 
                                            class="text-red-600 hover:text-red-900 transition" title="Sil">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-door-open text-gray-300 text-5xl mb-4"></i>
                                <p class="text-gray-500 text-lg font-medium">Henüz salon eklenmemiş</p>
                                <p class="text-gray-400 text-sm mt-2">İlk salonu eklemek için aşağıdaki butonu kullanın</p>
                                <a href="rooms.php?action=add" 
                                   class="mt-4 bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700 transition">
                                    <i class="fas fa-plus mr-2"></i>
                                    İlk Salonu Ekle
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Filtreleme fonksiyonları
function filterRooms() {
    const typeFilter = document.getElementById('filter-type').value.toLowerCase();
    const statusFilter = document.getElementById('filter-status').value;
    const buildingFilter = document.getElementById('filter-building').value.toLowerCase();
    const searchFilter = document.getElementById('search-input').value.toLowerCase();
    
    const rows = document.querySelectorAll('#rooms-table tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) {
            // Boş mesaj satırı
            row.style.display = visibleCount === 0 ? '' : 'none';
            return;
        }
        
        const type = row.dataset.type;
        const status = row.dataset.status;
        const building = row.dataset.building;
        const searchText = row.dataset.search;
        
        const matchesType = !typeFilter || type === typeFilter;
        const matchesStatus = !statusFilter || status === statusFilter;
        const matchesBuilding = !buildingFilter || building.includes(buildingFilter);
        const matchesSearch = !searchFilter || searchText.includes(searchFilter);
        
        if (matchesType && matchesStatus && matchesBuilding && matchesSearch) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Boş mesajını göster/gizle
    const emptyRow = document.querySelector('#rooms-table tbody td[colspan]');
    if (emptyRow) {
        emptyRow.parentElement.style.display = visibleCount === 0 ? '' : 'none';
    }
}

// Event listeners
document.getElementById('filter-type').addEventListener('change', filterRooms);
document.getElementById('filter-status').addEventListener('change', filterRooms);
document.getElementById('filter-building').addEventListener('change', filterRooms);
document.getElementById('search-input').addEventListener('input', filterRooms);

function resetFilters() {
    document.getElementById('filter-type').value = '';
    document.getElementById('filter-status').value = '';
    document.getElementById('filter-building').value = '';
    document.getElementById('search-input').value = '';
    filterRooms();
}

function deleteRoom(roomId, roomName) {
    showConfirmModal(
        'Salonu Sil',
        `"${roomName}" salonunu silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'rooms.php?action=delete&id=' + roomId;
            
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
</script>
