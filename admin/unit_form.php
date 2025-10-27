<?php
// Form verileri
$unit = null;
$is_edit = false;

if ($action === 'edit' && $unit_id) {
    $stmt = getDB()->prepare("SELECT * FROM units WHERE id = ?");
    $stmt->execute([$unit_id]);
    $unit = $stmt->fetch();
    
    if (!$unit) {
        setFlashMessage('error', 'Birim bulunamadı.');
        redirect('units.php');
    }
    $is_edit = true;
}
?>

<!-- Birim Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            <?php echo $is_edit ? 'Birim Düzenle' : 'Yeni Birim Ekle'; ?>
        </h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">
                        Birim Adı <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo escape($unit['name'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="Örn: Mühendislik Fakültesi">
                    <p class="mt-1 text-xs text-gray-500">
                        Kurumsal birimin adı (fakülte, rektörlük, vb.)
                    </p>
                </div>
                
                <div>
                    <label for="weekly_limit" class="block text-sm font-medium text-gray-700">
                        Haftalık Rezervasyon Limiti <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="weekly_limit" name="weekly_limit" required min="1" max="50"
                           value="<?php echo $unit['weekly_limit'] ?? 5; ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">
                        Bu birime ait kullanıcıların haftalık yapabileceği maksimum rezervasyon sayısı (1-50)
                    </p>
                </div>
            </div>
            
            <!-- Limit Bilgisi -->
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">
                            Haftalık Limit Nedir?
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <p>Haftalık limit, bir birime ait tüm kullanıcıların bir hafta içinde yapabileceği toplam rezervasyon sayısını sınırlar.</p>
                            <ul class="list-disc list-inside mt-2 space-y-1">
                                <li>Limit, birimdeki tüm kullanıcılar için geçerlidir</li>
                                <li>Haftalık periyot Pazartesi günü başlar</li>
                                <li>Limit dolduğunda yeni rezervasyon talepleri kabul edilmez</li>
                                <li>Yöneticiler limiti istedikleri zaman değiştirebilir</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($is_edit): ?>
                <!-- Birim İstatistikleri -->
                <div class="bg-gray-50 border border-gray-200 rounded-md p-4">
                    <h4 class="text-sm font-medium text-gray-900 mb-3">Birim İstatistikleri</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600">
                                <?php
                                $stmt = getDB()->prepare("SELECT COUNT(*) as count FROM users WHERE unit_id = ? AND is_active = 1");
                                $stmt->execute([$unit['id']]);
                                echo $stmt->fetch()['count'];
                                ?>
                            </div>
                            <div class="text-gray-600">Aktif Kullanıcı</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600">
                                <?php
                                $stmt = getDB()->prepare("
                                    SELECT COUNT(*) as count FROM reservations r 
                                    JOIN users u ON r.user_id = u.id 
                                    WHERE u.unit_id = ? AND r.status = 'approved'
                                    AND r.date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                    AND r.date_start <= NOW()
                                ");
                                $stmt->execute([$unit['id']]);
                                echo $stmt->fetch()['count'];
                                ?>
                            </div>
                            <div class="text-gray-600">Bu Haftaki Kullanım</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-purple-600">
                                <?php
                                $stmt = getDB()->prepare("
                                    SELECT COUNT(*) as count FROM reservations r 
                                    JOIN users u ON r.user_id = u.id 
                                    WHERE u.unit_id = ? AND r.status = 'approved'
                                ");
                                $stmt->execute([$unit['id']]);
                                echo $stmt->fetch()['count'];
                                ?>
                            </div>
                            <div class="text-gray-600">Toplam Rezervasyon</div>
                        </div>
                    </div>
                </div>
                
                <!-- Kullanıcı Listesi -->
                <div class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-medium text-gray-900 mb-3">Birim Kullanıcıları</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Kullanıcı
                                    </th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        E-posta
                                    </th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Rol
                                    </th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Son Giriş
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php
                                $stmt = getDB()->prepare("
                                    SELECT id, name, email, role, last_login 
                                    FROM users 
                                    WHERE unit_id = ? 
                                    ORDER BY name
                                ");
                                $stmt->execute([$unit['id']]);
                                $unit_users = $stmt->fetchAll();
                                
                                if (!empty($unit_users)):
                                    foreach ($unit_users as $user):
                                ?>
                                        <tr>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <?php echo escape($user['name']); ?>
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo escape($user['email']); ?>
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                <?php if ($user['role'] === 'admin'): ?>
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        Yönetici
                                                    </span>
                                                <?php else: ?>
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                        Kullanıcı
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo $user['last_login'] ? formatDate($user['last_login'], 'd.m.Y H:i') : '-'; ?>
                                            </td>
                                        </tr>
                                <?php
                                    endforeach;
                                else:
                                ?>
                                    <tr>
                                        <td colspan="4" class="px-4 py-4 text-center text-sm text-gray-500">
                                            Bu birime ait kullanıcı bulunmamaktadır.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <a href="units.php" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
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

<script>
// Haftalık limit değiştiğinde bilgi göster
document.getElementById('weekly_limit').addEventListener('input', function() {
    const value = parseInt(this.value);
    const info = document.createElement('div');
    info.className = 'mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800';
    
    if (value <= 5) {
        info.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i>Düşük limit: Kullanıcılar sınırlı sayıda rezervasyon yapabilir.';
    } else if (value <= 15) {
        info.innerHTML = '<i class="fas fa-info-circle mr-1"></i>Orta limit: Dengeli rezervasyon kullanımı için uygun.';
    } else {
        info.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Yüksek limit: Kullanıcılar daha fazla rezervasyon yapabilir.';
    }
    
    // Önceki bilgiyi kaldır
    const existingInfo = this.parentNode.querySelector('.bg-yellow-50');
    if (existingInfo) {
        existingInfo.remove();
    }
    
    this.parentNode.appendChild(info);
});
</script>
