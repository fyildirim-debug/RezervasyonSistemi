<?php
$page_title = "Profil";
$page_header = "Profilim";
$page_description = "Kişisel bilgilerinizi yönetin";

require_once 'header.php';
requireLogin();

// Kullanıcı bilgilerini getir
$user = getUser($_SESSION['user_id']);
if (!$user) {
    setFlashMessage('error', 'Kullanıcı bulunamadı.');
    redirect('index.php');
}

// POST işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız.');
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $name = cleanInput($_POST['name'] ?? '');
            $email = cleanInput($_POST['email'] ?? '');
            
            if (empty($name) || empty($email)) {
                setFlashMessage('error', 'Lütfen tüm alanları doldurun.');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlashMessage('error', 'Geçerli bir e-posta adresi girin.');
            } else {
                try {
                    $pdo = getDB();
                    
                    // E-posta benzersizlik kontrolü (mevcut kullanıcı hariç)
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                    $stmt->execute([$email, $_SESSION['user_id']]);
                    
                    if ($stmt->fetch()) {
                        setFlashMessage('error', 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.');
                    } else {
                        // Kullanıcıyı güncelle
                        $stmt = $pdo->prepare("
                            UPDATE users 
                            SET name = ?, email = ? 
                            WHERE id = ?
                        ");
                        $stmt->execute([$name, $email, $_SESSION['user_id']]);
                        
                        // Session verilerini güncelle
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        
                        // Log kaydı
                        logAction('update_profile', 'users', $_SESSION['user_id'], 'Profil bilgileri güncellendi');
                        
                        setFlashMessage('success', 'Profil bilgileriniz başarıyla güncellendi.');
                        
                        // Kullanıcı bilgilerini yeniden yükle
                        $user = getUser($_SESSION['user_id']);
                    }
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Profil güncellenemedi. Lütfen tekrar deneyin.');
                }
            }
        }
        
        elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                setFlashMessage('error', 'Lütfen tüm alanları doldurun.');
            } elseif (strlen($new_password) < 6) {
                setFlashMessage('error', 'Yeni şifre en az 6 karakter olmalıdır.');
            } elseif ($new_password !== $confirm_password) {
                setFlashMessage('error', 'Yeni şifreler eşleşmiyor.');
            } else {
                try {
                    $pdo = getDB();
                    
                    // Mevcut şifreyi kontrol et
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $current_user = $stmt->fetch();
                    
                    if (!password_verify($current_password, $current_user['password'])) {
                        setFlashMessage('error', 'Mevcut şifreniz hatalı.');
                    } else {
                        // Yeni şifreyi hash'le ve güncelle
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                        
                        // Log kaydı
                        logAction('change_password', 'users', $_SESSION['user_id'], 'Şifre değiştirildi');
                        
                        setFlashMessage('success', 'Şifreniz başarıyla değiştirildi.');
                    }
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Şifre değiştirilemedi. Lütfen tekrar deneyin.');
                }
            }
        }
    }
    
    redirect('profile.php');
}
?>

<div class="max-w-4xl mx-auto">
    <!-- Profil Bilgileri -->
    <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Profil Bilgileri
            </h3>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Ad Soyad
                        </label>
                        <input type="text" id="name" name="name" required
                               value="<?php echo escape($user['name']); ?>"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">
                            E-posta
                        </label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo escape($user['email']); ?>"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Kullanıcı Rolü
                        </label>
                        <input type="text" value="<?php echo $user['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı'; ?>"
                               readonly class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 sm:text-sm">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Birim
                        </label>
                        <input type="text" value="<?php echo escape($user['unit_name'] ?? 'Belirtilmemiş'); ?>"
                               readonly class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 sm:text-sm">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Kayıt Tarihi
                        </label>
                        <input type="text" value="<?php echo formatDate($user['created_at'], 'd.m.Y H:i'); ?>"
                               readonly class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 sm:text-sm">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Son Giriş
                        </label>
                        <input type="text" value="<?php echo $user['last_login'] ? formatDate($user['last_login'], 'd.m.Y H:i') : 'Henüz giriş yapılmadı'; ?>"
                               readonly class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 sm:text-sm">
                    </div>
                </div>
                
                <div class="pt-4">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>
                        Bilgileri Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Şifre Değiştir -->
    <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Şifre Değiştir
            </h3>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="change_password">
                
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700">
                        Mevcut Şifre
                    </label>
                    <input type="password" id="current_password" name="current_password" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700">
                        Yeni Şifre
                    </label>
                    <input type="password" id="new_password" name="new_password" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">Şifreniz en az 6 karakter olmalıdır.</p>
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">
                        Yeni Şifre (Tekrar)
                    </label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div class="pt-4">
                    <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-green-700 transition">
                        <i class="fas fa-key mr-2"></i>
                        Şifreyi Değiştir
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- İstatistikler -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Rezervasyon İstatistiklerim
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600">
                        <?php
                        $stmt = getDB()->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        echo $stmt->fetch()['count'];
                        ?>
                    </div>
                    <div class="text-sm text-gray-500">Toplam Rezervasyon</div>
                </div>
                
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600">
                        <?php
                        $stmt = getDB()->prepare("SELECT COUNT(*) as count FROM reservations WHERE user_id = ? AND status = 'approved'");
                        $stmt->execute([$_SESSION['user_id']]);
                        echo $stmt->fetch()['count'];
                        ?>
                    </div>
                    <div class="text-sm text-gray-500">Onaylı Rezervasyon</div>
                </div>
                
                <div class="text-center">
                    <div class="text-2xl font-bold text-yellow-600">
                        <?php echo getWeeklyReservationCount($_SESSION['user_id']); ?>
                    </div>
                    <div class="text-sm text-gray-500">Bu Haftaki Rezervasyon</div>
                </div>
            </div>
            
            <div class="mt-6">
                <a href="reservations.php" class="inline-flex items-center text-sm font-medium text-blue-600 hover:text-blue-500">
                    <i class="fas fa-arrow-right mr-1"></i>
                    Tüm rezervasyonlarımı görüntüle
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
