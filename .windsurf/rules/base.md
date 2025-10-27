---
trigger: always_on
---

# 🎯 Proje Yol Haritası ve Teknik Plan

## 1. Proje Özeti

Sistem, **PHP + MySQL** altyapısında çalışan bir **rezervasyon ve
yönetim paneli** projesidir.\
Amaç, üniversite bünyesindeki **konferans salonları, toplantı odaları,
senato odaları** gibi alanların yönetici tarafından tanımlanması ve
kullanıcılar tarafından randevu ile talep edilmesidir.

Sadece **davet bağlantısı (invite URL)** üzerinden üyelik yapılabilir;
açık kayıt yoktur.

------------------------------------------------------------------------

## 2. Ana Bileşenler

### 2.1. Kullanıcı Rolleri

-   **Yönetici (Admin):**
    -   Yeni kullanıcıları davet URL'si ile sisteme alır.
    -   Salon/oda ekler, düzenler, siler.
    -   Salon özelliklerini (örneğin: projeksiyon, televizyon, ses
        sistemi) tanımlar.
    -   Randevu taleplerini onaylar veya reddeder.
    -   Haftalık randevu haklarını birim bazında belirler.
-   **Kullanıcı:**
    -   Sadece davet linkiyle üye olabilir.
    -   Bağlı bulunduğu birim üzerinden salon rezervasyonu talep eder.
    -   Takvim üzerinden uygunlukları görür.
    -   Onaylı rezervasyonları görüntüler.

------------------------------------------------------------------------

## 3. Teknik Mimarî

### 3.1. Diller ve Teknolojiler

-   **Backend:** PHP (\>=8.0)
-   **Veritabanı:** MySQL
-   **Frontend:** HTML5, TailwindCSS, JavaScript (interaktif takvim
    için)
-   **Kurulum:** `/install/` klasörü üzerinden yapılandırma

### 3.2. Global Yapı (include sistemi)

Global bileşenler tek bir noktadan çağrılacak: - `header.php` → Ortak
başlık ve meta bilgileri\
- `sidebar.php` → Menü ve navigasyon\
- `footer.php` → Ortak alt kısım\
- `config.php` → Veritabanı bağlantısı\
- `functions.php` → Ortak PHP fonksiyonları

------------------------------------------------------------------------

## 4. Kurulum (Installer) Sistemi

### 4.1. Klasör: `/install/`

İlk kurulum adımları burada yapılır.

-   `database.sql` → Tüm tablo yapıları, örnek veriler, varsayılan admin
    oluşturma.
-   `kur.php` → Kullanıcı arayüzü üzerinden:
    -   Veritabanı bilgilerini alır (host, user, pass, dbname).
    -   `config.php` dosyasını otomatik oluşturur.
    -   Veritabanını kurar veya resetler.
    -   İlk admin hesabını tanımlar.

> Eğer sistem daha önce kurulmuşsa, kurulum sayfası bu durumu algılar ve
> kullanıcıya "yeniden kurulum" seçeneği sunar.

------------------------------------------------------------------------

## 5. Veritabanı Yapısı (Temel Taslak)

**Tablolar:** - `users` → id, name, email, password, role, unit_id,
invite_token\
- `units` → id, name, weekly_limit\
- `rooms` → id, name, type, capacity, features (JSON) - `reservations` →
id, user_id, room_id, date_start, date_end, status (pending, approved,
rejected) - `features` → id, name (örnek: projeksiyon, tv) - `logs` →
işlem kayıtları

> `features` sütunu JSON olarak tutulabilir (ör.
> `["projeksiyon", "tv"]`).

------------------------------------------------------------------------

## 6. Rezervasyon Sistemi

### 6.1. Kullanıcı Tarafı

-   Takvim görünümü (örneğin FullCalendar.js)
-   Sadece uygun zaman dilimlerini seçebilir.
-   Aynı tarih/saatte çakışma varsa sistem engeller.
-   Rezervasyon talebi "onay bekliyor" statüsünde oluşturulur.

### 6.2. Yönetici Tarafı

-   Randevuları listeler, onaylar, reddeder.
-   Çakışma kontrolü backend tarafında yapılır.
-   Haftalık limit kontrolü: kullanıcı biriminin limitini aşamaz.

------------------------------------------------------------------------

## 7. Arayüz Tasarımı (TailwindCSS)

### 7.1. Genel Tasarım İlkeleri

-   **Responsive** yapı.
-   **Dashboard** stili layout.
-   Modern ve sade renk paleti.
-   Bildirimler (alert/snackbar).
-   Takvim görünümü (haftalık/günlük).


------------------------------------------------------------------------

## 8. Güvenlik ve Yetkilendirme

-   **Session tabanlı kimlik doğrulama**
-   **CSRF koruması** (form token)
-   **Prepared statements** (SQL Injection koruması)
-   **Password hashing (bcrypt)**

------------------------------------------------------------------------

## 9. Geliştirme Aşamaları (Roadmap)

  ------------------------------------------------------------------------
  Aşama               Başlık                   Açıklama
  ------------------- ------------------------ ---------------------------
  1                   Kurulum sistemi          `/install/` klasörünün ve
                                               `database.sql` yapısının
                                               tamamlanması

  2                   Global yapı              header, sidebar, footer ve
                                               config dosyalarının
                                               oluşturulması

  3                   Auth sistemi             Giriş, çıkış, davetli kayıt
                                               sistemi

  4                   Yönetici paneli          Salon, özellik, kullanıcı,
                                               birim yönetimi

  5                   Kullanıcı paneli         Takvim üzerinden
                                               rezervasyon talebi

  6                   Rezervasyon onay akışı   Yönetici onay sistemi,
                                               bildirimler

  7                   UI/UX geliştirme         TailwindCSS ile responsive
                                               arayüz

  8                   Güvenlik testleri        XSS, SQLi, Session
                                               güvenliği kontrolleri

  9                   Final test ve deployment Test ortamı kurulumu ve
                                               dağıtım
  ------------------------------------------------------------------------

------------------------------------------------------------------------

## 10. Genişletilebilirlik (Future Scope)

-   Email ile davet gönderimi (SMTP)
-   REST API ile mobil erişim
-   Çoklu dil desteği (lang klasörü)
-   Log ve raporlama modülü
