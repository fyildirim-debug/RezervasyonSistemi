<?php
$page_title = "Giriş Yap";
$page_header = "Giriş Yap";
$page_description = "Rezervasyon sistemine giriş yapın";

require_once 'header.php';

// Eğer kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    redirect('index.php');
}

// POST işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // CSRF token kontrolü
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.');
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("
                SELECT u.*, unit.name as unit_name 
                FROM users u 
                LEFT JOIN units unit ON u.unit_id = unit.id 
                WHERE u.email = ? AND u.is_active = 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Giriş başarılı - session oluştur
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_unit_id'] = $user['unit_id'];
                $_SESSION['user_unit_name'] = $user['unit_name'];
                
                // Son giriş tarihini güncelle
                $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update_stmt->execute([$user['id']]);
                
                // Log kaydı
                logAction('login', 'users', $user['id'], 'Kullanıcı giriş yaptı');
                
                // Remember me işlemi
                if ($remember) {
                    $token = generateRandomString(64);
                    $expires = time() + (30 * 24 * 60 * 60); // 30 gün
                    
                    setcookie('remember_token', $token, $expires, '/', '', false, true);
                    
                    // Veritabanına token kaydet
                    $token_stmt = $pdo->prepare("UPDATE users SET remember_token = ?, remember_token_expires = ? WHERE id = ?");
                    $token_stmt->execute([$token, date('Y-m-d H:i:s', $expires), $user['id']]);
                }
                
                setFlashMessage('success', 'Hoş geldiniz, ' . $user['name'] . '!');
                redirect('index.php');
                
            } else {
                setFlashMessage('error', 'E-posta veya şifre hatalı.');
            }
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'Giriş yapılırken bir hata oluştu. Lütfen tekrar deneyin.');
        }
    }
}

// Remember me kontrolü
if (isset($_COOKIE['remember_token']) && !isLoggedIn()) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE remember_token = ? 
            AND remember_token_expires > NOW() 
            AND is_active = 1
        ");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Otomatik giriş
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_unit_id'] = $user['unit_id'];
            $_SESSION['user_unit_name'] = getUnit($user['unit_id'])['name'] ?? null;
            
            // Son giriş tarihini güncelle
            $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update_stmt->execute([$user['id']]);
            
            // Log kaydı
            logAction('auto_login', 'users', $user['id'], 'Otomatik giriş yapıldı');
            
            redirect('index.php');
        } else {
            // Token geçersiz, cookie sil
            setcookie('remember_token', '', time() - 3600, '/');
        }
    } catch (PDOException $e) {
        // Hata durumunda sessizce geç
    }
}
?>

<div class="min-h-[calc(100vh-4rem)] flex items-start justify-center bg-gray-50 pt-6 pb-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <div class="mx-auto h-10 w-10 flex items-center justify-center rounded-full bg-blue-100">
                <i class="fas fa-calendar-check text-blue-600 text-xl"></i>
            </div>
            <h2 class="mt-2 text-center text-3xl font-extrabold text-gray-900">
                Rezervasyon Sistemi
            </h2>
            <p class="mt-1 text-center text-sm text-gray-600">
                Üniversite salon yönetim paneli
            </p>
        </div>

        <div class="bg-white border border-gray-100 shadow-lg rounded-xl p-6 sm:p-8">
        <form class="space-y-6" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="space-y-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">E-posta adresi</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input id="email" name="email" type="email" autocomplete="email" required
                               class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="kullanici@universite.edu.tr" value="<?php echo escape($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Şifre</label>
                    <div class="mt-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               class="block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="Şifrenizi girin">
                        <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p id="caps-password" class="mt-1 text-xs text-yellow-700 hidden"><i class="fas fa-exclamation-triangle mr-1"></i>Caps Lock açık olabilir.</p>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember" name="remember" type="checkbox"
                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="remember" class="ml-2 block text-sm text-gray-900">
                        Beni hatırla
                    </label>
                </div>

                <div class="text-sm">
                    <a href="forgot-password.php" class="font-medium text-blue-600 hover:text-blue-500">
                        Şifrenizi mi unuttunuz?
                    </a>
                </div>
            </div>

            <div>
                <button type="submit"
                        class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-lock group-hover:text-blue-400 text-blue-500"></i>
                    </span>
                    Giriş Yap
                </button>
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

// CapsLock uyarısı
document.getElementById('password')?.addEventListener('keyup', function(e) {
    const caps = e.getModifierState && e.getModifierState('CapsLock');
    const warn = document.getElementById('caps-password');
    if (!warn) return;
    warn.classList.toggle('hidden', !caps);
});
</script>

<?php require_once 'footer.php'; ?>
