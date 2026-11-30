<?php
// sifre_sifirla.php
require_once 'includes/db_baglanti.php';

// Zaman dilimini Türkiye olarak ayarlıyoruz
date_default_timezone_set('Europe/Istanbul');

$token = $_GET['token'] ?? '';
$mesaj = "";
$hata = "";

if (empty($token)) {
    header("Location: giris.php?hata=" . urlencode("Geçersiz erişim denemesi."));
    exit;
}

// 1. Token'ın geçerliliğini ve süresini kontrol et
try {
    $simdi = date("Y-m-d H:i:s"); // PHP'nin o anki net saati
    
    // Veritabanı saati yerine PHP saatiyle kıyaslama yaparak hata önlendi
    $stmt = $pdo->prepare("SELECT * FROM uye WHERE sifre_token = ? AND token_sure > ?");
    $stmt->execute([$token, $simdi]);
    $uye = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$uye) {
        $hata = "Bağlantı geçersiz veya süresi dolmuş. Lütfen tekrar şifre sıfırlama talebi gönderin.";
    }
} catch (PDOException $e) {
    $hata = "Veritabanı hatası oluştu.";
}

// 2. Form gönderildiğinde şifreyi güncelle
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sifre_guncelle']) && isset($uye) && $uye) {
    $yeni_sifre = $_POST['sifre'];
    $sifre_tekrar = $_POST['sifre_tekrar'];

    if (strlen($yeni_sifre) < 6) {
        $hata = "Şifre en az 6 karakter olmalıdır.";
    } elseif ($yeni_sifre !== $sifre_tekrar) {
        $hata = "Şifreler birbiriyle eşleşmiyor.";
    } else {
        try {
            // Şifreyi güvenli hale getiriyoruz (password_hash)
            $hashli_sifre = password_hash($yeni_sifre, PASSWORD_DEFAULT);
            
            // Şifreyi güncelle ve kullanılan token'ı temizle
            $update = $pdo->prepare("UPDATE uye SET sifre = ?, sifre_token = NULL, token_sure = NULL WHERE uye_id = ?");
            $update->execute([$hashli_sifre, $uye['uye_id']]);
            
            // İşlem geçmişine log kaydı
            if (function_exists('logKaydet')) {
                logKaydet($pdo, 'Üye', "Şifre başarıyla sıfırlandı: " . $uye['eposta']);
            }
            
            // Giriş sayfasına yönlendir
            header("Location: giris.php?mesaj=" . urlencode("Şifreniz başarıyla güncellendi. Giriş yapabilirsiniz."));
            exit;
        } catch (PDOException $e) {
            $hata = "Şifre güncellenirken bir hata oluştu.";
        }
    }
}

// Sayfa başlığı ve site şablonu
$pageTitle = "Yeni Şifre Belirle | Kökten AgroTech";
include 'includes/head.php';
include 'includes/header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="assets/css/giris.css"> 

<div class="uyelik-container">
    <div class="uyelik-form" style="background: #fff; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 450px; margin: 50px auto;">
        
        <h2 style="text-align: center; color: #2b2d42; margin-bottom: 10px;">Yeni Şifre Belirle</h2>
        <p style="text-align: center; color: #666; margin-bottom: 30px;">Lütfen hatırlayabileceğiniz güvenli bir şifre seçin.</p>

        <?php if ($hata): ?>
            <div class="mesaj-kutu hata-bg" style="padding: 15px; border-radius: 8px; background: #f8d7da; color: #721c24; margin-bottom: 20px; text-align: center;">
                <i class="fas fa-exclamation-triangle"></i> <?= $hata ?>
            </div>
            <?php if (!isset($uye) || !$uye): ?>
                <a href="sifremi_unuttum.php" class="btn-primary" style="display:block; text-align:center; text-decoration:none; padding: 12px; background: #d90429; color: white; border-radius: 8px; font-weight: 600;">Yeni Link İste</a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (isset($uye) && $uye): ?>
            <form action="" method="POST">
                <input type="hidden" name="sifre_guncelle" value="1">
                
                <div class="form-grup" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Yeni Şifre</label>
                    <input type="password" name="sifre" placeholder="••••••••" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box;">
                </div>

                <div class="form-grup" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Şifre Tekrar</label>
                    <input type="password" name="sifre_tekrar" placeholder="••••••••" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box;">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; padding: 15px; background: #d90429; color: white; border: none; border-radius: 50px; font-weight: 600; cursor: pointer;">Şifreyi Güncelle <i class="fas fa-save"></i></button>
            </form>
        <?php endif; ?>
        
        <div style="margin-top: 25px; text-align: center;">
            <a href="giris.php" style="color: #2b2d42; text-decoration: none; font-weight: 600;">
                <i class="fas fa-arrow-left"></i> Giriş Sayfasına Dön
            </a>
        </div>
    </div>
</div>

<br><br>
<?php include 'includes/footer.php'; ?>