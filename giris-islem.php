<?php
session_start();
// Bağlantı dosyanızın yolunu kontrol edin.
require_once 'includes/db_baglanti.php'; 

// Güvenli Yönlendirme Fonksiyonu
// Hata mesajı varsa session'a kaydeder ve belirtilen sayfaya yönlendirir.
function yonlendir($hata = null, $hedef = 'giris.php') {
    if ($hata) {
        $_SESSION['login_hata_mesaji'] = $hata;
    }
    header("Location: $hedef");
    exit;
}

// Sadece POST isteği ile gelindiğinden emin ol (Doğrudan URL erişimini engelle)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    yonlendir();
}

// 1. Verileri al ve temizle
$eposta = trim($_POST['email'] ?? '');
$sifre = $_POST['sifre'] ?? ''; 

// Boş alan kontrolü
if (empty($eposta) || empty($sifre)) {
    yonlendir("Lütfen e-posta ve şifrenizi girin.");
}

try {
    // 2. Üyeyi ve Yönetici Rolünü Bul
    // E-postaya göre üyeyi çekerken, aynı zamanda yönetici tablosunda kaydı var mı diye kontrol eder (LEFT JOIN).
    $sql = "SELECT 
                u.uye_id, u.ad, u.soyad, u.sifre, u.eposta,
                y.yonetici_id, y.rol
            FROM uye u  
            LEFT JOIN yonetici y ON u.uye_id = y.uye_id
            WHERE u.eposta = ? LIMIT 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$eposta]);
    $kullanici = $stmt->fetch(PDO::FETCH_ASSOC);

    // 3. Kullanıcı Kontrolü ve Şifre Doğrulama
    // Kullanıcı bulunduysa ve girilen şifre hash ile eşleşiyorsa içeri gir.
    if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
        
        // --- DEĞİŞİKLİK BURADA BAŞLIYOR ---
        
        // Güvenlik Önlemi: Yönetici Girişini Engelleme
        // Eğer giriş yapan kişinin 'yonetici_id'si varsa (yani Admin ise), 
        // bu panelden (Müşteri Girişi) girmesini engelle ve genel bir hata ver.
        if (!empty($kullanici['yonetici_id'])) {
            yonlendir("Kullanıcı bulunamadı.");
        }

        // --- DEĞİŞİKLİK BURADA BİTİYOR ---

        // 4. Sadece Normal Üye Girişi: Oturum Değişkenlerini Kur
        unset($kullanici['sifre']); // Güvenlik için şifreyi bellekten sil

        // Sadece normal üye bilgilerini kaydet (Admin bilgileri alınmaz)
        $_SESSION['oturum_aktif'] = true;
        $_SESSION['uye_id'] = $kullanici['uye_id'];
        
        // Header'da göstermek için ad ve soyadı oturuma atıyoruz (Kritik nokta)
        $_SESSION['uye_ad'] = $kullanici['ad'] . ' ' . $kullanici['soyad']; 
        
        $_SESSION['eposta'] = $kullanici['eposta'];
        
        // Başarılı giriş sonrası Anasayfaya yönlendir
        yonlendir(null, 'anasayfa.php');

    } else {
        // Hata: Kullanıcı bulunamadı VEYA Şifre yanlış
        yonlendir("Girdiğiniz e-posta veya şifre hatalı.");
    }

} catch (PDOException $e) {
    // Veritabanı hatası oluşursa log tut ve kullanıcıya genel hata göster
    error_log("Giriş İşlemi DB Hatası: " . $e->getMessage());
    yonlendir("Sistemde bir sorun oluştu.");
}
?>