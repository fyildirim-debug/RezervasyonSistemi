<?php
$page_title = "Yardım";
$page_header = "Yardım Merkezi";
$page_description = "Sistem kullanımı hakkında bilgi alın";

require_once 'header.php';
?>

<div class="max-w-4xl mx-auto">
    <!-- Yardım Kategorileri -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition cursor-pointer" onclick="scrollToSection('getting-started')">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                    <i class="fas fa-rocket text-blue-600 text-xl"></i>
                </div>
                <h3 class="ml-3 text-lg font-medium text-gray-900">Başlangıç</h3>
            </div>
            <p class="text-sm text-gray-600">Sisteme nasıl giriş yapılır ve temel kullanım bilgileri</p>
        </div>

        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition cursor-pointer" onclick="scrollToSection('reservations')">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                    <i class="fas fa-calendar-plus text-green-600 text-xl"></i>
                </div>
                <h3 class="ml-3 text-lg font-medium text-gray-900">Rezervasyonlar</h3>
            </div>
            <p class="text-sm text-gray-600">Salon rezervasyonu nasıl yapılır ve yönetilir</p>
        </div>

        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition cursor-pointer" onclick="scrollToSection('calendar')">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                    <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                </div>
                <h3 class="ml-3 text-lg font-medium text-gray-900">Takvim</h3>
            </div>
            <p class="text-sm text-gray-600">Takvim kullanımı ve rezervasyon görüntüleme</p>
        </div>

        <?php if (isAdmin()): ?>
        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition cursor-pointer" onclick="scrollToSection('admin')">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 bg-red-100 rounded-lg p-3">
                    <i class="fas fa-cog text-red-600 text-xl"></i>
                </div>
                <h3 class="ml-3 text-lg font-medium text-gray-900">Yönetim</h3>
            </div>
            <p class="text-sm text-gray-600">Yönetici paneli ve sistem ayarları</p>
        </div>
        <?php endif; ?>

        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition cursor-pointer" onclick="scrollToSection('troubleshooting')">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                    <i class="fas fa-tools text-yellow-600 text-xl"></i>
                </div>
                <h3 class="ml-3 text-lg font-medium text-gray-900">Sorun Giderme</h3>
            </div>
            <p class="text-sm text-gray-600">Sık karşılaşılan sorunlar ve çözümleri</p>
        </div>
    </div>

    <!-- Başlangıç -->
    <section id="getting-started" class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-rocket text-blue-600 mr-2"></i>
                Başlangıç
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Nasıl Giriş Yapılır?</h3>
                    <ol class="list-decimal list-inside space-y-2 text-sm text-gray-600">
                        <li>E-posta adresinizi ve şifrenizi girin</li>
                        <li>"Beni hatırla" seçeneği ile otomatik giriş yapabilirsiniz</li>
                        <li>Şifrenizi unuttuysanız "Şifrenizi mi unuttunuz?" linkini kullanın</li>
                    </ol>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Davet ile Kayıt</h3>
                    <p class="text-sm text-gray-600 mb-2">Sisteme sadece yönetici tarafından gönderilen davet linki ile kayıt olabilirsiniz:</p>
                    <ol class="list-decimal list-inside space-y-2 text-sm text-gray-600">
                        <li>E-posta adresinize gönderilen davet linkine tıklayın</li>
                        <li>Adınızı soyadınızı girin</li>
                        <li>En az 6 karakterlik bir şifre belirleyin</li>
                        <li>Şifrenizi tekrar girerek onaylayın</li>
                        <li>"Kaydı Tamamla" butonuna tıklayın</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Rezervasyonlar -->
    <section id="reservations" class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-calendar-plus text-green-600 mr-2"></i>
                Rezervasyonlar
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Yeni Rezervasyon Oluşturma</h3>
                    <ol class="list-decimal list-inside space-y-2 text-sm text-gray-600">
                        <li>"Rezervasyon Yap" butonuna tıklayın</li>
                        <li>Rezervasyon yapmak istediğiniz salonu seçin</li>
                        <li>Başlık ve açıklama bilgilerini girin</li>
                        <li>Başlangıç ve bitiş tarihlerini seçin</li>
                        <li>"Rezervasyon Oluştur" butonuna tıklayın</li>
                        <li>Rezervasyonunuz yönetici onayına gönderilecektir</li>
                    </ol>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Rezervasyon Durumları</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li><strong>Bekliyor:</strong> Yönetici onayı bekleyen rezervasyonlar</li>
                        <li><strong>Onaylı:</strong> Yönetici tarafından onaylanmış rezervasyonlar</li>
                        <li><strong>Reddedildi:</strong> Yönetici tarafından reddedilmiş rezervasyonlar</li>
                        <li><strong>İptal Edildi:</strong> Kullanıcı veya yönetici tarafından iptal edilmiş rezervasyonlar</li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Düzenleme ve İptal Kuralları</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li><strong>Kullanıcılar:</strong> Sadece <em>bekleyen</em> ve <em>gelecekteki</em> rezervasyonlarını düzenleyebilir veya iptal edebilir.</li>
                        <li><strong>Onaylı rezervasyonlar:</strong> Kullanıcılar tarafından <em>düzenlenemez</em> ve <em>iptal edilemez</em>.</li>
                        <li><strong>Çakışma:</strong> Bekleyen talepler birbiriyle çakışabilir; ancak <em>onay anında</em> onaylı bir rezervasyonla çakışma varsa onaylanmaz.</li>
                        <li><strong>Admin:</strong> Tüm rezervasyonları yönetebilir; onay sırasında çakışma kontrolü zorunludur.</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Haftalık Limit</h3>
                    <p class="text-sm text-gray-600">
                        Her birimin haftalık rezervasyon limiti bulunmaktadır. Limiti dolduğunuzda yeni rezervasyon yapamazsınız. 
                        Mevcut rezervasyonlarınızı "Profilim" sayfasından görebilirsiniz.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Takvim -->
    <section id="calendar" class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                Takvim Kullanımı
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Takvim Görünümleri</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li><strong>Ay Görünümü:</strong> Aylık rezervasyon takvimi</li>
                        <li><strong>Hafta Görünümü:</strong> Haftalık detaylı takvim</li>
                        <li><strong>Gün Görünümü:</strong> Günlük saat bazlı takvim</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Rezervasyon Renkleri</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li><span class="inline-block w-3 h-3 bg-green-500 rounded mr-1"></span> Yeşil: Onaylı rezervasyonlar</li>
                        <li><span class="inline-block w-3 h-3 bg-yellow-500 rounded mr-1"></span> Sarı: Bekleyen rezervasyonlar</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Hızlı Rezervasyon</h3>
                    <p class="text-sm text-gray-600">
                        Takvim üzerinde bir tarih aralığı seçerek hızlıca rezervasyon formuna ulaşabilirsiniz.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Yönetim -->
    <?php if (isAdmin()): ?>
    <section id="admin" class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-cog text-red-600 mr-2"></i>
                Yönetim Paneli
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Salon Yönetimi</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>Yeni salon ekleme ve düzenleme</li>
                        <li>Salon özelliklerini belirleme (projeksiyon, TV, vb.)</li>
                        <li>Salon kapasitesi ve konum bilgileri</li>
                        <li>Salon aktif/pasif durumu</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Kullanıcı Yönetimi</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>Kullanıcı davet etme</li>
                        <li>Kullanıcı bilgilerini düzenleme</li>
                        <li>Kullanıcı aktif/pasif durumu</li>
                        <li>Birim atama</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Rezervasyon Onayı</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>Bekleyen rezervasyonları görüntüleme</li>
                        <li>Rezervasyon onaylama ve reddetme</li>
                        <li><strong>Çakışma kontrolü:</strong> Onay sırasında aynı salon ve zaman aralığında <em>onaylı</em> rezervasyon varsa onaylanamaz.</li>
                        <li>Red sebebini belirtme</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Sorun Giderme -->
    <section id="troubleshooting" class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-tools text-yellow-600 mr-2"></i>
                Sorun Giderme
            </h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Giriş Yapamıyorum</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>E-posta ve şifrenizi doğru girdiğinizden emin olun</li>
                        <li>Büyük/küçük harf duyarlılığına dikkat edin</li>
                        <li>"Şifrenizi mi unuttunuz?" linkini kullanarak şifrenizi yenileyin</li>
                        <li>Hesabınızın aktif olduğundan emin olun</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Rezervasyon Yapamıyorum</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>Haftalık limitinizi aşıp aşmadığınızı kontrol edin</li>
                        <li>Seçtiğiniz tarihlerde çakışan rezervasyon olup olmadığını kontrol edin</li>
                        <li>Geçmiş tarih için rezervasyon yapmaya çalıştığınızdan emin olun</li>
                        <li>Salonun aktif olduğundan emin olun</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Takvim Yüklenmiyor</h3>
                    <ul class="list-disc list-inside space-y-2 text-sm text-gray-600">
                        <li>İnternet bağlantınızı kontrol edin</li>
                        <li>Sayfayı yenileyin (F5)</li>
                        <li>Tarayıcı önbelleğini temizleyin</li>
                        <li>Farklı bir tarayıcı deneyin</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

</div>

<script>
function scrollToSection(sectionId) {
    const element = document.getElementById(sectionId);
    if (element) {
        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<?php require_once 'footer.php'; ?>
