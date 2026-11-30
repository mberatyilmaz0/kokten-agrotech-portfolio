<?php
// =========================================================
// YÖNETİCİ PANELİ - YANITLAMA SAYFASI
// =========================================================
// Bu sayfa, adminin gelen tekliflere veya iletişim mesajlarına 
// e-posta yoluyla yanıt vermesini sağlar.

// 1. Hata Raporlama Ayarları (Geliştirme aşamasında hataları görmek için)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Güvenlik ve Veritabanı Bağlantısı
require_once 'guvenlik.php'; // Oturum kontrolü
require_once '../includes/db_baglanti.php'; // Veritabanı bağlantısı ($pdo)

// --- PHPMAILER KÜTÜPHANESİNİN DAHİL EDİLMESİ ---
// E-posta gönderimi için PHPMailer sınıflarını çağırıyoruz.
require_once '../includes/PHPMailer/Exception.php';
require_once '../includes/PHPMailer/PHPMailer.php';
require_once '../includes/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// URL'den gelen ID ve Tür parametrelerini al
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$kaynak = isset($_GET['tur']) ? $_GET['tur'] : 'teklif'; // Varsayılan 'teklif'

// Değişkenleri Başlat
$veri = null;
$mesaj_durumu = "";
$hata_mesaji = "";
$urun_listesi_html = ""; // Ekranda gösterilecek ürün/konu bilgisi

// =========================================================
// 1. ADIM: VERİTABANINDAN BİLGİLERİ ÇEKME
// =========================================================
if ($id > 0) {
    try {
        if ($kaynak == 'teklif') {
            // --- A) TEKLİF İSE ---
            
            // 1. Ana teklif bilgilerini çek
            $stmt = $pdo->prepare("SELECT * FROM teklifler WHERE id = ?");
            $stmt->execute([$id]);
            $veri = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($veri) {
                // 2. Teklife ait ürünleri detay tablosundan çek (Çoklu ürün yapısı)
                $stmt_urunler = $pdo->prepare("
                    SELECT u.ad, u.resim_url, tu.adet 
                    FROM teklif_urunler tu 
                    JOIN Urun u ON tu.urun_id = u.urun_id 
                    WHERE tu.teklif_id = ?
                ");
                $stmt_urunler->execute([$id]);
                $urunler = $stmt_urunler->fetchAll(PDO::FETCH_ASSOC);

                // 3. Ürün listesini HTML formatında hazırla (Admin panelinde göstermek için)
                if (!empty($urunler)) {
                    $urun_listesi_html = '<div style="display:flex; flex-direction:column; gap:10px; margin-top:5px;">';
                    foreach ($urunler as $u) {
                        $resim = !empty($u['resim_url']) ? '../' . $u['resim_url'] : '../assets/img/placeholder.jpg';
                        $urun_listesi_html .= '
                            <div style="display:flex; align-items:center; gap:10px; background:#f9fafb; padding:8px; border-radius:8px; border:1px solid #eee;">
                                <img src="' . htmlspecialchars($resim) . '" style="width:40px; height:40px; object-fit:cover; border-radius:6px;">
                                <div style="flex:1;">
                                    <div style="font-weight:600; font-size:0.9rem; color:#374151;">' . htmlspecialchars($u['ad']) . '</div>
                                    <div style="font-size:0.8rem; color:#6b7280;">Adet: <b>' . $u['adet'] . '</b></div>
                                </div>
                            </div>';
                    }
                    $urun_listesi_html .= '</div>';
                } else {
                    // Eski kayıtlar için geriye dönük uyumluluk (Tekli ürün yapısı)
                    if (!empty($veri['urun_id'])) {
                        $stmt_tek = $pdo->prepare("SELECT ad FROM Urun WHERE urun_id = ?");
                        $stmt_tek->execute([$veri['urun_id']]);
                        $tek_urun = $stmt_tek->fetch(PDO::FETCH_ASSOC);
                        $urun_listesi_html = '<i class="fas fa-tag"></i> ' . htmlspecialchars($tek_urun['ad'] ?? 'Bilinmeyen Ürün');
                    } else {
                        $urun_listesi_html = '<span style="color:#999;">Genel Teklif (Ürün Belirtilmemiş)</span>';
                    }
                }
            }

        } else {
            // --- B) İLETİŞİM TALEBİ İSE ---
            $stmt = $pdo->prepare("SELECT * FROM iletisimtalebi WHERE id = ?");
            $stmt->execute([$id]);
            $veri = $stmt->fetch(PDO::FETCH_ASSOC);
            // İletişim mesajlarında konu başlığını göster
            $urun_listesi_html = '<i class="fas fa-envelope"></i> Konu: ' . htmlspecialchars($veri['konu'] ?? 'Genel');
        }
    } catch (PDOException $e) { die("Veritabanı Hatası: " . $e->getMessage()); }
}

// Eğer veri bulunamazsa listeye geri gönder
if (!$veri) { header("Location: teklifler.php"); exit; }

// Formda kullanılacak değişkenleri ata
$musteri_ad  = $veri['musteri_ad'] ?? $veri['ad'] ?? 'Değerli Müşterimiz';
$gelen_mesaj = $veri['notlar'] ?? $veri['mesaj'] ?? 'Mesaj yok';
$eposta      = $veri['eposta'];
$telefon     = $veri['telefon'] ?? '-';


// =========================================================
// 2. ADIM: E-POSTA GÖNDERME İŞLEMİ
// =========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Formdan gelen verileri al
    $konu = strip_tags($_POST['konu']);
    $gonderilecek_mesaj = $_POST['mesaj'];

    $mail = new PHPMailer(true);

    try {
        // --- SUNUCU AYARLARI (SMTP) ---
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER; // Gönderici E-posta
        $mail->Password   = SMTP_PASS; // Uygulama Şifresi
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8'; // Türkçe karakter desteği

        // --- ALICI VE GÖNDEREN BİLGİLERİ ---
        $mail->setFrom(MAIL_FROM, 'Kökten Agrotech');
        $mail->addAddress($eposta, $musteri_ad); // Müşteriye gönder
        $mail->addReplyTo(MAIL_FROM, 'Kökten Agrotech'); // Yanıt adresi

        // --- LOGO GÖMME (EMBEDDING) ---
        // E-postada logo göstermek için dosyayı mail içeriğine gömüyoruz (CID yöntemi)
        $logo_yolu = __DIR__ . '/../assets/img/logo.png';
        $logo_cid = 'logo_resmi'; 
        if (file_exists($logo_yolu)) {
            $mail->addEmbeddedImage($logo_yolu, $logo_cid, 'logo.png');
        }

        // --- E-POSTA İÇERİĞİ VE TASARIMI (HTML ŞABLON) ---
        $mail->isHTML(true);
        $mail->Subject = $konu;

        $site_linki = "https://www.koktenagrotech.com"; 
        
        // Logo varsa resmi, yoksa metni kullan
        $logo_html = file_exists($logo_yolu) 
            ? "<img src='cid:$logo_cid' alt='Kökten Agrotech' style='max-width: 200px; height: auto; display: block; margin: 0 auto; border: 0;'>" 
            : "<h1 style='color: #ffffff; margin: 0; font-size: 24px;'>KÖKTEN AGROTECH</h1>";

        // Satır sonlarını HTML <br> etiketine çevir
        $gonderilecek_mesaj_br = nl2br($gonderilecek_mesaj);
        $yil = date('Y');

// E-posta HTML Şablonu
$mail->Body = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <style>
        /* E-posta istemcileri için temel stiller */
        body { margin: 0; padding: 0; background-color: #f4f4f4; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #f4f4f4; padding-bottom: 40px; }
        .main-table { background-color: #ffffff; margin: 0 auto; width: 100%; max-width: 600px; border-spacing: 0; font-family: sans-serif; color: #333333; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background-color: #ffffff; padding: 25px 20px; text-align: center; }
        .content { padding: 40px 30px; }
        .greeting { font-size: 20px; font-weight: 600; color: #2b2d42; margin-bottom: 20px; }
        .message-text { font-size: 15px; line-height: 1.6; color: #555555; margin-bottom: 30px; }
        .divider { border-top: 1px solid #eeeeee; margin: 30px 0; }
        .btn-container { text-align: center; margin: 30px 0; }
        .btn { background-color: #d90429; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; display: inline-block; }
        .footer { background-color: #2b2d42; color: #8d99ae; padding: 20px; text-align: center; font-size: 12px; line-height: 1.5; }
        .footer a { color: #ffffff; text-decoration: none; }
    </style>
</head>
<body>
    <div class='wrapper'>
        <table class='main-table' role='presentation'>
            <tr>
                <td class='header'>
                    <a href='$site_linki' target='_blank' style='text-decoration:none;'>
                        $logo_html
                    </a>
                </td>
            </tr>
            <tr>
                <td class='content'>
                    <div class='greeting'>Sayın $musteri_ad,</div>
                    
                    <div class='message-text'>
                        $gonderilecek_mesaj_br
                    </div>
                    
                    <div class='divider'></div>
                    
                    <p style='font-size: 14px; color: #888;'>
                        Başka bir sorunuz olursa bizimle her zaman iletişime geçebilirsiniz.
                    </p>

                    <div class='btn-container'>
                        <a href='$site_linki' class='btn'>Web Sitemizi Ziyaret Edin</a>
                    </div>
                    
                    <p style='font-size: 14px; font-weight: bold; color: #2b2d42; margin-top: 30px;'>
                        Saygılarımızla,<br>
                        Kökten Agrotech Ekibi
                    </p>
                </td>
            </tr>
            <tr>
                <td class='footer'>
                    <p>&copy; $yil Kökten Agrotech. Tüm hakları saklıdır.</p>
                    <p>
                        <a href='$site_linki'>www.koktenagrotech.com</a> | 
                        <a href='mailto:info@koktenagrotech.com'>info@koktenagrotech.com</a>
                    </p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;

        // HTML desteklemeyen istemciler için düz metin versiyonu
        $mail->AltBody = strip_tags($gonderilecek_mesaj) . "\n\nKökten Agrotech Ekibi";

        // E-postayı gönder
        $mail->send();

        // --- 3. DURUM GÜNCELLEME ---
        // Eğer bu bir teklif ise, durumunu 'Yanıtlandı' olarak güncelle
        if ($kaynak == 'teklif') {
            try {
                $update = $pdo->prepare("UPDATE teklifler SET durum = 'Yanıtlandı' WHERE id = ?");
                $update->execute([$id]);
            } catch(Exception $ex) { }
        }

        // --- 4. LOG KAYDI ---
        if (function_exists('logKaydet')) {
            $log_aciklama = "$musteri_ad kişisine yanıt/teklif maili gönderildi.";
            logKaydet($pdo, 'İletişim', $log_aciklama);
        }

        $mesaj_durumu = "success"; // JS'e iletilecek durum

    } catch (Exception $e) {
        $mesaj_durumu = "error";
        $hata_mesaji = $mail->ErrorInfo; // Hata detayını al
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yanıtla | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../assets/css/admin_yanitla.css">
</head>
<body>

<div class="admin-wrapper">
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <a href="teklifler.php" class="btn-back"><i class="fas fa-arrow-left"></i> Listeye Geri Dön</a>
        </div>

        <div class="grid-container">
            <div class="card">
                <h3 class="card-title"><i class="fas fa-id-card"></i> Müşteri Bilgileri</h3>
                <div class="info-item">
                    <div class="info-label">Ad Soyad</div>
                    <div class="info-value"><i class="fas fa-user"></i> <?= htmlspecialchars($musteri_ad) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">İletişim</div>
                    <div class="info-value">
                        <div style="margin-bottom:5px;"><i class="fas fa-envelope"></i> <?= htmlspecialchars($eposta) ?></div>
                        <div><i class="fas fa-phone"></i> <?= htmlspecialchars($telefon) ?></div>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Kaynak / Ürün(ler)</div>
                    <div class="info-value" style="color: var(--primary);">
                        <?= $urun_listesi_html ?>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Müşterinin Mesajı</div>
                    <div class="message-box">"<?= nl2br(htmlspecialchars($gelen_mesaj)) ?>"</div>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title"><i class="fas fa-paper-plane"></i> Yanıt Oluştur</h3>
                <form method="POST" id="yanitForm" onsubmit="btnKitle()">
                    <div class="form-group">
                        <label class="form-label">Kime</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($eposta) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konu</label>
                        <input type="text" name="konu" class="form-control" value="Mesajınız Hakkında - Kökten Agrotech" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mesaj İçeriği</label>
                        <textarea name="mesaj" rows="10" class="form-control" required spellcheck="false">Sayın <?= htmlspecialchars($musteri_ad) ?>,

Mesajınız tarafımıza ulaşmıştır. 

İlginiz için teşekkür ederiz.</textarea>
                    </div>
                    <button type="submit" class="btn-submit" id="gonderBtn">
                        <i class="fas fa-paper-plane"></i> Yanıtı Gönder
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    window.pageData = {
        status: "<?= $mesaj_durumu ?>", // Başarı/Hata durumu
        errorMsg: "<?= addslashes($hata_mesaji) ?>" // Varsa hata mesajı
    };
</script>

<script src="../assets/js/admin_yanitla.js"></script>

</body>
</html>