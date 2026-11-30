# Kökten AgroTech: Kurumsal Site ve Yönetim Paneli

Tarım makineleri üreticisi Kökten AgroTech için geliştirilen kurumsal web sitesi, ürün kataloğu ve yönetim paneli. Site yayında: **[koktenagrotech.com](https://koktenagrotech.com)**

4 kişilik bir ekip projesidir. Bu depo, portfolyo amacıyla hazırlanmış temizlenmiş bir kopyadır: gizli bilgiler, kullanıcı yüklemeleri ve log kayıtları çıkarılmış, commit geçmişi taşınmamıştır.

**Benim katkım:** yönetim panelinin tamamı, kullanıcı işlemleri (hesabım, sepet, e-postayla şifre sıfırlama), sayfaların yeniden düzenlenmesi ve sitenin CSS/JavaScript dosyaları.

## Özellikler

### Ziyaretçiler ve üyeler
- Kategoriye göre filtrelenen ürün kataloğu
- Fiyat, teknik özellik, görsel galeri ve WhatsApp ile hızlı iletişim içeren ürün detay sayfaları
- Teklif sepeti (AJAX ile ekleme/çıkarma)
- Üye kaydı, giriş, çıkış ve "Hesabım" sayfası
- E-postayla şifre sıfırlama: rastgele üretilen, süreli ve tek kullanımlık bağlantı (PHPMailer)
- İletişim formu, Hakkımızda ve SSS bölümleri

### Yönetim paneli (`admin/`)
- Ayrı yönetici girişi ve oturum kontrolü
- Dashboard: özet istatistikler
- Ürün ekleme, düzenleme, silme ve görsel yükleme
- Kategori yönetimi
- Teklif talepleri ve müşteriye e-postayla yanıt verme
- İletişim mesajları ve üye listesi
- Ana sayfa ve Hakkımızda içeriklerinin panelden düzenlenmesi
- İşlem geçmişi (log): hangi yöneticinin ne zaman ne yaptığı
- Bakım modu ve site ayarları

## Güvenlik
- Tüm veritabanı sorguları PDO hazırlanmış sorgularla (`ATTR_EMULATE_PREPARES = false`)
- Şifreler `password_hash` / `password_verify` ile saklanır ve doğrulanır
- Şifre sıfırlama bağlantısı `random_bytes` ile üretilir ve süresi dolar
- Veritabanı ve SMTP bilgileri kodda değil, git'e eklenmeyen bir ayar dosyasında veya ortam değişkenlerinde tutulur
- Hata ayrıntıları kullanıcıya gösterilmez, log dosyasına yazılır

## Teknolojiler
PHP · MySQL (PDO) · HTML · CSS · JavaScript · PHPMailer

## Klasör yapısı
```
admin/          Yönetim paneli sayfaları
assets/css/     Sayfa ve panel stilleri
assets/js/      Sayfa ve panel betikleri
assets/img/     Site görselleri
includes/       Veritabanı bağlantısı, ayarlar, ortak header/footer, PHPMailer
uploads/        Ürün görselleri (depoya dahil değil)
```

## Yerelde çalıştırma
1. Projeyi XAMPP/WAMP'ın `htdocs` klasörüne kopyalayın.
2. `includes/config.example.php` dosyasını `includes/config.local.php` olarak kopyalayın ve veritabanı, SMTP ve site adresi bilgilerinizi girin.
3. MySQL'de bir veritabanı oluşturun.

> Not: Veritabanı şeması ve örnek veriler müşteriye ait olduğu için bu depoya eklenmemiştir. Kod inceleme amacıyla paylaşılmıştır; tam çalışan bir kurulum için şema gereklidir.

## Haklar
Site tasarımı, marka, logo ve görseller Kökten AgroTech'e aittir. Bu depo yalnızca geliştiricinin portfolyosu amacıyla, izinle paylaşılmıştır.
