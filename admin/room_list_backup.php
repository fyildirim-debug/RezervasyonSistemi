<!-- Hızlı İşlemler -->
<div class="bg-white shadow rounded-lg mb-6">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Salonlar
            </h3>
            <a href="rooms.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>
                Yeni Salon Ekle
            </a>
        </div>
        
        <!-- Filtreler -->
        <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
            <div class="flex items-center space-x-4">
                <label for="filter-type" class="text-sm font-medium text-gray-700">
                    Tip:
                </label>
                <select id="filter-type" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <option value="konferans">Konferans</option>
                    <option value="toplanti">Toplantı</option>
                    <option value="senato">Senato</option>
                    <option value="laboratuvar">Laboratuvar</option>
                    <option value="diger">Diğer</option>
                </select>
                
                <label for="filter-status" class="text-sm font-medium text-gray-700">
                    Durum:
                </label>
                <select id="filter-status" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <option value="1">Aktif</option>
                    <option value="0">Pasif</option>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <div class="relative">
                    <input type="text" id="search-input" placeholder="Salon ara..." 
                           class="block w-64 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Salon Listesi -->
<div class="bg-white shadow rounded-lg">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="rooms-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Salon Adı
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tip
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kapasite
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Konum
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
                <?php
                $rooms = getAllRooms();
                if (!empty($rooms)):
                    foreach ($rooms as $room):
                        $type_labels = [
                            'konferans' => 'Konferans',
                            'toplanti' => 'Toplantı',
                            'senato' => 'Senato',
                            'laboratuvar' => 'Laboratuvar',
                            'diger' => 'Diğer'
                        ];
                        
                        $type_colors = [
                            'konferans' => 'bg-purple-100 text-purple-800',
                            'toplanti' => 'bg-blue-100 text-blue-800',
                            'senato' => 'bg-red-100 text-red-800',
                            'laboratuvar' => 'bg-green-100 text-green-800',
                            'diger' => 'bg-gray-100 text-gray-800'
                        ];
                ?>
                    <tr class="room-row" data-type="<?php echo $room['type']; ?>" data-status="<?php echo $room['is_active']; ?>" data-name="<?php echo strtolower($room['name']); ?>">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">
                                <?php echo escape($room['name']); ?>
                            </div>
                            <?php if ($room['description']): ?>
                                <div class="text-sm text-gray-500">
                                    <?php echo escape(substr($room['description'], 0, 50)) . '...'; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $type_colors[$room['type']]; ?>">
                                <?php echo $type_labels[$room['type']]; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo $room['capacity']; ?> Kişi
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo escape($room['location'] ?? '-'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1">
                                <?php if (!empty($room['features_array'])): ?>
                                    <?php foreach (array_slice($room['features_array'], 0, 3) as $feature): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                            <?php echo escape($feature); ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($room['features_array']) > 3): ?>
                                        <span class="text-xs text-gray-500">+<?php echo count($room['features_array']) - 3; ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400">-</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($room['is_active']): ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    Aktif
                                </span>
                            <?php else: ?>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    Pasif
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="rooms.php?action=edit&id=<?php echo $room['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-900" title="Düzenle">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo escape($room['name']); ?>')" 
                                        class="text-red-600 hover:text-red-900" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php
                    endforeach;
                else:
                ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="text-gray-500">
                                <i class="fas fa-door-open text-4xl mb-4"></i>
                                <p class="text-lg font-medium">Henüz salon bulunmamaktadır.</p>
                                <p class="text-sm mt-1">İlk salonu eklemek için yukarıdaki butonu kullanın.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Filtreleme ve arama
document.getElementById('filter-type').addEventListener('change', filterRooms);
document.getElementById('filter-status').addEventListener('change', filterRooms);
document.getElementById('search-input').addEventListener('input', filterRooms);

function filterRooms() {
    const typeFilter = document.getElementById('filter-type').value;
    const statusFilter = document.getElementById('filter-status').value;
    const searchFilter = document.getElementById('search-input').value.toLowerCase();
    
    const rows = document.querySelectorAll('.room-row');
    
    rows.forEach(row => {
        const type = row.dataset.type;
        const status = row.dataset.status;
        const name = row.dataset.name;
        
        let show = true;
        
        if (typeFilter && type !== typeFilter) {
            show = false;
        }
        
        if (statusFilter && status !== statusFilter) {
            show = false;
        }
        
        if (searchFilter && !name.includes(searchFilter)) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
}

// Salon silme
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
