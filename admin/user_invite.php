<!-- Kullanıcı Davet Formu -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Yeni Kullanıcı Davet Et
        </h3>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        E-posta Adresi <span class="text-gray-400 text-xs">(opsiyonel)</span>
                    </label>
                    <input type="email" id="email" name="email"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                           placeholder="kullanici@universite.edu.tr">
                    <p class="mt-1 text-xs text-gray-500">
                        E-posta girmezseniz sistem bir <strong>davet linki</strong> üretir; linki kopyalayıp kullanıcıya siz iletirsiniz.
                    </p>
                </div>
                
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700">
                        Kullanıcı Rolü
                    </label>
                    <select id="role" name="role" 
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="user">Kullanıcı</option>
                        <option value="admin">Yönetici</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Yöneticiler tüm özellikleri yönetebilir.
                    </p>
                </div>
                
                <div class="md:col-span-2">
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
                            <option value="<?php echo $unit['id']; ?>">
                                <?php echo escape($unit['name']); ?> (Haftalık limit: <?php echo $unit['weekly_limit']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Kullanıcının bağlı olacağı kurumsal birim.
                    </p>
                </div>
            </div>
            
            <!-- Davet Bilgileri -->
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">
                            Davet Süreci
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <ol class="list-decimal list-inside space-y-1">
                                <li>Formu doldurup "Davet Oluştur" butonuna tıklayın</li>
                                <li>Sistem bir davet linki üretir</li>
                                <li>Linki kopyalayarak kullanıcıya iletin (e-posta/mesaj)</li>
                                <li>Kullanıcı link üzerinden kayıt olur</li>
                                <li>Kayıt sonrası giriş yapabilir</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <a href="users.php" class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                    İptal
                </a>
                <button type="submit" class="px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                    <i class="fas fa-link mr-2"></i>
                    Davet Oluştur
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (isset($_GET['token']) && $_GET['token']): ?>
    <?php 
        $token = $_GET['token'];
        $invite = getInviteByToken($token);
        if ($invite) {
            $base = (strpos($site_url, '//') === 0) ? ('https:' . $site_url) : $site_url;
            $invite_link = $base . 'register.php?token=' . $token;
            $unitInfo = $invite['unit_id'] ? getUnit($invite['unit_id']) : null;
            $roleLabel = $invite['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı';
            $expires = formatDate($invite['expires_at'], 'd.m.Y H:i');
            $inviter = escape($_SESSION['user_name'] ?? 'Sistem');
            $unitName = escape($unitInfo['name'] ?? '-');
            $message = "Konu: Rezervasyon Sistemi - Hesap Davetiyesi\n\nMerhaba,\n\n{$inviter} tarafından Rezervasyon Sistemi'ne davet edildiniz.\n\n🏢 Birim: {$unitName}\n👤 Yetki: {$roleLabel}\n\nHesabınızı oluşturmak için aşağıdaki linke tıklayın:\n🔗 {$invite_link}\n\n⚠ Bu davetiye {$expires} tarihine kadar geçerlidir.\n\nKayıt olurken e-posta adresinizi ve şifrenizi kendiniz belirleyeceksiniz.\nDavetiyeyi kabul ettikten sonra sisteme giriş yapabilirsiniz.\n\nİyi çalışmalar dileriz!\n\n---\nRezervasyon Sistemi";
        }
    ?>
    <?php if (!empty($invite)): ?>
    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mt-6">
        <h4 class="text-sm font-medium text-green-800 mb-3">Davet Linki Oluşturuldu</h4>
        <div class="space-y-3">
            <div class="flex items-center space-x-2">
                <input type="text" readonly value="<?php echo $invite_link; ?>" class="flex-1 px-3 py-2 border border-green-300 rounded-md bg-white text-sm">
                <button type="button" onclick="copyTextFrom('invite-link-text')" class="px-3 py-2 text-sm rounded-md border border-green-300 text-green-700 bg-white hover:bg-green-50">
                    Kopyala
                </button>
            </div>
            <input id="invite-link-text" type="hidden" value="<?php echo $invite_link; ?>">
            <label class="block text-sm font-medium text-green-800">Davet Metni</label>
            <textarea id="invite-message" readonly rows="10" class="w-full px-3 py-2 border border-green-300 rounded-md bg-white text-sm"><?php echo $message; ?></textarea>
            <div class="flex justify-end">
                <button type="button" onclick="copyTextFrom('invite-message')" class="px-3 py-2 text-sm rounded-md border border-green-300 text-green-700 bg-white hover:bg-green-50">
                    Davet Metnini Kopyala
                </button>
            </div>
        </div>
    </div>
    <?php else: ?>
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mt-6 text-sm text-red-700">Davet bulunamadı veya süresi dolmuş.</div>
    <?php endif; ?>
<?php endif; ?>

<!-- Davet Geçmişi -->
<div class="bg-white shadow rounded-lg mt-6">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Bekleyen Davetler
        </h3>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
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
                            Davet Tarihi
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Son Kullanım Tarihi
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
                        // Email ile davet edilen kullanıcılar (users tablosu)
                        $stmt = $pdo->query("\n                            SELECT u.*, unit.name as unit_name, 'users' as source \n                            FROM users u \n                            LEFT JOIN units unit ON u.unit_id = unit.id \n                            WHERE u.invite_token IS NOT NULL \n                            AND u.invite_token_expires > NOW() \n                            AND u.password IS NULL
                            ORDER BY u.created_at DESC
                        ");
                        $users_invites = $stmt->fetchAll();

                        // Link ile oluşturulan davetler (invites tablosu)
                        ensureInvitesTable();
                        $stmt2 = $pdo->query("\n                            SELECT i.*, unit.name as unit_name, 'invites' as source\n                            FROM invites i\n                            LEFT JOIN units unit ON i.unit_id = unit.id\n                            WHERE i.expires_at > NOW()\n                            ORDER BY i.created_at DESC\n                        ");
                        $link_invites = $stmt2->fetchAll();

                        $hasAny = (!empty($users_invites) || !empty($link_invites));
                        $base = (strpos($site_url, '//') === 0) ? ('https:' . $site_url) : $site_url;

                        if ($hasAny):
                            // Users tablosundan bekleyenler
                            foreach ($users_invites as $invite):
                                $invite_link = $base . 'register.php?token=' . $invite['invite_token'];
                    ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo escape($invite['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($invite['role'] === 'admin'): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Yönetici</span>
                                        <?php else: ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Kullanıcı</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo escape($invite['unit_name'] ?? '-'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($invite['created_at'], 'd.m.Y H:i'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($invite['invite_token_expires'], 'd.m.Y H:i'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button onclick="copyInviteLink('<?php echo $invite_link; ?>')" class="text-blue-600 hover:text-blue-900 mr-3" title="Davet Linkini Kopyala"><i class="fas fa-copy"></i></button>
                                        <button onclick="copyInviteText('<?php echo addslashes($invite_link); ?>','<?php echo escape($invite['email']); ?>','<?php echo formatDate($invite['invite_token_expires'], 'd.m.Y H:i'); ?>')" class="text-gray-600 hover:text-gray-900 mr-3" title="Davet Metnini Kopyala"><i class="fas fa-file-alt"></i></button>
                                        <button onclick="resendInvite(<?php echo (int)$invite['id']; ?>)" class="text-green-600 hover:text-green-900" title="Süreyi Uzat"><i class="fas fa-redo"></i></button>
                                    </td>
                                </tr>
                    <?php
                            endforeach;

                            // Invites tablosundan bekleyenler
                            foreach ($link_invites as $invite):
                                $invite_link = $base . 'register.php?token=' . $invite['token'];
                    ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">-</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($invite['role'] === 'admin'): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Yönetici</span>
                                        <?php else: ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Kullanıcı</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo escape($invite['unit_name'] ?? '-'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($invite['created_at'], 'd.m.Y H:i'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($invite['expires_at'], 'd.m.Y H:i'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button onclick="copyInviteLink('<?php echo $invite_link; ?>')" class="text-blue-600 hover:text-blue-900 mr-3" title="Davet Linkini Kopyala"><i class="fas fa-copy"></i></button>
                                        <button onclick="copyInviteText('<?php echo addslashes($invite_link); ?>','-','<?php echo formatDate($invite['expires_at'], 'd.m.Y H:i'); ?>')" class="text-gray-600 hover:text-gray-900" title="Davet Metnini Kopyala"><i class="fas fa-file-alt"></i></button>
                                    </td>
                                </tr>
                    <?php
                            endforeach;
                        else:
                    ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Bekleyen davet bulunmamaktadır.</td>
                            </tr>
                    <?php
                        endif;
                    } catch (PDOException $e) {
                        echo '<tr><td colspan="6" class="px-6 py-4 text-center text-red-500">Davetler yüklenirken hata oluştu.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Davet linkini kopyala
function copyInviteLink(link) {
    navigator.clipboard.writeText(link).then(function() {
        showNotification('Davet linki kopyalandı!', 'success');
    }).catch(function() {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = link;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        showNotification('Davet linki kopyalandı!', 'success');
    });
}

function copyTextFrom(elementId) {
    const el = document.getElementById(elementId);
    const text = el.tagName.toLowerCase() === 'textarea' || el.tagName.toLowerCase() === 'input' ? el.value : el.textContent;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => showNotification('Kopyalandı!', 'success')).catch(() => fallbackCopyText(text));
    } else {
        fallbackCopyText(text);
    }
}

// Davet metnini kopyala
function copyInviteText(link, email, expires) {
    const message = `Merhaba,

Sistemimize kayıt için size bir davet oluşturuldu.

Kayıt linki: ${link}
Son kullanım tarihi: ${expires}

Bu bağlantı üzerinden bilgilerinizi girerek kaydınızı tamamlayabilirsiniz.`;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(message).then(function() {
            showNotification('Davet metni kopyalandı!', 'success');
        }).catch(function() {
            fallbackCopyText(message);
        });
    } else {
        fallbackCopyText(message);
    }
}

function fallbackCopyText(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    document.body.appendChild(textArea);
    textArea.select();
    document.execCommand('copy');
    document.body.removeChild(textArea);
    showNotification('Davet metni kopyalandı!', 'success');
}

// Daveti yeniden gönder
function resendInvite(userId) {
    showConfirmModal(
        'Daveti Yeniden Gönder',
        'Bu davetin süresini uzatmak istediğinizden emin misiniz?',
        function() {
            ajaxRequest(
                '../ajax/resend_invite.php',
                'POST',
                `user_id=${userId}&csrf_token=<?php echo generateCSRFToken(); ?>`,
                function(response) {
                    showSuccessModal('Davet süresi başarıyla uzatıldı.');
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
