# Üniversite Rezervasyon Sistemi

PHP + MySQL tabanlı üniversite salon ve oda rezervasyon yönetim sistemi.

## Özellikler

- **Davetli Kayıt Sistemi**: Sadece yönetici tarafından davet edilen kullanıcılar kayıt olabilir
- **Rol Bazlı Yetkilendirme**: Admin ve kullanıcı rolleri ile farklı yetki seviyeleri
- **Salon Yönetimi**: Konferans salonları, toplantı odaları, senato odaları vb.
- **Rezervasyon Akışı**: Kullanıcı talebi → Yönetici onayı/reddi
- **Haftalık Limitler**: Birim bazında haftalık rezervasyon sınırlamaları
- **Takvim Görünümü**: FullCalendar.js ile interaktif takvim
- **Responsive Tasarım**: TailwindCSS ile mobil uyumlu arayüz
- **Güvenlik**: CSRF koruması, prepared statements, session güvenliği

## Kurulum

### Gereksinimler

- PHP >= 8.0
- MySQL >= 5.7
- Web sunucusu (Apache/Nginx)
- PHP eklentileri: PDO, PDO_MySQL, mbstring, json

### Adım 1: Dosyaları Yükleyin

Proje dosyalarını web sunucunuzun kök dizinine veya alt dizine yükleyin.

### Adım 2: Veritabanını Kurun

1. Web tarayıcınızdan `http://alan-adiniz.com/install/` adresine gidin
2. Veritabanı bağlantı bilgilerini girin:
   - Host: genellikle `localhost`
   - Kullanıcı Adı: MySQL kullanıcı adı
   - Şifre: MySQL şifresi
   - Veritabanı Adı: oluşturulacak veritabanı adı
3. "Kurulumu Başlat" butonuna tıklayın
4. Kurulum tamamlandığında admin kullanıcı bilgilerini not alın

### Adım 3: Kurulumu Tamamlayın

Kurulum başarılı olduğunda:
1. `install/` klasörünü sunucudan silin (güvenlik için)
2. `config.php` dosyasının oluşturulduğunu doğrulayın
3. Admin hesabıyla giriş yapın

## Kullanım

### Yönetici Paneli

**Kullanıcı Davet Etme:**
1. `Admin → Kullanıcı Yönetimi → Kullanıcı Davet Et`
2. E-posta adresi, rol ve birim bilgilerini girin
3. Oluşturulan davet linkini kullanıcıya gönderin

**Salon Ekleme:**
1. `Admin → Salon Yönetimi → Yeni Salon Ekle`
2. Salon bilgilerini (ad, tip, kapasite, konum) girin
3. Gerekli özellikleri seçin

**Rezervasyon Onayı:**
1. `Admin → Rezervasyonlar` veya ana paneldeki bildirimler
2. Bekleyen rezervasyonları inceleyin
3. Onayla veya reddet butonlarını kullanın

### Kullanıcı Paneli

**Kayıt Olma:**
1. E-posta adresinize gelen davet linkine tıklayın
2. Adınızı soyadınızı ve şifrenizi girin
3. Kaydınızı tamamlayın

**Rezervasyon Yapma:**
1. `Rezervasyon Yap` butonuna tıklayın
2. Salon ve tarih/saat bilgilerini seçin
3. Rezervasyon talebinizi gönderin
4. Yönetici onayını bekleyin

**Takvim Kullanımı:**
1. `Takvim` menüsüne gidin
2. Aylık/haftalık/günlük görünümler arasında geçiş yapın
3. Salon filtreleri kullanarak arama yapın
4. Tarih aralığı seçerek hızlı rezervasyon yapın

## Dosya Yapısı

```
rezerv/
├── admin/                  # Yönetici paneli
│   ├── rooms.php          # Salon yönetimi
│   ├── users.php          # Kullanıcı yönetimi
│   ├── units.php          # Birim yönetimi
│   ├── room_list.php      # Salon listesi
│   ├── room_form.php      # Salon formu
│   ├── user_list.php      # Kullanıcı listesi
│   ├── user_invite.php    # Kullanıcı davet
│   ├── user_edit.php      # Kullanıcı düzenle
│   ├── unit_list.php      # Birim listesi
│   └── unit_form.php      # Birim formu
├── ajax/                   # AJAX endpoint'leri
│   ├── check_conflict.php # Çakışma kontrolü
│   ├── add_feature.php    # Özellik ekle
│   ├── delete_feature.php # Özellik sil
│   └── resend_invite.php  # Davet yeniden gönder
├── pages/                  # Sayfa içerikleri
│   ├── reservation_list.php # Rezervasyon listesi
│   ├── reservation_add.php   # Rezervasyon ekle
│   ├── reservation_edit.php  # Rezervasyon düzenle
│   └── reservation_view.php  # Rezervasyon detay
├── install/                # Kurulum sistemi
│   ├── index.php          # Kurulum arayüzü
│   └── database.sql       # Veritabanı şeması
├── config.php              # Yapılandırma dosyası
├── functions.php           # Yardımcı fonksiyonlar
├── header.php              # Ortak başlık
├── sidebar.php             # Navigasyon menüsü
├── footer.php              # Ortak alt kısım
├── index.php               # Ana panel
├── login.php               # Giriş sayfası
├── register.php            # Kayıt sayfası
├── logout.php              # Çıkış
├── reservations.php        # Rezervasyon yönetimi
├── calendar.php            # Takvim
├── calendar_ajax.php       # Takvim verileri
├── profile.php             # Profil yönetimi
├── help.php                # Yardım sayfası
└── README.md               # Bu dosya
```

## Veritabanı Tabloları

- `users`: Kullanıcı bilgileri ve yetkileri
- `units`: Kurumsal birimler ve limitleri
- `rooms`: Salon ve oda bilgileri
- `features`: Salon özellikleri (projeksiyon, TV vb.)
- `room_features`: Salon-özellik ilişkileri
- `reservations`: Rezervasyon kayıtları
- `logs`: Sistem işlem logları

## Güvenlik

- **CSRF Koruması**: Tüm form işlemlerinde token doğrulaması
- **SQL Injection**: Prepared statements kullanımı
- **Session Güvenliği**: Güvenli session yönetimi
- **Password Hashing**: bcrypt ile şifreleme
- **Input Validation**: Girdi temizleme ve doğrulama
- **Role-Based Access**: Rol bazlı erişim kontrolü

## Özelleştirme

### Tema Renkleri
`header.php` ve `footer.php` dosyalarındaki TailwindCSS renk sınıflarını değiştirerek temayı özelleştirebilirsiniz.

### E-posta Ayarları
`config.php` dosyasında SMTP ayarlarını yapılandırarak otomatik e-posta gönderimini aktif edebilirsiniz.

### Dil Desteği
Dil dosyalarını oluşturarak çoklu dil desteği ekleyebilirsiniz.

## Sorun Giderme

### Kurulum Hataları
- Veritabanı bağlantı bilgilerini kontrol edin
- MySQL kullanıcı izinlerini doğrulayın
- PHP sürümünün >= 8.0 olduğundan emin olun

### Giriş Sorunları
- Session kaydetme izinlerini kontrol edin
- Tarayıcı çerezlerini temizleyin
- PHP timezone ayarını doğrulayın

### Takvim Yüklenmiyor
- İnternet bağlantısını kontrol edin
- FullCalendar CDN bağlantılarını doğrulayın
- Tarayıcı konsolunda hata mesajlarını kontrol edin

## Lisans

Bu proje MIT lisansı altında dağıtılmaktadır.

## Destek

Sorularınız ve destek için:
- E-posta: destek@rezervasyon.edu.tr
- Dokümantasyon: `help.php` sayfasını ziyaret edin

## Versiyon Geçmişi

### v1.0.0
- İlk sürüm
- Temel rezervasyon özellikleri
- Yönetici paneli
- Davetli kayıt sistemi
- Takvim entegrasyonu
