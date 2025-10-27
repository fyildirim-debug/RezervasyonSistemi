<?php
$page_title = "Kayıt Ol";
$page_header = "Kayıt Ol";
$page_description = "Davet linkinizle sisteme kayıt olun";

require_once 'header.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('index.php');
}

// Token kontrolü
$token = $_GET['token'] ?? '';
$user_id = null;
$invite = null;
$using_link_invite = false;

if (!$token) {
    setFlashMessage('error', 'Geçersiz davet linki.');
    redirect('login.php');
}

// Önce klasik kullanıcı-davet tokenını dene
$user_id = verifyInviteToken($token);
if (!$user_id) {
    // E-posta istemeyen link daveti kontrol et
    $invite = getInviteByToken($token);
    if ($invite) {
        $using_link_invite = true;
    } else {
        setFlashMessage('error', 'Davet linki geçersiz veya süresi dolmuş.');
        redirect('login.php');
    }
}

// Kullanıcı bilgileri (klasik davet akışı)
$user = $user_id ? getUser($user_id) : null;
if ($user_id && !$user) {
    setFlashMessage('error', 'Kullanıcı bulunamadı.');
    redirect('login.php');
}

// POST işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name'] ?? '');
    $email_input = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // CSRF token kontrolü
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.');
    } elseif (empty($name) || empty($password) || empty($password_confirm) || ($using_link_invite && empty($email_input))) {
        setFlashMessage('error', 'Lütfen tüm alanları doldurun.');
    } elseif ($using_link_invite && !filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        setFlashMessage('error', 'Geçerli bir e-posta adresi girin.');
    } elseif (strlen($password) < 6) {
        setFlashMessage('error', 'Şifre en az 6 karakter olmalıdır.');
    } elseif ($password !== $password_confirm) {
        setFlashMessage('error', 'Şifreler eşleşmiyor.');
    } else {
        try {
            $pdo = getDB();
            
            // Şifreyi hash'le
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            if ($using_link_invite) {
                // E-posta benzersizlik kontrolü
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email_input]);
                if ($stmt->fetch()) {
                    setFlashMessage('error', 'Bu e-posta adresi zaten kayıtlı.');
                } else {
                    // Davet bilgilerine göre yeni kullanıcı oluştur
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, unit_id, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->execute([$name, $email_input, $hashed_password, $invite['role'], $invite['unit_id']]);
                    $new_user_id = $pdo->lastInsertId();
                    
                    // Daveti tüket
                    $del = $pdo->prepare("DELETE FROM invites WHERE token = ?");
                    $del->execute([$token]);
                    
                    logAction('register', 'users', $new_user_id, 'Kullanıcı link daveti ile kayıt oldu');
                    setFlashMessage('success', 'Kaydınız başarıyla tamamlandı! Giriş yapabilirsiniz.');
                    redirect('login.php');
                }
            } else {
                // Klasik akış: mevcut kullanıcıyı tamamla
                $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ?, invite_token = NULL, invite_token_expires = NULL WHERE id = ?");
                $stmt->execute([$name, $hashed_password, $user_id]);
                logAction('register', 'users', $user_id, 'Kullanıcı kayıt oldu');
                setFlashMessage('success', 'Kaydınız başarıyla tamamlandı! Giriş yapabilirsiniz.');
                redirect('login.php');
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Kayıt sırasında bir hata oluştu. Lütfen tekrar deneyin.');
        }
    }
}
?>

<div class="min-h-[calc(100vh-4rem)] flex items-start justify-center bg-gray-50 pt-6 pb-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-6">
        <div>
            <div class="mx-auto h-10 w-10 flex items-center justify-center rounded-full bg-green-100">
                <i class="fas fa-user-plus text-green-600 text-xl"></i>
            </div>
            <h2 class="mt-2 text-center text-3xl font-extrabold text-gray-900">
                Kayıt Ol
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Davet linkinizle hesabınızı oluşturun
            </p>
        </div>
        
        <div class="bg-white border border-gray-100 shadow-lg rounded-xl p-6 sm:p-8">
        <form class="space-y-6" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <!-- Davet Bilgileri -->
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">
                            Davet Bilgileri
                        </h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <?php if ($using_link_invite): ?>
                                <?php $unitInfo = $invite['unit_id'] ? getUnit($invite['unit_id']) : null; ?>
                                <p><strong>Birim:</strong> <?php echo escape($unitInfo['name'] ?? '-'); ?></p>
                                <p><strong>Rol:</strong> <?php echo $invite['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı'; ?></p>
                                <p><strong>Son Kullanım:</strong> <?php echo formatDate($invite['expires_at'], 'd.m.Y H:i'); ?></p>
                            <?php else: ?>
                                <p><strong>E-posta:</strong> <?php echo escape($user['email']); ?></p>
                                <?php if ($user['unit_name']): ?>
                                    <p><strong>Birim:</strong> <?php echo escape($user['unit_name']); ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <?php if ($using_link_invite): ?>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">E-posta</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input id="email" name="email" type="email" required
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="kullanici@universite.edu.tr" value="<?php echo escape($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                <?php endif; ?>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Ad Soyad</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-user"></i>
                        </span>
                        <input id="name" name="name" type="text" required
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="Adınız ve soyadınız" value="<?php echo escape($_POST['name'] ?? ''); ?>">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Şifre</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input id="password" name="password" type="password" required
                               class="block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="En az 6 karakter">
                        <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p id="caps-password" class="mt-1 text-xs text-yellow-700 hidden"><i class="fas fa-exclamation-triangle mr-1"></i>Caps Lock açık olabilir.</p>
                    <p class="mt-1 text-xs text-gray-500">Şifreniz en az 6 karakter olmalıdır.</p>
                    <div class="mt-2">
                        <div class="text-xs text-gray-500 mb-1">Şifre Güçlüğü:</div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div id="password-strength" class="h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <div id="strength-text" class="text-xs mt-1"></div>
                    </div>
                </div>

                <div>
                    <label for="password_confirm" class="block text-sm font-medium text-gray-700">Şifre Tekrar</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input id="password_confirm" name="password_confirm" type="password" required
                               class="block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="Şifrenizi tekrar girin">
                        <button type="button" id="toggle-password-confirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p id="caps-password-confirm" class="mt-1 text-xs text-yellow-700 hidden"><i class="fas fa-exclamation-triangle mr-1"></i>Caps Lock açık olabilir.</p>
                </div>
            </div>

                    <div>
                        <button type="submit"
                                class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i class="fas fa-check group-hover:text-green-400 text-green-500"></i>
                            </span>
                            Kaydı Tamamla
                        </button>
                    </div>

                    <div class="text-center">
                        <p class="text-sm text-gray-600">
                            Zaten hesabınız var mı? 
                            <a href="login.php" class="font-medium text-blue-600 hover:text-blue-500">
                                Giriş yapın
                            </a>
                        </p>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
// Şifre görünür/gizle
document.getElementById('toggle-password')?.addEventListener('click', function() {
    const input = document.getElementById('password');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.innerHTML = `<i class="fas ${isPassword ? 'fa-eye-slash' : 'fa-eye'}"></i>`;
});

document.getElementById('toggle-password-confirm')?.addEventListener('click', function() {
    const input = document.getElementById('password_confirm');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.innerHTML = `<i class=\"fas ${isPassword ? 'fa-eye-slash' : 'fa-eye'}\"></i>`;
});

// CapsLock uyarısı
document.getElementById('password')?.addEventListener('keyup', function(e) {
    const caps = e.getModifierState && e.getModifierState('CapsLock');
    document.getElementById('caps-password')?.classList.toggle('hidden', !caps);
});
document.getElementById('password_confirm')?.addEventListener('keyup', function(e) {
    const caps = e.getModifierState && e.getModifierState('CapsLock');
    document.getElementById('caps-password-confirm')?.classList.toggle('hidden', !caps);
});
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('password-strength');
    const strengthText = document.getElementById('strength-text');
    
    let strength = 0;
    let strengthLabel = '';
    let strengthColor = '';
    
    if (password.length >= 6) strength += 25;
    if (password.length >= 10) strength += 25;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
    if (/[0-9]/.test(password)) strength += 12.5;
    if (/[^a-zA-Z0-9]/.test(password)) strength += 12.5;
    
    if (strength <= 25) {
        strengthLabel = 'Zayıf';
        strengthColor = 'bg-red-500';
    } else if (strength <= 50) {
        strengthLabel = 'Orta';
        strengthColor = 'bg-yellow-500';
    } else if (strength <= 75) {
        strengthLabel = 'İyi';
        strengthColor = 'bg-blue-500';
    } else {
        strengthLabel = 'Güçlü';
        strengthColor = 'bg-green-500';
    }
    
    strengthBar.style.width = strength + '%';
    strengthBar.className = 'h-2 rounded-full transition-all duration-300 ' + strengthColor;
    strengthText.textContent = strengthLabel;
    strengthText.className = 'text-xs mt-1 ' + strengthColor.replace('bg-', 'text-');
});
</script>

<?php require_once 'footer.php'; ?>
