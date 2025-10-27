<?php
$page_title = "Ana Sayfa";
$page_header = "Rezervasyon Sistemi";
$page_description = "Üniversite salon rezervasyon yönetim paneli";

require_once 'header.php';

// Sadece giriş yapmış kullanıcılar ana sayfayı görebilir
if (!isLoggedIn()) {
    redirect('login.php');
}

// Dashboard istatistiklerini getir
$stats = getDashboardStats();
$recent_reservations = getAllReservations(null, 'week');
?>

<!-- Dashboard Content -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Toplam Salonlar -->
    <?php if (isAdmin()): ?>
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-blue-500 rounded-md p-3">
                    <i class="fas fa-door-open text-white text-xl"></i>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">
                            Toplam Salon
                        </dt>
                        <dd class="text-lg font-medium text-gray-900">
                            <?php echo $stats['total_rooms']; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="<?php echo $site_url; ?>admin/rooms.php" class="font-medium text-blue-700 hover:text-blue-900">
                    Tüm salonları görüntüle <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Toplam Kullanıcılar -->
    <?php if (isAdmin()): ?>
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-green-500 rounded-md p-3">
                    <i class="fas fa-users text-white text-xl"></i>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">
                            Toplam Kullanıcı
                        </dt>
                        <dd class="text-lg font-medium text-gray-900">
                            <?php echo $stats['total_users']; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="<?php echo $site_url; ?>admin/users.php" class="font-medium text-green-700 hover:text-green-900">
                    Tüm kullanıcıları görüntüle <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bekleyen Rezervasyonlar -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-yellow-500 rounded-md p-3">
                    <i class="fas fa-clock text-white text-xl"></i>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">
                            Bekleyen Rezervasyon
                        </dt>
                        <dd class="text-lg font-medium text-gray-900">
                            <?php echo $stats['pending_reservations']; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="<?php echo $site_url; ?>pages/reservation_list.php?status=pending" class="font-medium text-yellow-700 hover:text-yellow-900">
                    Bekleyenleri görüntüle <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Bugünkü Rezervasyonlar -->
    <div class="bg-white overflow-hidden shadow rounded-lg">
        <div class="p-5">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-purple-500 rounded-md p-3">
                    <i class="fas fa-calendar-day text-white text-xl"></i>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">
                            Bugünkü Rezervasyon
                        </dt>
                        <dd class="text-lg font-medium text-gray-900">
                            <?php echo $stats['today_reservations']; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="bg-gray-50 px-5 py-3">
            <div class="text-sm">
                <a href="<?php echo $site_url; ?>calendar.php" class="font-medium text-purple-700 hover:text-purple-900">
                    Takvimi görüntüle <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Recent Activity -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Haftalık Rezervasyon Grafiği -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Haftalık Rezervasyon İstatistiği
            </h3>
            <div class="space-y-2">
                <?php if (!empty($stats['weekly_chart'])): ?>
                    <?php foreach ($stats['weekly_chart'] as $day): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">
                                <?php echo formatDate($day['date'], 'd.m.Y'); ?>
                            </span>
                            <div class="flex items-center">
                                <div class="w-32 bg-gray-200 rounded-full h-2 mr-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min(100, ($day['count'] * 20)); ?>%"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900"><?php echo $day['count']; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">Bu hafta rezervasyon bulunmamaktadır.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Popüler Salonlar -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                Popüler Salonlar (Son 30 Gün)
            </h3>
            <div class="space-y-3">
                <?php if (!empty($stats['popular_rooms'])): ?>
                    <?php foreach ($stats['popular_rooms'] as $room): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?php echo escape($room['name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo $room['reservation_count']; ?> rezervasyon</p>
                            </div>
                            <div class="flex-shrink-0">
                                <i class="fas fa-trophy text-yellow-500"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">Son 30 günde rezervasyon bulunmamaktadır.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Hızlı İşlemler -->
<div class="bg-white shadow rounded-lg mb-8">
    <div class="px-4 py-5 sm:p-6">
        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
            Hızlı İşlemler
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php if (isAdmin()): ?>
                <a href="<?php echo $site_url; ?>admin/rooms.php?action=add" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i>
                    Yeni Salon Ekle
                </a>
                <a href="<?php echo $site_url; ?>admin/users.php?action=invite" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 transition">
                    <i class="fas fa-user-plus mr-2"></i>
                    Kullanıcı Davet Et
                </a>
            <?php endif; ?>
            <a href="<?php echo $site_url; ?>reservations.php?action=add" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700 transition">
                <i class="fas fa-calendar-plus mr-2"></i>
                Rezervasyon Yap
            </a>
            <a href="<?php echo $site_url; ?>calendar.php" class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 transition">
                <i class="fas fa-calendar mr-2"></i>
                Takvimi Görüntüle
            </a>
        </div>
    </div>
</div>

<!-- Son Rezervasyonlar -->
<div class="bg-white shadow rounded-lg">
    <div class="px-4 py-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg leading-6 font-medium text-gray-900">
                Son Rezervasyonlar
            </h3>
            <a href="<?php echo $site_url; ?>pages/reservation_list.php" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                Tümünü görüntüle <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Salon
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Kullanıcı
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Tarih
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
                    <?php if (!empty($recent_reservations)): ?>
                        <?php $recent_reservations = array_slice($recent_reservations, 0, 5); ?>
                        <?php foreach ($recent_reservations as $reservation): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo escape($reservation['room_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo escape($reservation['user_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDate($reservation['date_start'], 'd.m.Y H:i'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'cancelled' => 'bg-gray-100 text-gray-800'
                                    ];
                                    $status_text = [
                                        'pending' => 'Bekliyor',
                                        'approved' => 'Onaylı',
                                        'rejected' => 'Reddedildi',
                                        'cancelled' => 'İptal Edildi'
                                    ];
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_colors[$reservation['status']]; ?>">
                                        <?php echo $status_text[$reservation['status']]; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="<?php echo $site_url; ?>reservations.php?action=view&id=<?php echo $reservation['id']; ?>" class="text-blue-600 hover:text-blue-900">
                                        Görüntüle
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                Henüz rezervasyon bulunmamaktadır.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
