<?php
// Kullanıcı bilgilerini getir
$user = null;
if ($user_id) {
    $stmt = getDB()->prepare("
        SELECT u.*, unit.name as unit_name 
        FROM users u 
        LEFT JOIN units unit ON u.unit_id = unit.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        setFlashMessage('error', 'Kullanıcı bulunamadı.');
        redirect('users.php');
    }
}
?>

<!-- Kullanıcı Düzenleme Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Kullanıcı Düzenle
        </h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">
                        Ad Soyad <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo escape($user['name'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        E-posta Adresi <span class="text-red-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo escape($user['email'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700">
                        Kullanıcı Rolü
                    </label>
                    <select id="role" name="role" 
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                            <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                        <option value="user" <?php echo ($user['role'] ?? '') === 'user' ? 'selected' : ''; ?>>Kullanıcı</option>
                        <option value="admin" <?php echo ($user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Yönetici</option>
                    </select>
                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                        <p class="mt-1 text-xs text-gray-500">
                            Kendi rolünüzü değiştiremezsiniz.
                        </p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label for="unit_id" class="block text-sm font-medium text-gray-700">
                        Birim <span class="text-red-500">*</span>
                    </label>
                    <select id="unit_id" name="unit_id" required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="">Birim seçin</option>
                        <?php
                        $units = getAllUnits();
                        foreach ($units as $unit):
                        ?>
                            <option value="<?php echo $unit['id']; ?>" <?php echo ($user['unit_id'] ?? '') == $unit['id'] ? 'selected' : ''; ?>>
                                <?php echo escape($unit['name']); ?> (Haftalık limit: <?php echo $unit['weekly_limit']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" value="1"
                           <?php echo $user['is_active'] ? 'checked' : ''; ?>
                           <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>
                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <span class="ml-2 text-sm text-gray-700">Aktif</span>
                </label>
                <p class="mt-1 text-xs text-gray-500">
                    Pasif kullanıcılar sisteme giriş yapamaz.
                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                        Kendi hesabınızı devre dışı bırakamazsınız.
                    <?php endif; ?>
                </p>
            </div>
            
            <!-- Kullanıcı Bilgileri -->
            <div class="bg-gray-50 border border-gray-200 rounded-md p-4">
                <h4 class="text-sm font-medium text-gray-900 mb-3">Kullanıcı Bilgileri</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="font-medium text-gray-700">Kayıt Tarihi:</span>
                        <span class="text-gray-500 ml-2"><?php echo formatDate($user['created_at'], 'd.m.Y H:i'); ?></span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Son Giriş:</span>
                        <span class="text-gray-500 ml-2"><?php echo $user['last_login'] ? formatDate($user['last_login'], 'd.m.Y H:i') : 'Henüz giriş yapılmadı'; ?></span>
                    </div>
                    <?php if ($user['invite_token']): ?>
                        <div class="md:col-span-2">
                            <span class="font-medium text-yellow-700">Davet Durumu:</span>
                            <span class="text-yellow-600 ml-2">
                                <i class="fas fa-clock mr-1"></i>
                                Davet bekliyor (<?php echo formatDate($user['invite_token_expires'], 'd.m.Y H:i'); ?>)
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- İstatistikler -->
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <h4 class="text-sm font-medium text-blue-900 mb-3">Rezervasyon İstatistikleri</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600">
                            <?php
                            $stmt = getDB()->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ?");
                            $stmt->execute([$user['id']]);
                            echo $stmt->fetch()['count'];
                            ?>
                        </div>
                        <div class="text-blue-700">Toplam Rezervasyon</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">
                            <?php
                            $stmt = getDB()->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ? AND status = 'approved'");
                            $stmt->execute([$user['id']]);
                            echo $stmt->fetch()['count'];
                            ?>
                        </div>
                        <div class="text-green-700">Onaylı Rezervasyon</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-yellow-600">
                            <?php echo getWeeklyReservationCount($user['id']); ?>
                        </div>
                        <div class="text-yellow-700">Bu Haftaki Rezervasyon</div>
                    </div>
                </div>
            </div>
            
            <!-- Hızlı İşlemler -->
            <?php if (!$user['invite_token'] && $user['id'] != $_SESSION['user_id']): ?>
                <div class="border-t border-gray-200 pt-4">
                    <h4 class="text-sm font-medium text-gray-900 mb-3">Hızlı İşlemler</h4>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo escape($user['name']); ?>')" 
                                class="inline-flex items-center px-3 py-1 border border-yellow-300 text-sm font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100 transition">
                            <i class="fas fa-key mr-1"></i>
                            Şifre Sıfırla
                        </button>
                        <a href="reservations.php?user_id=<?php echo $user['id']; ?>" 
                           class="inline-flex items-center px-3 py-1 border border-blue-300 text-sm font-medium rounded-md text-blue-700 bg-blue-50 hover:bg-blue-100 transition">
                            <i class="fas fa-calendar mr-1"></i>
                            Rezervasyonları Görüntüle
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <a href="users.php" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    İptal
                </a>
                <button type="submit" class="px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    Güncelle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Şifre sıfırlama
function resetPassword(userId, userName) {
    showConfirmModal(
        'Şifre Sıfırla',
        `"${userName}" kullanıcısının şifresini sıfırlamak istediğinizden emin misiniz? Yeni şifre otomatik olarak oluşturulacaktır.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'users.php?action=reset_password&id=' + userId;
            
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
