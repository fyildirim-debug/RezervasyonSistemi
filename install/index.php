<?php
session_start();
$page_title = "Kurulum - Rezervasyon Sistemi";

// Kurulum kontrolü
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
    
    // Veritabanı bağlantısı kontrolü
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Sistem kurulu mu kontrolü
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        if ($stmt->fetchColumn() > 0) {
            $installed = true;
        }
    } catch (PDOException $e) {
        $installed = false;
    }
} else {
    $installed = false;
}

// POST işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = $_POST['step'] ?? 1;
    
    if ($step == 1) {
        // Veritabanı bilgilerini al
        $_SESSION['install_data'] = [
            'db_host' => $_POST['db_host'] ?? 'localhost',
            'db_name' => $_POST['db_name'] ?? '',
            'db_user' => $_POST['db_user'] ?? '',
            'db_pass' => $_POST['db_pass'] ?? '',
            'admin_name' => $_POST['admin_name'] ?? '',
            'admin_email' => $_POST['admin_email'] ?? '',
            'admin_password' => $_POST['admin_password'] ?? ''
        ];
        
        // Veritabanı bağlantısı test
        try {
            // Session bağımlılığını azaltmak için doğrudan POST'tan kullan
            $test_host = $_POST['db_host'] ?? 'localhost';
            $test_user = $_POST['db_user'] ?? '';
            $test_pass = $_POST['db_pass'] ?? '';

            $pdo = new PDO("mysql:host={$test_host};charset=utf8mb4",
                          $test_user,
                          $test_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Veritabanı oluştur
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . ($_POST['db_name'] ?? '') . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            $success = "Veritabanı bağlantısı başarılı!";
            $step = 2;
            
        } catch (PDOException $e) {
            $error = "Veritabanı bağlantı hatası: " . $e->getMessage();
        }
    }
    
    elseif ($step == 2) {
        // Kurulumu tamamla
        try {
            // Session yoksa POST'tan değerleri al (Linux'ta session sorunlarına karşı)
            $data = $_SESSION['install_data'] ?? [
                'db_host' => $_POST['db_host'] ?? 'localhost',
                'db_name' => $_POST['db_name'] ?? 'rezervasyon',
                'db_user' => $_POST['db_user'] ?? 'root',
                'db_pass' => $_POST['db_pass'] ?? '',
                'admin_name' => $_POST['admin_name'] ?? 'Sistem Yöneticisi',
                'admin_email' => $_POST['admin_email'] ?? 'admin@rezervasyon.edu.tr',
                'admin_password' => $_POST['admin_password'] ?? 'admin123',
            ];

            // Config dosyası oluştur
            $config_content = "<?php\n";
            $config_content .= "// Veritabanı Ayarları\n";
            $config_content .= "\$db_host = '" . addslashes($data['db_host']) . "';\n";
            $config_content .= "\$db_name = '" . addslashes($data['db_name']) . "';\n";
            $config_content .= "\$db_user = '" . addslashes($data['db_user']) . "';\n";
            $config_content .= "\$db_pass = '" . addslashes($data['db_pass']) . "';\n";
            $config_content .= "\$db_charset = 'utf8mb4';\n\n";
            $config_content .= "// Sistem Ayarları\n";
            $config_content .= "// Proje kök URL'sini normalize et (subfolderlarda çalışsa bile /admin, /pages, /ajax son segmentlerini temizle)\n";
            $config_content .= "\$scriptDir = rtrim(dirname(\$_SERVER['PHP_SELF']), '/\\\\');\n";
            $config_content .= "\$lastSeg = basename(\$scriptDir);\n";
            $config_content .= "if (in_array(\$lastSeg, ['admin', 'pages', 'ajax'])) {\n";
            $config_content .= "    \$basePath = dirname(\$scriptDir);\n";
            $config_content .= "} else {\n";
            $config_content .= "    \$basePath = \$scriptDir;\n";
            $config_content .= "}\n";
            $config_content .= "\$site_url = '//' . \$_SERVER['HTTP_HOST'] . rtrim(\$basePath, '/\\\\') . '/';\n";
            $config_content .= "\$session_lifetime = 3600; // 1 saat\n";
            $config_content .= "\$timezone = 'Europe/Istanbul';\n";
            $config_content .= "date_default_timezone_set(\$timezone);\n";
            
            file_put_contents(__DIR__ . '/../config.php', $config_content);
            
            // Veritabanını kur
            require_once __DIR__ . '/../config.php';
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // SQL dosyasını çalıştır
            $sql = file_get_contents(__DIR__ . '/database.sql');
            $pdo->exec($sql);
            
            // Admin kullanıcısını güncelle
            $admin_password = password_hash($data['admin_password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE role = 'admin'");
            $stmt->execute([
                $data['admin_name'],
                $data['admin_email'],
                $admin_password
            ]);
            
            // Kurulum tamamlandı dosyası oluştur
            file_put_contents(__DIR__ . '/../installed.lock', date('Y-m-d H:i:s'));
            
            $success = "Kurulum başarıyla tamamlandı!";
            $installed = true;
            
            // Session temizle
            unset($_SESSION['install_data']);
            
        } catch (PDOException $e) {
            $error = "Kurulum hatası: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Dosya yazma hatası: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8">
        <div class="text-center mb-8">
            <i class="fas fa-calendar-check text-4xl text-blue-600 mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-800">Rezervasyon Sistemi</h1>
            <p class="text-gray-600">Kurulum Sihirbazı</p>
        </div>

        <?php if ($installed): ?>
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $success ?? 'Sistem zaten kurulmuş.'; ?>
            </div>
            <a href="../index.php" class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700 transition text-center block">
                <i class="fas fa-sign-in-alt mr-2"></i>Giriş Yap
            </a>
        <?php else: ?>
            <?php if (isset($error)): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded mb-6">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (!isset($step) || $step == 1): ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="step" value="1">
                    
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-database mr-2"></i>Veritabanı Ayarları
                    </h3>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Veritabanı Sunucusu</label>
                        <input type="text" name="db_host" value="localhost" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Veritabanı Adı</label>
                        <input type="text" name="db_name" value="rezervasyon" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kullanıcı Adı</label>
                        <input type="text" name="db_user" value="root" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Şifre</label>
                        <input type="password" name="db_pass"
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <h3 class="text-lg font-semibold text-gray-800 mb-4 mt-6">
                        <i class="fas fa-user-shield mr-2"></i>Yönetici Hesabı
                    </h3>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ad Soyad</label>
                        <input type="text" name="admin_name" value="Sistem Yöneticisi" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">E-posta</label>
                        <input type="email" name="admin_email" value="admin@rezervasyon.edu.tr" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Şifre</label>
                        <input type="password" name="admin_password" value="admin123" required
                               class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-700 transition">
                        <i class="fas fa-arrow-right mr-2"></i>İleri
                    </button>
                </form>
            <?php elseif ($step == 2): ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="step" value="2">
                    <!-- Session sorunlarına karşı verileri gizli alanlarla taşı -->
                    <input type="hidden" name="db_host" value="<?php echo htmlspecialchars($_SESSION['install_data']['db_host'] ?? 'localhost', ENT_QUOTES); ?>">
                    <input type="hidden" name="db_name" value="<?php echo htmlspecialchars($_SESSION['install_data']['db_name'] ?? '', ENT_QUOTES); ?>">
                    <input type="hidden" name="db_user" value="<?php echo htmlspecialchars($_SESSION['install_data']['db_user'] ?? '', ENT_QUOTES); ?>">
                    <input type="hidden" name="db_pass" value="<?php echo htmlspecialchars($_SESSION['install_data']['db_pass'] ?? '', ENT_QUOTES); ?>">
                    <input type="hidden" name="admin_name" value="<?php echo htmlspecialchars($_SESSION['install_data']['admin_name'] ?? 'Sistem Yöneticisi', ENT_QUOTES); ?>">
                    <input type="hidden" name="admin_email" value="<?php echo htmlspecialchars($_SESSION['install_data']['admin_email'] ?? 'admin@rezervasyon.edu.tr', ENT_QUOTES); ?>">
                    <input type="hidden" name="admin_password" value="<?php echo htmlspecialchars($_SESSION['install_data']['admin_password'] ?? 'admin123', ENT_QUOTES); ?>">
                    
                    <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded mb-6">
                        <i class="fas fa-info-circle mr-2"></i>
                        Veritabanı bağlantısı başarılı! Kurulumu tamamlamak için butona tıklayın.
                    </div>
                    
                    <button type="submit" class="w-full bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700 transition">
                        <i class="fas fa-check mr-2"></i>Kurulumu Tamamla
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
