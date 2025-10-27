<?php
require_once '../config.php';
require_once '../functions.php';

// Session ve yetki kontrolü
session_start();
requireAdmin();

// Sayfa başlığı
$page_title = 'Raporlar';
include '../header.php';
?>

<!-- Raporlar -->
<div class="bg-white shadow-xl rounded-xl overflow-hidden">
    <!-- Başlık -->
    <div class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-4">
        <div class="flex items-center">
            <div class="flex-shrink-0">
                <i class="fas fa-chart-bar text-white text-2xl"></i>
            </div>
            <div class="ml-4">
                <h3 class="text-lg font-medium text-white">Raporlar</h3>
                <p class="text-green-100 text-sm">Sistem istatistikleri ve analizler</p>
            </div>
        </div>
    </div>
    
    <!-- İstatistik Kartları -->
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-blue-50 rounded-lg p-6 border border-blue-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                        <i class="fas fa-door-open text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <div class="text-2xl font-bold text-blue-900">
                            <?php
                            try {
                                $pdo = getDB();
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE is_active = 1");
                                echo $stmt->fetch()['count'];
                            } catch (PDOException $e) {
                                echo '0';
                            }
                            ?>
                        </div>
                        <div class="text-sm text-blue-600">Aktif Salon</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 rounded-lg p-6 border border-green-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                        <i class="fas fa-calendar-check text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <div class="text-2xl font-bold text-green-900">
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'approved' AND date_start >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                                echo $stmt->fetch()['count'];
                            } catch (PDOException $e) {
                                echo '0';
                            }
                            ?>
                        </div>
                        <div class="text-sm text-green-600">30 Günlük Onaylı</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 rounded-lg p-6 border border-yellow-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <div class="text-2xl font-bold text-yellow-900">
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'");
                                echo $stmt->fetch()['count'];
                            } catch (PDOException $e) {
                                echo '0';
                            }
                            ?>
                        </div>
                        <div class="text-sm text-yellow-600">Bekleyen Rezervasyon</div>
                    </div>
                </div>
            </div>
            
            <div class="bg-purple-50 rounded-lg p-6 border border-purple-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                        <i class="fas fa-users text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <div class="text-2xl font-bold text-purple-900">
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
                                echo $stmt->fetch()['count'];
                            } catch (PDOException $e) {
                                echo '0';
                            }
                            ?>
                        </div>
                        <div class="text-sm text-purple-600">Aktif Kullanıcı</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Grafikler -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Aylık Rezervasyon Grafiği -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h4 class="text-lg font-medium text-gray-900 mb-4">Aylık Rezervasyon Trendi</h4>
                <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <i class="fas fa-chart-line text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Grafik özelliği yakında eklenecek</p>
                    </div>
                </div>
            </div>
            
            <!-- Salon Kullanım Oranları -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h4 class="text-lg font-medium text-gray-900 mb-4">En Çok Kullanılan Salonlar</h4>
                <div class="space-y-3">
                    <?php
                    try {
                        $stmt = $pdo->query("
                            SELECT r.name, COUNT(res.id) as reservation_count 
                            FROM rooms r 
                            LEFT JOIN reservations res ON r.id = res.room_id AND res.status = 'approved'
                            WHERE r.is_active = 1 
                            GROUP BY r.id, r.name 
                            ORDER BY reservation_count DESC 
                            LIMIT 5
                        ");
                        $top_rooms = $stmt->fetchAll();
                        
                        foreach ($top_rooms as $index => $room):
                            $percentage = $room['reservation_count'] > 0 ? 
                                ($room['reservation_count'] / max(array_column($top_rooms, 'reservation_count'))) * 100 : 0;
                    ?>
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-8 text-sm font-medium text-gray-500">
                                <?php echo $index + 1; ?>
                            </div>
                            <div class="flex-1 ml-3">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo escape($room['name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo $room['reservation_count']; ?> rezervasyon
                                    </div>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php 
                        endforeach;
                    } catch (PDOException $e) {
                        echo '<p class="text-gray-500">Veri yüklenemedi.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Detaylı Tablolar -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Birim Bazında Rezervasyonlar -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h4 class="text-lg font-medium text-gray-900 mb-4">Birim Bazında Rezervasyonlar</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Birim</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Toplam</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Onaylı</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bekleyen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php
                            try {
                                $stmt = $pdo->query("
                                    SELECT 
                                        u.name as unit_name,
                                        COUNT(res.id) as total_count,
                                        SUM(CASE WHEN res.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                                        SUM(CASE WHEN res.status = 'pending' THEN 1 ELSE 0 END) as pending_count
                                    FROM units u
                                    LEFT JOIN users us ON u.id = us.unit_id
                                    LEFT JOIN reservations res ON us.id = res.user_id
                                    GROUP BY u.id, u.name
                                    ORDER BY total_count DESC
                                ");
                                $unit_stats = $stmt->fetchAll();
                                
                                foreach ($unit_stats as $stat):
                            ?>
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900"><?php echo escape($stat['unit_name']); ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-500"><?php echo $stat['total_count']; ?></td>
                                    <td class="px-4 py-3 text-sm text-green-600"><?php echo $stat['approved_count']; ?></td>
                                    <td class="px-4 py-3 text-sm text-yellow-600"><?php echo $stat['pending_count']; ?></td>
                                </tr>
                            <?php 
                                endforeach;
                            } catch (PDOException $e) {
                                echo '<tr><td colspan="4" class="px-4 py-3 text-sm text-gray-500">Veri yüklenemedi.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Salon Tipi Dağılımı -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <h4 class="text-lg font-medium text-gray-900 mb-4">Salon Tipi Dağılımı</h4>
                <div class="space-y-3">
                    <?php
                    try {
                        $stmt = $pdo->query("
                            SELECT type, COUNT(*) as count 
                            FROM rooms 
                            WHERE is_active = 1 
                            GROUP BY type 
                            ORDER BY count DESC
                        ");
                        $type_stats = $stmt->fetchAll();
                        
                        $type_labels = [
                            'konferans' => 'Konferans Salonu',
                            'toplanti' => 'Toplantı Odası',
                            'senato' => 'Senato Odası',
                            'laboratuvar' => 'Laboratuvar',
                            'sinif' => 'Derslik',
                            'workshop' => 'Workshop Alanı',
                            'diger' => 'Diğer'
                        ];
                        
                        foreach ($type_stats as $stat):
                            $label = $type_labels[$stat['type']] ?? ucfirst($stat['type']);
                    ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                                <span class="text-sm font-medium text-gray-900"><?php echo $label; ?></span>
                            </div>
                            <span class="text-sm text-gray-500"><?php echo $stat['count']; ?> salon</span>
                        </div>
                    <?php 
                        endforeach;
                    } catch (PDOException $e) {
                        echo '<p class="text-gray-500">Veri yüklenemedi.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>
