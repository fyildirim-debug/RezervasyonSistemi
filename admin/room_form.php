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

// Tüm özellikleri kategorili olarak getir
$features_by_category = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM features ORDER BY category, sort_order, name");
    $all_features = $stmt->fetchAll();
    
    foreach ($all_features as $feature) {
        $features_by_category[$feature['category']][] = $feature;
    }
} catch (PDOException $e) {
    // Hata durumunda sessizce geç
}

// Renk temaları
$color_themes = [
    'blue' => 'bg-blue-100 text-blue-800 border-blue-200',
    'green' => 'bg-green-100 text-green-800 border-green-200',
    'purple' => 'bg-purple-100 text-purple-800 border-purple-200',
    'red' => 'bg-red-100 text-red-800 border-red-200',
    'yellow' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
    'gray' => 'bg-gray-100 text-gray-800 border-gray-200'
];

// Kategori ikonları
$category_icons = [
    'teknik' => 'fas fa-microchip',
    'konfor' => 'fas fa-couch',
    'mobilya' => 'fas fa-couch',
    'erişim' => 'fas fa-universal-access',
    'guvenlik' => 'fas fa-shield-alt',
    'mutfak' => 'fas fa-utensils',
    'diğer' => 'fas fa-ellipsis-h'
];

// Kategori isimleri
$category_names = [
    'teknik' => 'Teknik Ekipmanlar',
    'konfor' => 'Konfor ve İklimlendirme',
    'mobilya' => 'Mobilya ve Ekipmanlar',
    'erişim' => 'Erişilebilirlik',
    'guvenlik' => 'Güvenlik',
    'mutfak' => 'Mutfak ve Servis',
    'diğer' => 'Diğer Özellikler'
];
?>

<!-- Salon Formu -->
<div class="bg-white shadow-xl rounded-xl overflow-hidden">
    <!-- Form Başlığı -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-door-open text-white text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-medium text-white">
                        <?php echo $is_edit ? 'Salon Düzenle' : 'Yeni Salon Ekle'; ?>
                    </h3>
                    <p class="text-blue-100 text-sm">
                        <?php echo $is_edit ? 'Salon bilgilerini güncelleyin' : 'Yeni salon ekleyin ve özelliklerini belirleyin'; ?>
                    </p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <button type="button" onclick="window.history.back()" 
                        class="bg-blue-500 bg-opacity-20 text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-opacity-30 transition">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Geri
                </button>
            </div>
        </div>
    </div>
    
    <form method="POST" class="space-y-0">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <!-- Temel Bilgiler -->
        <div class="px-6 py-6 border-b border-gray-200">
            <h4 class="text-md font-medium text-gray-900 mb-4 flex items-center">
                <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                Temel Bilgiler
            </h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2">
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag text-gray-400 mr-1"></i>
                        Salon Adı <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo escape($room['name'] ?? ''); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="Örn: Konferans Salonu A">
                </div>
                
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building text-gray-400 mr-1"></i>
                        Salon Tipi <span class="text-red-500">*</span>
                    </label>
                    <select id="type" name="type" required
                            class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <option value="">Seçiniz...</option>
                        <option value="konferans" <?php echo ($room['type'] ?? '') === 'konferans' ? 'selected' : ''; ?>>
                            🏛️ Konferans Salonu
                        </option>
                        <option value="toplanti" <?php echo ($room['type'] ?? '') === 'toplanti' ? 'selected' : ''; ?>>
                            💼 Toplantı Odası
                        </option>
                        <option value="senato" <?php echo ($room['type'] ?? '') === 'senato' ? 'selected' : ''; ?>>
                            🏛️ Senato Odası
                        </option>
                        <option value="laboratuvar" <?php echo ($room['type'] ?? '') === 'laboratuvar' ? 'selected' : ''; ?>>
                            🔬 Laboratuvar
                        </option>
                        <option value="sinif" <?php echo ($room['type'] ?? '') === 'sinif' ? 'selected' : ''; ?>>
                            📚 Derslik
                        </option>
                        <option value="workshop" <?php echo ($room['type'] ?? '') === 'workshop' ? 'selected' : ''; ?>>
                            🛠️ Workshop Alanı
                        </option>
                        <option value="diger" <?php echo ($room['type'] ?? '') === 'diger' ? 'selected' : ''; ?>>
                            📦 Diğer
                        </option>
                    </select>
                </div>
                
                <div>
                    <label for="capacity" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users text-gray-400 mr-1"></i>
                        Kapasite <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="capacity" name="capacity" required min="1" max="1000"
                           value="<?php echo escape($room['capacity'] ?? ''); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="Kişi sayısı">
                </div>
                
                <div>
                    <label for="building" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building text-gray-400 mr-1"></i>
                        Bina
                    </label>
                    <input type="text" id="building" name="building"
                           value="<?php echo escape($room['building'] ?? ''); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="Örn: Merkez Bina">
                </div>
                
                <div>
                    <label for="floor" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-layer-group text-gray-400 mr-1"></i>
                        Kat
                    </label>
                    <input type="text" id="floor" name="floor"
                           value="<?php echo escape($room['floor'] ?? ''); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="Örn: Kat 2">
                </div>
            </div>
            
            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-align-left text-gray-400 mr-1"></i>
                    Açıklama
                </label>
                <textarea id="description" name="description" rows="3"
                          class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                          placeholder="Salonun özellikleri, kullanım amacı vb."><?php echo escape($room['description'] ?? ''); ?></textarea>
            </div>
        </div>
        
        <!-- Rezervasyon Kısıtlamaları -->
        <div class="px-6 py-6 border-b border-gray-200 bg-gray-50">
            <h4 class="text-md font-medium text-gray-900 mb-4 flex items-center">
                <i class="fas fa-clock text-blue-500 mr-2"></i>
                Rezervasyon Kısıtlamaları
            </h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="min_booking_hours" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock text-gray-400 mr-1"></i>
                        Minimum Süre (Saat)
                    </label>
                    <input type="number" id="min_booking_hours" name="min_booking_hours" 
                           min="1" max="24"
                           value="<?php echo escape($room['min_booking_hours'] ?? '1'); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="1">
                </div>
                
                <div>
                    <label for="max_booking_hours" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-hourglass-half text-gray-400 mr-1"></i>
                        Maksimum Süre (Saat)
                    </label>
                    <input type="number" id="max_booking_hours" name="max_booking_hours" 
                           min="1" max="24"
                           value="<?php echo escape($room['max_booking_hours'] ?? '8'); ?>"
                           class="mt-1 block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           placeholder="8">
                </div>
            </div>
        </div>
        
        <!-- Özellikler -->
        <div class="px-6 py-6">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-md font-medium text-gray-900 flex items-center">
                    <i class="fas fa-list-check text-purple-500 mr-2"></i>
                    Salon Özellikleri
                </h4>
                <button type="button" onclick="openFeatureModal()" 
                        class="bg-purple-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-purple-700 transition">
                    <i class="fas fa-plus mr-1"></i>
                    Yeni Özellik Ekle
                </button>
            </div>
            
            <?php if (!empty($features_by_category)): ?>
                <div class="space-y-6">
                    <?php foreach ($features_by_category as $category => $category_features): ?>
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <h5 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                                <i class="<?php echo $category_icons[$category] ?? 'fas fa-tag'; ?> text-gray-500 mr-2"></i>
                                <?php echo $category_names[$category] ?? ucfirst($category); ?>
                                <span class="ml-2 text-xs text-gray-500">(<?php echo count($category_features); ?> özellik)</span>
                            </h5>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                <?php foreach ($category_features as $feature): ?>
                                    <label class="flex items-center p-3 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition">
                                        <input type="checkbox" name="features[]" value="<?php echo $feature['id']; ?>"
                                               <?php echo in_array($feature['id'], $selected_features) ? 'checked' : ''; ?>
                                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                        <div class="ml-3 flex-1">
                                            <div class="flex items-center">
                                                <i class="<?php echo $feature['icon']; ?> text-gray-400 mr-2"></i>
                                                <span class="text-sm font-medium text-gray-900"><?php echo escape($feature['name']); ?></span>
                                            </div>
                                            <?php if ($feature['description']): ?>
                                                <p class="text-xs text-gray-500 mt-1"><?php echo escape($feature['description']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $color_themes[$feature['color']] ?? $color_themes['gray']; ?>">
                                            <?php echo ucfirst($feature['color']); ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                    <i class="fas fa-inbox text-gray-400 text-4xl mb-3"></i>
                    <p class="text-gray-500">Henüz özellik eklenmemiş.</p>
                    <button type="button" onclick="openFeatureModal()" 
                            class="mt-3 bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700 transition">
                        <i class="fas fa-plus mr-1"></i>
                        İlk Özelliği Ekle
                    </button>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Form Butonları -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo ($room['is_active'] ?? 1) ? 'checked' : ''; ?>
                               class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                        <span class="ml-2 text-sm text-gray-700">
                            <i class="fas fa-check-circle text-green-500 mr-1"></i>
                            Salon Aktif
                        </span>
                    </label>
                </div>
                
                <div class="flex items-center space-x-3">
                    <button type="button" onclick="window.history.back()" 
                            class="bg-gray-300 text-gray-700 px-6 py-2 rounded-md text-sm font-medium hover:bg-gray-400 transition">
                        <i class="fas fa-times mr-1"></i>
                        İptal
                    </button>
                    <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-2 rounded-md text-sm font-medium hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-1"></i>
                        <?php echo $is_edit ? 'Güncelle' : 'Kaydet'; ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Özellik Ekleme Modalı -->
<div id="featureModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Yeni Özellik Ekle</h3>
            </div>
            
            <form id="featureForm" class="px-6 py-4">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Özellik Adı</label>
                        <input type="text" id="featureName" required
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">İkon</label>
                        <select id="featureIcon" 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="fas fa-check">✓ Check</option>
                            <option value="fas fa-star">⭐ Star</option>
                            <option value="fas fa-heart">❤️ Heart</option>
                            <option value="fas fa-bolt">⚡ Bolt</option>
                            <option value="fas fa-crown">👑 Crown</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Kategori</label>
                        <select id="featureCategory" 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="teknik">Teknik Ekipmanlar</option>
                            <option value="konfor">Konfor ve İklimlendirme</option>
                            <option value="mobilya">Mobilya ve Ekipmanlar</option>
                            <option value="erişim">Erişilebilirlik</option>
                            <option value="guvenlik">Güvenlik</option>
                            <option value="mutfak">Mutfak ve Servis</option>
                            <option value="diğer">Diğer</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Renk</label>
                        <select id="featureColor" 
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="blue">Mavi</option>
                            <option value="green">Yeşil</option>
                            <option value="purple">Mor</option>
                            <option value="red">Kırmızı</option>
                            <option value="yellow">Sarı</option>
                            <option value="gray">Gri</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Açıklama</label>
                        <textarea id="featureDescription" rows="2"
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                </div>
            </form>
            
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end space-x-3">
                <button type="button" onclick="closeFeatureModal()" 
                        class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md text-sm font-medium hover:bg-gray-400">
                    İptal
                </button>
                <button type="button" onclick="addFeature()" 
                        class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700">
                    Ekle
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openFeatureModal() {
    document.getElementById('featureModal').classList.remove('hidden');
}

function closeFeatureModal() {
    document.getElementById('featureModal').classList.add('hidden');
    document.getElementById('featureForm').reset();
}

function addFeature() {
    const name = document.getElementById('featureName').value;
    const icon = document.getElementById('featureIcon').value;
    const category = document.getElementById('featureCategory').value;
    const color = document.getElementById('featureColor').value;
    const description = document.getElementById('featureDescription').value;
    
    if (!name) {
        alert('Özellik adı zorunludur.');
        return;
    }
    
    const formData = new FormData();
    formData.append('name', name);
    formData.append('icon', icon);
    formData.append('category', category);
    formData.append('color', color);
    formData.append('description', description);
    formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
    
    fetch('ajax/add_feature.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Özellik başarıyla eklendi.');
            location.reload();
        } else {
            showErrorMessage(data.error || 'Özellik eklenemedi.');
        }
    })
    .catch(error => {
        showErrorMessage('Bir hata oluştu.');
    });
    
    closeFeatureModal();
}
</script>
