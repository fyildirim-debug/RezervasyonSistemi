-- Rezervasyon Sistemi Veritabanı Yapısı
-- PHP + MySQL tabanlı üniversite salon rezervasyon sistemi

-- Veritabanı ve karakter seti ayarları
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Tablo yapısı: units (Birimler)
-- ----------------------------
DROP TABLE IF EXISTS `units`;
CREATE TABLE `units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Birim adı (Rektörlük, Dekanlık vb.)',
  `weekly_limit` int(11) NOT NULL DEFAULT 5 COMMENT 'Haftalık rezervasyon limiti',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kurumsal birimler';

-- ----------------------------
-- Tablo yapısı: features (Salon Özellikleri)
-- ----------------------------
DROP TABLE IF EXISTS `features`;
CREATE TABLE `features` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Özellik adı',
  `icon` varchar(50) DEFAULT NULL COMMENT 'Font Awesome ikon sınıfı',
  `category` varchar(50) NOT NULL DEFAULT 'teknik' COMMENT 'Özellik kategorisi',
  `description` text COMMENT 'Özellik açıklaması',
  `color` varchar(20) DEFAULT 'blue' COMMENT 'Renk teması',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'Sıralama',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `category` (`category`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Salon özellikleri ve donanımlar';

-- ----------------------------
-- Tablo yapısı: rooms (Salonlar/Odalar)
-- ----------------------------
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Salon/oda adı',
  `type` enum('konferans','toplanti','senato','laboratuvar','sinif','workshop','diger') NOT NULL DEFAULT 'toplanti' COMMENT 'Salon tipi',
  `capacity` int(11) NOT NULL DEFAULT 10 COMMENT 'Kapasite',
  `location` varchar(255) DEFAULT NULL COMMENT 'Konum/Bina/Kat',
  `floor` varchar(50) DEFAULT NULL COMMENT 'Kat bilgisi',
  `building` varchar(100) DEFAULT NULL COMMENT 'Bina adı',
  `description` text COMMENT 'Açıklama',
  `image` varchar(255) DEFAULT NULL COMMENT 'Salon fotoğrafı',
  `min_booking_hours` int(11) DEFAULT 1 COMMENT 'Minimum rezervasyon süresi (saat)',
  `max_booking_hours` int(11) DEFAULT 8 COMMENT 'Maksimum rezervasyon süresi (saat)',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Aktif mi?',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `is_active` (`is_active`),
  KEY `capacity` (`capacity`),
  KEY `building` (`building`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Salonlar ve odalar';

-- ----------------------------
-- Tablo yapısı: room_features (Salon-Özellik İlişkisi)
-- ----------------------------
DROP TABLE IF EXISTS `room_features`;
CREATE TABLE `room_features` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `feature_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_feature` (`room_id`,`feature_id`),
  KEY `feature_id` (`feature_id`),
  CONSTRAINT `room_features_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `room_features_ibfk_2` FOREIGN KEY (`feature_id`) REFERENCES `features` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Salonların özellikleri';

-- ----------------------------
-- Tablo yapısı: users (Kullanıcılar)
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Ad Soyad',
  `email` varchar(255) NOT NULL COMMENT 'E-posta',
  `password` varchar(255) NOT NULL COMMENT 'Şifre (hash)',
  `role` enum('admin','user') NOT NULL DEFAULT 'user' COMMENT 'Kullanıcı rolü',
  `unit_id` int(11) DEFAULT NULL COMMENT 'Birim ID',
  `invite_token` varchar(255) DEFAULT NULL COMMENT 'Davet token',
  `invite_token_expires` datetime DEFAULT NULL COMMENT 'Token geçerlilik süresi',
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Aktif mi?',
  `last_login` datetime DEFAULT NULL COMMENT 'Son giriş',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `invite_token` (`invite_token`),
  KEY `role` (`role`),
  KEY `unit_id` (`unit_id`),
  KEY `is_active` (`is_active`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sistem kullanıcıları';

-- ----------------------------
-- Tablo yapısı: invites (Davet Linkleri)
-- ----------------------------
DROP TABLE IF EXISTS `invites`;
CREATE TABLE `invites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user' COMMENT 'Davet edilen rol',
  `unit_id` int(11) DEFAULT NULL COMMENT 'Davet edilen birim',
  `invited_by` int(11) DEFAULT NULL COMMENT 'Daveti oluşturan admin',
  `expires_at` datetime NOT NULL COMMENT 'Geçerlilik süresi',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `unit_id` (`unit_id`),
  KEY `invited_by` (`invited_by`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `invites_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invites_ibfk_2` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='E-posta gerektirmeyen davet linkleri';

-- ----------------------------
-- Tablo yapısı: reservations (Rezervasyonlar)
-- ----------------------------
DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL COMMENT 'Toplantı başlığı',
  `description` text COMMENT 'Açıklama',
  `date_start` datetime NOT NULL COMMENT 'Başlangıç tarihi',
  `date_end` datetime NOT NULL COMMENT 'Bitiş tarihi',
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Durum',
  `approved_by` int(11) DEFAULT NULL COMMENT 'Onaylayan kullanıcı',
  `approved_at` datetime DEFAULT NULL COMMENT 'Onay tarihi',
  `rejection_reason` text COMMENT 'Red sebebi',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `room_id` (`room_id`),
  KEY `status` (`status`),
  KEY `date_start` (`date_start`),
  KEY `date_end` (`date_end`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Rezervasyon kayıtları';

-- ----------------------------
-- Tablo yapısı: logs (Sistem Logları)
-- ----------------------------
DROP TABLE IF EXISTS `logs`;
CREATE TABLE `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'İşlem yapan kullanıcı',
  `action` varchar(100) NOT NULL COMMENT 'İşlem tipi',
  `table_name` varchar(50) DEFAULT NULL COMMENT 'İlgili tablo',
  `record_id` int(11) DEFAULT NULL COMMENT 'İlgili kayıt ID',
  `description` text COMMENT 'İşlem açıklaması',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP adresi',
  `user_agent` text COMMENT 'Tarayıcı bilgisi',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sistem işlem logları';

-- ----------------------------
-- Örnek Veriler
-- ----------------------------

-- Birimler
INSERT INTO `units` (`id`, `name`, `weekly_limit`) VALUES
(1, 'Rektörlük', 10),
(2, 'Mühendislik Fakültesi', 8),
(3, 'Fen Edebiyat Fakültesi', 6),
(4, 'İktisadi ve İdari Bilimler Fakültesi', 7),
(5, 'Sağlık Bilimleri Fakültesi', 5);

-- Salon Özellikleri
INSERT INTO `features` (`id`, `name`, `icon`, `category`, `description`, `color`, `sort_order`) VALUES
-- Teknik Ekipmanlar
(1, 'Projeksiyon', 'fas fa-projector', 'teknik', 'Yüksek çözünürlüklü projektör cihazı', 'blue', 1),
(2, 'TV/Ekran', 'fas fa-tv', 'teknik', 'LED TV veya dijital ekran', 'blue', 2),
(3, 'Ses Sistemi', 'fas fa-volume-up', 'teknik', 'Profesyonel ses sistemi ve mikrofon', 'blue', 3),
(4, 'Video Konferans', 'fas fa-video', 'teknik', 'Online toplantı ve video konferans sistemi', 'blue', 4),
(5, 'Bilgisayar', 'fas fa-desktop', 'teknik', 'Masaüstü veya dizüstü bilgisayar', 'blue', 5),
(6, 'İnternet', 'fas fa-wifi', 'teknik', 'Yüksek hızlı internet bağlantısı', 'blue', 6),
(7, 'Akıllı Tahta', 'fas fa-chalkboard-teacher', 'teknik', 'İnteraktif akıllı tahta', 'blue', 7),
(8, 'Belge Kamera', 'fas fa-camera', 'teknik', 'Belge ve nesne gösterim kamerası', 'blue', 8),

-- Konfor ve İklimlendirme
(9, 'Klima', 'fas fa-snowflake', 'konfor', 'İklimlendirme sistemi', 'green', 1),
(10, 'Isıtma', 'fas fa-temperature-high', 'konfor', 'Merkezi ısıtma sistemi', 'green', 2),
(11, 'Perde/Panjur', 'fas fa-bars', 'konfor', 'Otomatik perde veya panjur sistemi', 'green', 3),
(12, 'Aydınlık', 'fas fa-sun', 'konfor', 'Doğal aydınlatma imkanı', 'green', 4),

-- Mobilya ve Ekipmanlar
(13, 'Whiteboard', 'fas fa-chalkboard', 'mobilya', 'Beyaz tahta veya yazı tahtası', 'purple', 1),
(14, 'Projeksiyon Perdesi', 'fas fa-film', 'mobilya', 'Motorlu projeksiyon perdesi', 'purple', 2),
(15, 'Podium/Kürsü', 'fas fa-microphone-alt', 'mobilya', 'Konuşmacı kürsüsü', 'purple', 3),
(16, 'Masalar', 'fas fa-table', 'mobilya', 'Toplantı masaları', 'purple', 4),
(17, 'Sandalyeler', 'fas fa-chair', 'mobilya', 'Konforlu sandalyeler', 'purple', 5),

-- Erişilebilirlik ve Güvenlik
(18, 'Engelli Erişimi', 'fas fa-wheelchair', 'erişim', 'Tekerlekli sandalye erişimi', 'red', 1),
(19, 'Yangın Söndürücü', 'fas fa-fire-extinguisher', 'guvenlik', 'Yangın güvenlik ekipmanları', 'red', 2),
(20, 'Acil Çıkış', 'fas fa-door-open', 'guvenlik', 'Acil durum çıkışı', 'red', 3),
(21, 'Güvenlik Kamerası', 'fas fa-video-slash', 'guvenlik', 'Güvenlik kamera sistemi', 'red', 4),

-- Mutfak ve Servis
(22, 'Su Sebili', 'fas fa-tint', 'mutfak', 'Su soğutucu ve sebili', 'yellow', 1),
(23, 'Kahve/Çay Makinesi', 'fas fa-coffee', 'mutfak', 'Kahve ve çay hazırlama ünitesi', 'yellow', 2),
(24, 'Buzdolabı', 'fas fa-cube', 'mutfak', 'Mini buzdolabı', 'yellow', 3),
(25, 'Mikrodalga', 'fas fa-utensils', 'mutfak', 'Mikrodalga fırın', 'yellow', 4),

-- Diğer Özellikler
(26, 'Otopark', 'fas fa-parking', 'diğer', 'Yakın otopark imkanı', 'gray', 1),
(27, 'Asansör', 'fas fa-elevator', 'diğer', 'Asansör erişimi', 'gray', 2),
(28, 'Lavabo', 'fas fa-restroom', 'diğer', 'Yakın lavabo/WC', 'gray', 3),
(29, 'Depolama', 'fas fa-archive', 'diğer', 'Eşya depolama alanı', 'gray', 4),
(30, 'Telefon', 'fas fa-phone', 'diğer', 'Telefon hattı', 'gray', 5);

-- Salonlar
INSERT INTO `rooms` (`id`, `name`, `type`, `capacity`, `location`, `building`, `floor`, `description`, `min_booking_hours`, `max_booking_hours`) VALUES
(1, 'Senato Odası', 'senato', 50, 'Rektörlük Binası - Kat 1', 'Rektörlük Binası', 'Kat 1', 'Senato toplantıları için özel tasarlanmış, modern ve prestijli oda', 2, 8),
(2, 'Konferans Salonu A', 'konferans', 200, 'Merkez Bina - Zemin Kat', 'Merkez Bina', 'Zemin Kat', 'Büyük konferans, kongre ve etkinlikler için son teknoloji donanımlı salon', 3, 12),
(3, 'Konferans Salonu B', 'konferans', 150, 'Merkez Bina - Kat 2', 'Merkez Bina', 'Kat 2', 'Orta ölçekli konferanslar ve seminerler için çok amaçlı salon', 2, 10),
(4, 'Toplantı Odası 1', 'toplanti', 20, 'Rektörlük Binası - Kat 2', 'Rektörlük Binası', 'Kat 2', 'Yönetim toplantıları için özel tasarlanmış, lüks toplantı odası', 1, 6),
(5, 'Toplantı Odası 2', 'toplanti', 15, 'Rektörlük Binası - Kat 2', 'Rektörlük Binası', 'Kat 2', 'Küçük grup toplantıları ve brainstorming için ideal alan', 1, 4),
(6, 'Mühendislik Toplantı Odası', 'toplanti', 25, 'Mühendislik Fakültesi - Kat 3', 'Mühendislik Fakültesi', 'Kat 3', 'Fakülte toplantıları ve teknik sunumlar için donanımlı oda', 1, 6),
(7, 'Fen Edebiyat Dersliği', 'sinif', 40, 'Fen Edebiyat Fakültesi - Kat 1', 'Fen Edebiyat Fakültesi', 'Kat 1', 'Pratik dersler, sunumlar ve eğitim için modern derslik', 1, 8),
(8, 'İİBF Seminer Salonu', 'konferans', 80, 'İİBF Binası - Kat 4', 'İİBF Binası', 'Kat 4', 'Seminer, konferans ve akademik toplantılar için akustik salon', 2, 8),
(9, 'Bilgisayar Laboratuvarı', 'laboratuvar', 30, 'Teknoloji Fakültesi - Zemin Kat', 'Teknoloji Fakültesi', 'Zemin Kat', '30 bilgisayarlı eğitim ve pratik laboratuvar', 2, 6),
(10, 'Workshop Alanı', 'workshop', 35, 'Sanat ve Tasarım Fakültesi - Kat 2', 'Sanat ve Tasarım Fakültesi', 'Kat 2', 'Pratik workshop ve atölye çalışmaları için esnek alan', 2, 8),
(11, 'Video Konferans Odası', 'toplanti', 12, 'Rektörlük Binası - Kat 3', 'Rektörlük Binası', 'Kat 3', 'Uluslararası toplantılar için profesyonel video konferans odası', 1, 4),
(12, 'Mülakat Odası', 'toplanti', 6, 'İnsan Kaynakları Binası - Kat 1', 'İnsan Kaynakları Binası', 'Kat 1', 'Mülakat ve birebir görüşmeler için özel oda', 1, 3);

-- Salon Özellik İlişkileri
INSERT INTO `room_features` (`room_id`, `feature_id`) VALUES
-- Senato Odası (1)
(1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 9), (1, 11), (1, 13), (1, 15), (1, 18), (1, 19), (1, 20), (1, 28),

-- Konferans Salonu A (2)
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7), (2, 8), (2, 9), (2, 11), (2, 14), (2, 15), (2, 18), (2, 19), (2, 20), (2, 26), (2, 27), (2, 28),

-- Konferans Salonu B (3)
(3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 9), (3, 11), (3, 14), (3, 15), (3, 18), (3, 19), (3, 20), (3, 27), (3, 28),

-- Toplantı Odası 1 (4)
(4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 9), (4, 11), (4, 13), (4, 15), (4, 16), (4, 17), (4, 18), (4, 19), (4, 20), (4, 28),

-- Toplantı Odası 2 (5)
(5, 2), (5, 4), (5, 5), (5, 6), (5, 9), (5, 11), (5, 13), (5, 16), (5, 17), (5, 18), (5, 28),

-- Mühendislik Toplantı Odası (6)
(6, 2), (6, 3), (6, 4), (6, 5), (6, 6), (6, 7), (6, 9), (6, 11), (6, 13), (6, 16), (6, 17), (6, 18), (6, 28),

-- Fen Edebiyat Dersliği (7)
(7, 1), (7, 4), (7, 5), (7, 6), (7, 8), (7, 9), (7, 11), (7, 13), (7, 16), (7, 17), (7, 18), (7, 28),

-- İİBF Seminer Salonu (8)
(8, 1), (8, 2), (8, 3), (8, 4), (8, 5), (8, 6), (8, 7), (8, 9), (8, 11), (8, 14), (8, 15), (8, 18), (8, 19), (8, 20), (8, 27), (8, 28),

-- Bilgisayar Laboratuvarı (9)
(9, 5), (9, 6), (9, 8), (9, 9), (9, 10), (9, 11), (9, 13), (9, 16), (9, 17), (9, 18), (9, 19), (9, 20), (9, 28),

-- Workshop Alanı (10)
(10, 4), (10, 5), (10, 6), (10, 9), (10, 10), (10, 11), (10, 12), (10, 13), (10, 16), (10, 17), (10, 18), (10, 20), (10, 28), (10, 29),

-- Video Konferans Odası (11)
(11, 2), (11, 3), (11, 4), (11, 5), (11, 6), (11, 7), (11, 9), (11, 11), (11, 13), (11, 15), (11, 16), (11, 17), (11, 18), (11, 19), (11, 20), (11, 28),

-- Mülakat Odası (12)
(12, 2), (12, 5), (12, 6), (12, 9), (12, 11), (12, 13), (12, 16), (12, 17), (12, 18), (12, 20), (12, 28);

-- Varsayılan Admin Kullanıcısı
-- Şifre: admin123 (bcrypt hash)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `unit_id`, `is_active`) VALUES
(1, 'Sistem Yöneticisi', 'admin@rezervasyon.edu.tr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1);

SET FOREIGN_KEY_CHECKS = 1;
