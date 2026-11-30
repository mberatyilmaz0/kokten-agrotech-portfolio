<?php
// sifremi_unuttum.php

// 1. Zaman Dilimi Ayarı (Kritik: Localhost ve PHP saati uyumu için)
date_default_timezone_set('Europe/Istanbul'); 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Gerekli kütüphane dosyaları
require 'includes/PHPMailer/Exception.php';
require 'includes/PHPMailer/PHPMailer.php';
require 'includes/PHPMailer/SMTP.php';
require 'includes/db_baglanti.php';

$mesaj = "";
$hata = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $eposta = trim($_POST['eposta']);

    // 2. Veritabanında Kullanıcı Kontrolü
    $stmt = $pdo->prepare("SELECT * FROM uye WHERE eposta = ?");
    $stmt->execute([$eposta]);
    $uye = $stmt->fetch();

    if ($uye) {
        // 3. Güvenli Token ve 1 Saatlik Geçerlilik Süresi
        $token = bin2hex(random_bytes(32));
        $sure = date("Y-m-d H:i:s", strtotime('+1 hour')); 

        // 4. Token Bilgilerini Veritabanına Yaz
        $update = $pdo->prepare("UPDATE uye SET sifre_token = ?, token_sure = ? WHERE eposta = ?");
        $update->execute([$token, $sure, $eposta]);

        // 5. PHPMailer SMTP Yapılandırması
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER; 
            $mail->Password   = SMTP_PASS; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;//gmail ortak port
            $mail->CharSet    = 'UTF-8';

            // Gönderen ve Alıcı Bilgileri
            $mail->setFrom(MAIL_FROM, 'Kökten AgroTech');
            $mail->addAddress($eposta);

            $mail->isHTML(true);
            $mail->Subject = 'Şifre Sıfırlama Talebi';
            
            // Sıfırlama bağlantısı sitenin kök adresinden (SITE_URL) oluşturulur
            $reset_link = SITE_URL . '/sifre_sifirla.php?token=' . urlencode($token);
            
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #eee; max-width: 600px;'>
                    <h2 style='color: #d90429;'>Şifre Sıfırlama Talebi</h2>
                    <p>Merhaba, hesabınız için şifre sıfırlama talebinde bulunuldu.</p>
                    <p>Yeni şifrenizi belirlemek için aşağıdaki butona tıklayabilirsiniz:</p>
                    <a href='$reset_link' style='background: #2b2d42; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block;'>Şifremi Sıfırla</a>
                    <p style='color: #666; font-size: 12px; margin-top: 20px;'>Bu bağlantı 1 saat boyunca geçerlidir. Talebi siz yapmadıysanız lütfen bu mesajı dikkate almayın.</p>
                </div>";

            $mail->send();
            
            // İşlem geçmişine log kaydı
            logKaydet($pdo, 'Sistem', "Şifre sıfırlama talebi gönderildi: " . $eposta);
            $mesaj = "Sıfırlama bağlantısı e-posta adresinize gönderildi.";

        } catch (Exception $e) {
            $hata = "E-posta gönderilemedi. SMTP Hatası: {$mail->ErrorInfo}";
        }
    } else {
        $hata = "Bu e-posta adresi sistemde kayıtlı değil.";
    }
}

// Tasarım Parçaları
$pageTitle = "Şifremi Unuttum | Kökten AgroTech";
include 'includes/head.php';
include 'includes/header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="assets/css/giris.css"> 

<div class="uyelik-container">
    <div class="uyelik-form" style="background: #fff; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 450px; margin: 50px auto;">
        
        <h2 style="text-align: center; color: #2b2d42;">Şifremi Unuttum</h2>
        <p style="text-align: center; color: #666; margin-bottom: 30px;">Bilgilerinizi sıfırlamak için kayıtlı e-postanızı girin.</p>

        <?php if($mesaj): ?>
            <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px;">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mesaj); ?>
            </div>
        <?php endif; ?>

        <?php if($hata): ?>
            <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($hata); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 20px; text-align: left;">
                <label style="display:block; margin-bottom:8px; font-weight:600;">E-posta Adresi</label>
                <input type="email" name="eposta" placeholder="E-posta adresiniz" required 
                       style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px; box-sizing:border-box;">
            </div>
            
            <button type="submit" style="width:100%; padding:15px; background:#d90429; color:white; border:none; border-radius:50px; font-weight:600; cursor:pointer; transition:0.3s;">
                Sıfırlama Linki Gönder <i class="fas fa-paper-plane"></i>
            </button>
        </form>

        <div style="margin-top: 25px; text-align: center;">
            <a href="giris.php" style="color: #2b2d42; text-decoration: none; font-weight: 600;">
                <i class="fas fa-arrow-left"></i> Giriş Sayfasına Dön
            </a>
        </div>
    </div>
</div>

<br><br>
<?php include 'includes/footer.php'; ?>