<!-- Sidebar -->
<aside id="sidebar" class="fixed top-16 bottom-0 left-0 z-20 w-64 bg-white border-r border-gray-200 transform -translate-x-full transition-transform duration-300 ease-in-out lg:translate-x-0">
    <div class="flex flex-col h-full">
        <!-- Navigation -->
        <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto">
                <!-- Ana Sayfa -->
                <a href="<?php echo $site_url; ?>index.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                    <i class="fas fa-home mr-3 text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                    Ana Sayfa
                </a>

                <!-- Rezervasyonlar -->
                <a href="<?php echo $site_url; ?>pages/reservation_list.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'reservation_list.php' && strpos($_SERVER['PHP_SELF'], 'pages/') !== false) || basename($_SERVER['PHP_SELF']) === 'reservations.php' ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                    <i class="fas fa-calendar-alt mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'reservation_list.php' && strpos($_SERVER['PHP_SELF'], 'pages/') !== false) || basename($_SERVER['PHP_SELF']) === 'reservations.php' ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                    Rezervasyonlar
                    <?php if (isAdmin()): ?>
                        <?php
                        $pending_count = 0;
                        try {
                            $pdo = getDB();
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'");
                            $pending_count = $stmt->fetch()['count'];
                        } catch (PDOException $e) {
                            // Hata durumunda sessizce geç
                        }
                        ?>
                        <?php if ($pending_count > 0): ?>
                            <span class="ml-auto inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white bg-red-500 rounded-full">
                                <?php echo $pending_count; ?>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </a>

                <!-- Takvim -->
                <a href="<?php echo $site_url; ?>calendar.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                    <i class="fas fa-calendar mr-3 text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                    Takvim
                </a>

                <!-- Admin Menüsü -->
                <?php if (isAdmin()): ?>
                    <div class="pt-4 pb-2">
                        <div class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            Yönetim Paneli
                        </div>
                    </div>

                    <!-- Salonlar -->
                    <a href="<?php echo $site_url; ?>admin/rooms.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'rooms.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'rooms') ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                        <i class="fas fa-door-open mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'rooms.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'rooms') ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                        Salonlar
                    </a>

                    <!-- Kullanıcılar -->
                    <a href="<?php echo $site_url; ?>admin/users.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'users.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'users') ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                        <i class="fas fa-users mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'users.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'users') ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                        Kullanıcılar
                    </a>

                    <!-- Birimler -->
                    <a href="<?php echo $site_url; ?>admin/units.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'units.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'units') ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                        <i class="fas fa-building mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'units.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'units') ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                        Birimler
                    </a>

                    <!-- Raporlar -->
                    <a href="<?php echo $site_url; ?>admin/reports.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'reports.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'reports') ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                        <i class="fas fa-chart-bar mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'reports.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'reports') ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                        Raporlar
                    </a>

                    <!-- Sistem Logları -->
                    <a href="<?php echo $site_url; ?>admin/logs.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo (basename($_SERVER['PHP_SELF']) === 'logs.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'logs') ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                        <i class="fas fa-history mr-3 text-lg <?php echo (basename($_SERVER['PHP_SELF']) === 'logs.php' && strpos($_SERVER['PHP_SELF'], 'admin/') !== false) || (isset($_GET['page']) && $_GET['page'] === 'logs') ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                        Sistem Logları
                    </a>
                <?php endif; ?>

                <!-- Kullanıcı Menüsü -->
                <div class="pt-4 pb-2">
                    <div class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Hesabım
                    </div>
                </div>

                <!-- Profil -->
                <a href="<?php echo $site_url; ?>profile.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-primary-100 text-primary-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>">
                    <i class="fas fa-user-circle mr-3 text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-primary-500' : 'text-gray-400 group-hover:text-gray-500'; ?>"></i>
                    Profilim
                </a>

                <!-- Yardım -->
                <a href="<?php echo $site_url; ?>help.php" class="group flex items-center px-2 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50 hover:text-gray-900">
                    <i class="fas fa-question-circle mr-3 text-lg text-gray-400 group-hover:text-gray-500"></i>
                    Yardım
                </a>
            </nav>

            <!-- User Info (Bottom) -->
            <div class="flex-shrink-0 flex border-t border-gray-200 p-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="h-8 w-8 rounded-full bg-primary-500 flex items-center justify-center text-white font-medium">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-gray-700"><?php echo escape($_SESSION['user_name']); ?></p>
                        <p class="text-xs text-gray-500">
                            <?php echo $_SESSION['user_role'] == 'admin' ? 'Yönetici' : 'Kullanıcı'; ?>
                            <?php if ($_SESSION['user_unit_name']): ?>
                                • <?php echo escape($_SESSION['user_unit_name']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Mobile sidebar overlay -->
<div id="sidebar-overlay" class="fixed inset-0 z-40 bg-gray-600 bg-opacity-75 hidden lg:hidden" onclick="toggleMobileSidebar()"></div>

<script>
    function toggleMobileSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    // Close mobile sidebar when window is resized to desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.add('hidden');
        }
    });

    // Header toggle button
    document.getElementById('sidebar-toggle')?.addEventListener('click', toggleMobileSidebar);
</script>
