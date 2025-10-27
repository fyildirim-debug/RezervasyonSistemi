<?php
// Form verileri
$room = null;
$selected_features = [];
$is_edit = false;

if ($action === 'edit' && $room_id) {
    $room = getRoom($room_id);
    if (!$room) {
        setFlashMessage('error', 'Salon bulunamadı.');
        redirect('rooms.php');
    }
    $selected_features = $room['features_array'] ?? [];
    $is_edit = true;
}

// Tüm özellikleri getir
$features = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM features ORDER BY name");
    $features = $stmt->fetchAll();
} catch (PDOException $e) {
    // Hata durumunda sessizce geç
}
?>

<!-- Salon Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            <?php echo $is_edit ? 'Salon Düzenle' : 'Yeni Salon Ekle'; ?>
        </h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">
                        Salon Adı <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo escape($room['name'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Örn: Konferans Salonu A">
                </div>
                
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700">
                        Salon Tipi
                    </label>
                    <select id="type" name="type" 
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="toplanti" <?php echo ($room['type'] ?? '') === 'toplanti' ? 'selected' : ''; ?>>Toplantı Odası</option>
                        <option value="konferans" <?php echo ($room['type'] ?? '') === 'konferans' ? 'selected' : ''; ?>>Konferans Salonu</option>
                        <option value="senato" <?php echo ($room['type'] ?? '') === 'senato' ? 'selected' : ''; ?>>Senato Odası</option>
                        <option value="laboratuvar" <?php echo ($room['type'] ?? '') === 'laboratuvar' ? 'selected' : ''; ?>>Laboratuvar</option>
                        <option value="diger" <?php echo ($room['type'] ?? '') === 'diger' ? 'selected' : ''; ?>>Diğer</option>
                    </select>
                </div>
                
                <div>
                    <label for="capacity" class="block text-sm font-medium text-gray-700">
                        Kapasite <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="capacity" name="capacity" required min="1" max="1000"
                           value="<?php echo $room['capacity'] ?? ''; ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Kişi sayısı">
                </div>
                
                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700">
                        Konum
                    </label>
                    <input type="text" id="location" name="location"
                           value="<?php echo escape($room['location'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Örn: Rektörlük Binası - Kat 2">
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">
                    Açıklama
                </label>
                <textarea id="description" name="description" rows="3"
                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                          placeholder="Salon hakkında açıklama..."><?php echo escape($room['description'] ?? ''); ?></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">
                    Salon Özellikleri
                </label>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <?php if (!empty($features)): ?>
                        <?php foreach ($features as $feature): ?>
                            <label class="flex items-center">
                                <input type="checkbox" name="features[]" value="<?php echo $feature['id']; ?>"
                                       <?php echo in_array($feature['name'], $selected_features) ? 'checked' : ''; ?>
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <span class="ml-2 text-sm text-gray-700">
                                    <?php if ($feature['icon']): ?>
                                        <i class="<?php echo $feature['icon']; ?> mr-1"></i>
                                    <?php endif; ?>
                                    <?php echo escape($feature['name']); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-sm text-gray-500 col-span-4">Henüz özellik tanımlanmamış.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($is_edit): ?>
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1"
                               <?php echo $room['is_active'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <span class="ml-2 text-sm text-gray-700">Aktif</span>
                    </label>
                    <p class="mt-1 text-xs text-gray-500">
                        Pasif salonlar rezervasyon için görünmez.
                    </p>
                </div>
            <?php endif; ?>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <a href="rooms.php" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    İptal
                </a>
                <button type="submit" class="px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    <?php echo $is_edit ? 'Güncelle' : 'Kaydet'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Özellik Yönetimi -->
<div class="bg-white shadow rounded-lg mt-6">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Salon Özellikleri
            </h3>
            <button onclick="showAddFeatureModal()" class="inline-flex items-center px-3 py-1 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 transition">
                <i class="fas fa-plus mr-1"></i>
                Yeni Özellik
            </button>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <?php if (!empty($features)): ?>
                <?php foreach ($features as $feature): ?>
                    <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                        <div class="flex items-center">
                            <?php if ($feature['icon']): ?>
                                <i class="<?php echo $feature['icon']; ?> text-gray-600 mr-2"></i>
                            <?php endif; ?>
                            <span class="text-sm text-gray-700"><?php echo escape($feature['name']); ?></span>
                        </div>
                        <button onclick="deleteFeature(<?php echo $feature['id']; ?>, '<?php echo escape($feature['name']); ?>')" 
                                class="text-red-500 hover:text-red-700 text-sm">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-sm text-gray-500 col-span-4">Henüz özellik bulunmamaktadır.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Özellik Ekle Modal -->
<div id="feature-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-sm mx-4 w-full">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-medium text-gray-900">Yeni Özellik Ekle</h3>
            <button onclick="closeFeatureModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="feature-form" class="space-y-4">
            <div>
                <label for="feature-name" class="block text-sm font-medium text-gray-700">
                    Özellik Adı
                </label>
                <input type="text" id="feature-name" required
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                       placeholder="Örn: Projeksiyon">
            </div>
            
            <div>
                <label for="feature-icon" class="block text-sm font-medium text-gray-700">
                    İkon (Font Awesome)
                </label>
                <input type="text" id="feature-icon"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                       placeholder="Örn: fas fa-projector">
                <p class="mt-1 text-xs text-gray-500">
                    <a href="https://fontawesome.com/icons" target="_blank" class="text-blue-600 hover:text-blue-500">
                        İkon listesi için tıklayın
                    </a>
                </p>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeFeatureModal()" 
                        class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    İptal
                </button>
                <button type="submit" class="px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 transition">
                    Ekle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Özellik modal
function showAddFeatureModal() {
    document.getElementById('feature-modal').style.display = 'flex';
}

function closeFeatureModal() {
    document.getElementById('feature-modal').style.display = 'none';
    document.getElementById('feature-form').reset();
}

// Özellik ekle
document.getElementById('feature-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const name = document.getElementById('feature-name').value;
    const icon = document.getElementById('feature-icon').value;
    
    ajaxRequest(
        'ajax/add_feature.php',
        'POST',
        `name=${encodeURIComponent(name)}&icon=${encodeURIComponent(icon)}&csrf_token=<?php echo generateCSRFToken(); ?>`,
        function(response) {
            showSuccessModal('Özellik başarıyla eklendi.');
            setTimeout(() => location.reload(), 1500);
        },
        function(error) {
            showNotification(error, 'error');
        }
    );
});

// Özellik sil
function deleteFeature(featureId, featureName) {
    showConfirmModal(
        'Özelliği Sil',
        `"${featureName}" özelliğini silmek istediğinizden emin misiniz?`,
        function() {
            ajaxRequest(
                'ajax/delete_feature.php',
                'POST',
                `id=${featureId}&csrf_token=<?php echo generateCSRFToken(); ?>`,
                function(response) {
                    showSuccessModal('Özellik başarıyla silindi.');
                    setTimeout(() => location.reload(), 1500);
                },
                function(error) {
                    showNotification(error, 'error');
                }
            );
        }
    );
}
</script>
