<!-- Hızlı İşlemler -->
<div class="bg-white shadow rounded-lg mb-6">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Kullanıcılar
            </h3>
            <a href="users.php?action=invite" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                <i class="fas fa-user-plus mr-2"></i>
                Kullanıcı Davet Et
            </a>
        </div>
        
        <!-- Filtreler -->
        <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
            <div class="flex items-center space-x-4">
                <label for="filter-role" class="text-sm font-medium text-gray-700">
                    Rol:
                </label>
                <select id="filter-role" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <option value="admin">Yönetici</option>
                    <option value="user">Kullanıcı</option>
                </select>
                
                <label for="filter-status" class="text-sm font-medium text-gray-700">
                    Durum:
                </label>
                <select id="filter-status" class="block w-32 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <option value="1">Aktif</option>
                    <option value="0">Pasif</option>
                </select>
                
                <label for="filter-unit" class="text-sm font-medium text-gray-700">
                    Birim:
                </label>
                <select id="filter-unit" class="block w-40 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Tümü</option>
                    <?php
                    $units = getAllUnits();
                    foreach ($units as $unit):
                    ?>
                        <option value="<?php echo $unit['id']; ?>"><?php echo escape($unit['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex items-center space-x-2">
                <div class="relative">
                    <input type="text" id="search-input" placeholder="Kullanıcı ara..." 
                           class="block w-64 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kullanıcı Listesi -->
<div class="bg-white shadow rounded-lg">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" id="users-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kullanıcı
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        E-posta
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Rol
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Birim
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Kayıt Tarihi
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Son Giriş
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
                try {
                    $pdo = getDB();
                    $stmt = $pdo->query("
                        SELECT u.*, unit.name as unit_name 
                        FROM users u 
                        LEFT JOIN units unit ON u.unit_id = unit.id 
                        ORDER BY u.created_at DESC
                    ");
                    $users = $stmt->fetchAll();
                    
                    if (!empty($users)):
                        foreach ($users as $user):
                ?>
                            <tr class="user-row" 
                                data-role="<?php echo $user['role']; ?>" 
                                data-status="<?php echo $user['is_active']; ?>" 
                                data-unit="<?php echo $user['unit_id']; ?>"
                                data-name="<?php echo strtolower($user['name']); ?>"
                                data-email="<?php echo strtolower($user['email']); ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div class="h-10 w-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-medium">
                                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo escape($user['name']); ?>
                                            </div>
                                            <?php if ($user['invite_token']): ?>
                                                <div class="text-xs text-yellow-600">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    Davet bekliyor
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo escape($user['email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo escape($user['unit_name'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDate($user['created_at'], 'd.m.Y'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $user['last_login'] ? formatDate($user['last_login'], 'd.m.Y H:i') : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($user['is_active']): ?>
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
                                        <?php if (!$user['invite_token']): ?>
                                            <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" 
                                               class="text-blue-600 hover:text-blue-900" title="Düzenle">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo escape($user['name']); ?>')" 
                                                    class="text-yellow-600 hover:text-yellow-900" title="Şifre Sıfırla">
                                                <i class="fas fa-key"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo escape($user['name']); ?>')" 
                                                    class="text-red-600 hover:text-red-900" title="Sil">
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
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-users text-4xl mb-4"></i>
                                    <p class="text-lg font-medium">Henüz kullanıcı bulunmamaktadır.</p>
                                    <p class="text-sm mt-1">İlk kullanıcıyı davet etmek için yukarıdaki butonu kullanın.</p>
                                </div>
                            </td>
                        </tr>
                <?php
                    endif;
                } catch (PDOException $e) {
                    echo '<tr><td colspan="8" class="px-6 py-4 text-center text-red-500">Kullanıcılar yüklenirken hata oluştu.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Filtreleme ve arama
document.getElementById('filter-role').addEventListener('change', filterUsers);
document.getElementById('filter-status').addEventListener('change', filterUsers);
document.getElementById('filter-unit').addEventListener('change', filterUsers);
document.getElementById('search-input').addEventListener('input', filterUsers);

function filterUsers() {
    const roleFilter = document.getElementById('filter-role').value;
    const statusFilter = document.getElementById('filter-status').value;
    const unitFilter = document.getElementById('filter-unit').value;
    const searchFilter = document.getElementById('search-input').value.toLowerCase();
    
    const rows = document.querySelectorAll('.user-row');
    
    rows.forEach(row => {
        const role = row.dataset.role;
        const status = row.dataset.status;
        const unit = row.dataset.unit;
        const name = row.dataset.name;
        const email = row.dataset.email;
        
        let show = true;
        
        if (roleFilter && role !== roleFilter) {
            show = false;
        }
        
        if (statusFilter && status !== statusFilter) {
            show = false;
        }
        
        if (unitFilter && unit !== unitFilter) {
            show = false;
        }
        
        if (searchFilter && !name.includes(searchFilter) && !email.includes(searchFilter)) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
}

// Kullanıcı silme
function deleteUser(userId, userName) {
    showConfirmModal(
        'Kullanıcıyı Sil',
        `"${userName}" kullanıcısını silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.`,
        function() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'users.php?action=delete&id=' + userId;
            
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
