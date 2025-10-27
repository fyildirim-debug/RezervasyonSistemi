<?php
require_once 'config.php';
require_once 'functions.php';

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sayfa başlığını belirle
$page_title = $page_title ?? getPageTitle(basename($_SERVER['PHP_SELF'], '.php'));

// Flash mesajını al
$flash_message = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Rezervasyon Sistemi</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- FullCalendar -->
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/tr.js'></script>
    
    <!-- Custom Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        /* Calendar custom styles */
        .fc-event {
            border-radius: 4px !important;
            border: none !important;
            padding: 2px 4px !important;
            font-size: 12px !important;
        }
        
        /* Animations */
        @keyframes slideIn {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .slide-in {
            animation: slideIn 0.3s ease-out;
        }
        
        /* Print styles */
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <!-- Flash Messages -->
    <?php if ($flash_message): ?>
        <div id="flash-message" class="fixed top-4 right-4 z-50 max-w-sm slide-in">
            <div class="rounded-lg shadow-lg p-4 <?php echo $flash_message['type'] == 'success' ? 'bg-green-50 border border-green-200 text-green-800' : ($flash_message['type'] == 'error' ? 'bg-red-50 border border-red-200 text-red-800' : 'bg-blue-50 border border-blue-200 text-blue-800'); ?>">
                <div class="flex items-center">
                    <i class="fas <?php echo $flash_message['type'] == 'success' ? 'fa-check-circle' : ($flash_message['type'] == 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'); ?> mr-3 text-lg"></i>
                    <div class="flex-1">
                        <p class="text-sm font-medium"><?php echo escape($flash_message['message']); ?></p>
                    </div>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-3 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <script>
            // Auto-hide flash message after 5 seconds
            setTimeout(() => {
                const element = document.getElementById('flash-message');
                if (element) {
                    element.remove();
                }
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- Header -->
    <header class="fixed top-0 left-0 right-0 bg-white shadow-sm border-b border-gray-200 no-print z-30">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo and Title -->
                <div class="flex items-center">
                    <button id="sidebar-toggle" class="p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 lg:hidden">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    
                    <div class="flex items-center ml-4 lg:ml-0">
                        <i class="fas fa-calendar-check text-2xl text-primary-600 mr-3"></i>
                        <div>
                            <h1 class="text-xl font-bold text-gray-900">Rezervasyon Sistemi</h1>
                            <p class="text-xs text-gray-500 hidden sm:block">Üniversite Salon Yönetimi</p>
                        </div>
                    </div>
                </div>

                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <!-- Notifications -->
                        <div class="relative">
                            <button class="p-2 rounded-full text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                <i class="fas fa-bell"></i>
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
                                        <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-400"></span>
                                        <span class="absolute -top-1 -right-1 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-500 rounded-full">
                                            <?php echo $pending_count; ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </button>
                        </div>

                        <!-- User Dropdown -->
                        <div class="relative">
                            <button onclick="toggleUserMenu()" class="flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                <div class="h-8 w-8 rounded-full bg-primary-500 flex items-center justify-center text-white font-medium">
                                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                                </div>
                                <span class="ml-2 text-gray-700 font-medium hidden sm:block"><?php echo escape($_SESSION['user_name']); ?></span>
                                <i class="fas fa-chevron-down ml-2 text-gray-400"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div id="user-menu" class="hidden origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 divide-y divide-gray-100">
                                <div class="py-1">
                                    <a href="<?php echo $site_url; ?>profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                        <i class="fas fa-user mr-2"></i> Profil
                                    </a>
                                    <?php if (isAdmin()): ?>
                                        <a href="<?php echo $site_url; ?>admin/settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-cog mr-2"></i> Ayarlar
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="py-1">
                                    <a href="<?php echo $site_url; ?>logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Çıkış Yap
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo $site_url; ?>login.php" class="bg-primary-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-primary-700 transition">
                            <i class="fas fa-sign-in-alt mr-2"></i>Giriş Yap
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="pt-16">
        <?php if (isLoggedIn()): ?>
            <!-- Sidebar (included separately) -->
            <?php include 'sidebar.php'; ?>
        <?php endif; ?>

        <!-- Main Content -->
        <main class="<?php echo isLoggedIn() ? 'lg:ml-64' : ''; ?> min-h-screen">
            <div class="<?php echo isLoggedIn() ? 'py-4 lg:py-6' : 'py-2'; ?>">
                <div class="max-w-full mx-auto px-3 sm:px-4 lg:px-6 xl:px-8">
                    <!-- Page Header -->
                    <?php if (isLoggedIn() && isset($page_header) && $page_header): ?>
                        <div class="mb-6">
                            <h2 class="text-2xl font-bold text-gray-900"><?php echo $page_header; ?></h2>
                            <?php if (isset($page_description) && $page_description): ?>
                                <p class="mt-1 text-sm text-gray-600"><?php echo $page_description; ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

    <!-- User Menu Script -->
    <script>
        function toggleUserMenu() {
            const menu = document.getElementById('user-menu');
            menu.classList.toggle('hidden');
        }

        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('user-menu');
            const button = event.target.closest('button[onclick="toggleUserMenu()"]');
            
            if (!button && !menu.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });

        // Sidebar toggle for mobile
        document.getElementById('sidebar-toggle')?.addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('hidden');
        });
    </script>
