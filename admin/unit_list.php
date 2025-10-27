<!-- Hızlı İşlemler -->
<div class="bg-white shadow rounded-lg mb-6">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Kurumsal Birimler
            </h3>
            <a href="units.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>
                Yeni Birim Ekle
            </a>
        </div>
        
        <div class="mt-4">
            <p class="text-sm text-gray-600">
                Birimler, kullanıcıların kurumsal yapıdaki yerini belirtir ve her birimin haftalık rezervasyon limiti bulunur.
            </p>
        </div>
    </div>
</div>

<!-- Birim Listesi -->
<div class="bg-white shadow rounded-lg">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Birim Adı
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Haftalık Limit
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kullanıcı Sayısı
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Bu Haftaki Kullanım
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Oluşturulma Tarihi
                    </th>
                    <th class="relative px-6 py-3">
                        <span class="sr-only">İşlemler</span>
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php
                try {
                    $pdo = getDB();
                    $stmt = $pdo->query("
                        SELECT u.*, 
                               (SELECT COUNT(*) FROM users WHERE unit_id = u.id AND is_active = 1) as user_count,
                               (SELECT COUNT(*) FROM reservations r 
                                JOIN users us ON r.user_id = us.id 
                                WHERE us.unit_id = u.id 
                                AND r.status = 'approved' 
                                AND r.date_start >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                AND r.date_start <= NOW()) as weekly_usage
                        FROM units u 
                        ORDER BY u.name
                    ");
                    $units = $stmt->fetchAll();
                    
                    if (!empty($units)):
                        foreach ($units as $unit):
                            $usage_percentage = $unit['weekly_limit'] > 0 ? 
                                round(($unit['weekly_usage'] / $unit['weekly_limit']) * 100, 1) : 0;
                            
                            $usage_color = $usage_percentage >= 90 ? 'red' : 
                                          ($usage_percentage >= 70 ? 'yellow' : 'green');
                ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div class="h-10 w-10 rounded-full bg-purple-500 flex items-center justify-center text-white font-medium">
                                                <i class="fas fa-building"></i>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo escape($unit['name']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <span class="text-sm text-gray-900"><?php echo $unit['weekly_limit']; ?></span>
                                        <span class="text-xs text-gray-500 ml-1">rezervasyon</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <span class="text-sm text-gray-900"><?php echo $unit['user_count']; ?></span>
                                        <span class="text-xs text-gray-500 ml-1">kullanıcı</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <div class="flex-1">
                                            <div class="flex items-center justify-between text-xs text-gray-600 mb-1">
                                                <span><?php echo $unit['weekly_usage']; ?> / <?php echo $unit['weekly_limit']; ?></span>
                                                <span><?php echo $usage_percentage; ?>%</span>
                                            </div>
                                            <div class="w-full bg-gray-200 rounded-full h-2">
                                                <div class="bg-<?php echo $usage_color; ?>-500 h-2 rounded-full transition-all duration-300" 
                                                     style="width: <?php echo min(100, $usage_percentage); ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDate($unit['created_at'], 'd.m.Y'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex items-center justify-end space-x-2">
                                        <a href="units.php?action=edit&id=<?php echo $unit['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900" title="Düzenle">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($unit['user_count'] == 0): ?>
                                            <button onclick="deleteUnit(<?php echo $unit['id']; ?>, '<?php echo escape($unit['name']); ?>')" 
                                                    class="text-red-600 hover:text-red-900" title="Sil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="text-gray-400 cursor-not-allowed" 
                                                    title="Kullanıcı olduğu için silinemez">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                <?php
                        endforeach;
                    else:
                ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-building text-4xl mb-4"></i>
                                    <p class="text-lg font-medium">Henüz birim bulunmamaktadır.</p>
                                    <p class="text-sm mt-1">İlk birimi eklemek için yukarıdaki butonu kullanın.</p>
                                </div>
                            </td>
                        </tr>
                <?php
                    endif;
                } catch (PDOException $e) {
                    echo '<tr><td colspan="6" class="px-6 py-4 text-center text-red-500">Birimler yüklenirken hata oluştu.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- İstatistik Özeti -->
<div class="bg-white shadow rounded-lg mt-6">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Birim İstatistikleri
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600">
                    <?php echo count($units ?? []); ?>
                </div>
                <div class="text-sm text-gray-500">Toplam Birim</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600">
                    <?php
                    $total_users = 0;
                    foreach ($units ?? [] as $unit) {
                        $total_users += $unit['user_count'];
                    }
                    echo $total_users;
                    ?>
                </div>
                <div class="text-sm text-gray-500">Toplam Kullanıcı</div>
            </div>
            
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600">
                    <?php
                    $total_limit = 0;
                    foreach ($units ?? [] as $unit) {
                        $total_limit += $unit['weekly_limit'];
                    }
                    echo $total_limit;
                    ?>
                </div>
                <div class="text-sm text-gray-500">Toplam Haftalık Limit</div>
            </div>
        </div>
    </div>
</div>

<script>
// Birim silme
function deleteUnit(unitId, unitName) {
    showConfirmModal(
        'Birim Sil',
        `"${unitName}" birimini silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'units.php?action=delete&id=' + unitId;
            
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
