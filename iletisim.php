<?php
// Oturumu başlat
session_start(); 
require_once 'includes/db_baglanti.php'; 

// --- 1. FORM GÖNDERİLDİYSE İŞLEM YAP ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Verileri al ve temizle
    $ad      = isset($_POST['ad']) ? trim($_POST['ad']) : '';
    $telefon = isset($_POST['telefon']) ? trim($_POST['telefon']) : '';
    $eposta  = isset($_POST['eposta']) ? trim($_POST['eposta']) : '';
    $konu    = isset($_POST['konu']) ? trim($_POST['konu']) : '';
    $mesaj   = isset($_POST['mesaj']) ? trim($_POST['mesaj']) : '';

    // Zorunlu alan kontrolü
    if (empty($ad) || empty($eposta) || empty($mesaj)) {
        $_SESSION['hata_mesaji'] = "Lütfen isim, e-posta ve mesaj alanlarını doldurun.";
    } else {
        try {
            // Veritabanına Ekleme
            $sql = "INSERT INTO iletisimtalebi (ad, telefon, eposta, konu, mesaj, tarih) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $sonuc = $stmt->execute([$ad, $telefon, $eposta, $konu, $mesaj]);

            if ($sonuc) {
                $_SESSION['basari_mesaji'] = "Mesajınız başarıyla bize ulaştı. En kısa sürede dönüş yapacağız.";
            } else {
                $_SESSION['hata_mesaji'] = "Mesaj kaydedilemedi.";
            }
        } catch (PDOException $e) {
            $_SESSION['hata_mesaji'] = "Veritabanı Hatası: " . $e->getMessage();
        }
    }
    
    // İşlem bitince sayfayı kendine yönlendir (PRG Pattern)
    header("Location: iletisim.php");
    exit;
}
// -----------------------------------------------------------

$pageTitle = "İletişim | Kökten AgroTech";

// --- VERİTABANINDAN AYARLARI ÇEK ---
try {
    $ayar_sorgu = $pdo->query("SELECT * FROM ayarlar WHERE id = 1");
    $site_ayarlar = $ayar_sorgu->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $site_ayarlar = []; 
}

// --- Başarı/Hata Mesajlarını Yakala ve Temizle ---
$js_mesaj_turu = '';
$js_mesaj_text = '';

if (isset($_SESSION['basari_mesaji'])) {
    $js_mesaj_turu = 'success';
    $js_mesaj_text = $_SESSION['basari_mesaji'];
    unset($_SESSION['basari_mesaji']);
} elseif (isset($_SESSION['hata_mesaji'])) {
    $js_mesaj_turu = 'error';
    $js_mesaj_text = $_SESSION['hata_mesaji'];
    unset($_SESSION['hata_mesaji']);
}

include 'includes/head.php';
include 'includes/header.php';
?>

<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<main>
    <section class="contact-hero" style="background-image: url('assets/img/hakkımızdafoto.jpg');">
        <div class="hero-content" data-aos="zoom-in">
            <h1>Bizimle İletişime Geçin</h1>
            <p>Projeleriniz ve tüm sorularınız için uzman ekibimiz sizi bekliyor.</p>
        </div>
    </section>

    <div class="contact-container">
        
        <div class="contact-grid">
            <div class="contact-info-card" data-aos="fade-right">
                <div class="info-header"><h3>İletişim Bilgileri</h3></div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="info-details">
                        <h5>Adresimiz</h5>
                        <p><?php echo nl2br(htmlspecialchars($site_ayarlar['adres'] ?? 'Fatih Mah. Gökpınar Cad. No:238/9 Çeltik/KONYA')); ?></p>
                    </div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-phone-alt"></i></div>
                    <div class="info-details">
                        <h5>Bizi Arayın</h5>
                        <p><?php echo htmlspecialchars($site_ayarlar['telefon'] ?? '+90 (532) 786 72 05'); ?></p>
                    </div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-envelope-open-text"></i></div>
                    <div class="info-details">
                        <h5>E-Posta</h5>
                        <p><?php echo htmlspecialchars($site_ayarlar['eposta'] ?? 'info@koktenagrotech.com'); ?></p>
                    </div>
                </div>
                <div class="social-links">
                    <a href="<?php echo htmlspecialchars($site_ayarlar['facebook'] ?? '#'); ?>" class="social-btn" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="<?php echo htmlspecialchars($site_ayarlar['instagram'] ?? '#'); ?>" class="social-btn" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="https://www.tiktok.com/@koktenagrotech" class="social-btn" target="_blank"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>

            <div class="contact-form-card" data-aos="fade-left">
                <h3>Bize Yazın</h3>
                <form action="" method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <input type="text" class="form-style" name="ad" placeholder="Ad Soyad" required>
                        <input type="text" class="form-style" name="telefon" placeholder="Telefon">
                    </div>
                    <input type="email" class="form-style" name="eposta" placeholder="E-Posta" required>
                    <input type="text" class="form-style" name="konu" placeholder="Konu" required>
                    <textarea class="form-style" rows="4" name="mesaj" placeholder="Mesajınız..." required></textarea>
                    <button type="submit" class="btn-send">MESAJI GÖNDER <i class="fas fa-paper-plane"></i></button>
                </form>
            </div>
        </div>

        <section class="faq-section" data-aos="fade-up">
            <h2 class="faq-title">Sıkça Sorulan Sorular</h2>
            <div class="accordion">
                <?php for($i=1; $i<=3; $i++): 
                    $soru = $site_ayarlar["sss_soru$i"] ?? '';
                    $cevap = $site_ayarlar["sss_cevap$i"] ?? '';
                    if(!empty($soru)): 
                ?>
                    <div class="accordion-item">
                        <button class="accordion-header">
                            <?php echo htmlspecialchars($soru); ?> <span class="icon">+</span>
                        </button>
                        <div class="accordion-content">
                            <p><?php echo nl2br(htmlspecialchars($cevap)); ?></p>
                        </div>
                    </div>
                <?php endif; endfor; ?>
            </div>
        </section>

        <?php if (!empty($site_ayarlar['harita_iframe'])): ?>
        <div class="map-card" data-aos="fade-up">
            <?php echo $site_ayarlar['harita_iframe']; ?>
        </div>
        <?php endif; ?>

    </div>
</main>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<script>
    window.pageData = {
        type: '<?php echo $js_mesaj_turu; ?>',
        message: '<?php echo $js_mesaj_text; ?>'
    };
</script>

<script src="assets/js/contact.js"></script>

<?php include 'includes/footer.php'; ?>