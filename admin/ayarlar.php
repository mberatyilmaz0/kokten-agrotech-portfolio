<?php
require_once 'guvenlik.php'; // admin yetki kontrolü
require_once '../includes/db_baglanti.php'; // veritabanı bağlantısı

$aktif_sayfa = 'ayarlar'; 
$mesaj = "";
$hata = "";

// form gönderildiyse ayarları güncelle
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ayarlari_kaydet'])) {
    
    // formdan gelen veriler temizlenir
    $telefon     = trim($_POST['telefon']);
    $eposta      = trim($_POST['eposta']);
    $adres       = trim($_POST['adres']);
    $instagram   = trim($_POST['instagram']);
    $facebook    = trim($_POST['facebook']);
    $harita      = $_POST['harita_iframe']; 
    $bakim_modu  = isset($_POST['bakim_modu']) ? 1 : 0; // checkbox açık/kapalı kontrolü

    try {
        // ayarlar tablosundaki tek kaydı güncelle
        $sql = "UPDATE ayarlar SET 
                telefon = ?, 
                eposta = ?, 
                adres = ?, 
                instagram = ?, 
                facebook = ?, 
                harita_iframe = ?,
                bakim_modu = ? 
                WHERE id = 1";
        
        $stmt = $pdo->prepare($sql); // sql enjeksiyonuna karşı prepared statement
        $stmt->execute([$telefon, $eposta, $adres, $instagram, $facebook, $harita, $bakim_modu]);
        
        // yapılan işlem loglanır
        logKaydet($pdo, 'Ayarlar', "Genel site ayarları güncellendi.");
        
        // başarılı işlem sonrası yönlendirme
        header("Location: ayarlar.php?mesaj=" . urlencode("Ayarlar başarıyla güncellendi!"));
        exit;
        
    } catch (PDOException $e) {
        // veritabanı hatası yakalanır
        $hata = "Hata oluştu: " . $e->getMessage();
    }
}

// mevcut ayarları formda göstermek için veritabanından çek
$sorgu = $pdo->query("SELECT * FROM ayarlar WHERE id = 1");
$ayar = $sorgu->fetch(PDO::FETCH_ASSOC);

// url üzerinden gelen mesaj güvenli hale getirilir
if (isset($_GET['mesaj'])) $mesaj = htmlspecialchars($_GET['mesaj']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Genel Ayarlar | Kökten AgroTech Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="sidebar.css">
    <link rel="stylesheet" href="../assets/css/admin_ayarlar.css">
</head>
<body>

<div class="admin-wrapper" style="display: flex;">
    <?php require_once '../includes/sidebar.php'; // sol menü ?>
    
    <div class="main-content">
        <h1><i class="fas fa-cog"></i> Genel Site Ayarları</h1>

        <!-- başarı ve hata mesajları -->
        <?php if($mesaj) echo "<div class='mesaj'>$mesaj</div>"; ?>
        <?php if($hata) echo "<div class='hata'>$hata</div>"; ?>
        
        <form action="" method="post">
            <input type="hidden" name="ayarlari_kaydet" value="1">

            <!-- iletişim bilgileri -->
            <div class="card">
                <h2><i class="fas fa-info-circle"></i> İletişim Bilgileri</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Telefon Numarası</label>
                        <input type="text" name="telefon" value="<?= htmlspecialchars($ayar['telefon']); ?>">
                    </div>
                    <div class="form-group">
                        <label>E-posta Adresi</label>
                        <input type="email" name="eposta" value="<?= htmlspecialchars($ayar['eposta']); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Google Haritalar Iframe Kodu</label>
                    <textarea name="harita_iframe" rows="4"><?= $ayar['harita_iframe']; ?></textarea>
                </div>
            </div>

            <!-- sosyal medya ve adres -->
            <div class="card">
                <h2><i class="fas fa-share-alt"></i> Sosyal Medya ve Adres</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Instagram Linki</label>
                        <input type="text" name="instagram" value="<?= htmlspecialchars($ayar['instagram']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Facebook Linki</label>
                        <input type="text" name="facebook" value="<?= htmlspecialchars($ayar['facebook']); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Fiziksel Adres</label>
                    <textarea name="adres" rows="3"><?= htmlspecialchars($ayar['adres']); ?></textarea>
                </div>
            </div>

            <!-- bakım modu ayarı -->
            <div class="card">
                <h2><i class="fas fa-tools"></i> Site Durumu</h2>
                <div class="form-group">
                    <label>Bakım Modu</label>
                    <label class="switch">
                        <input type="checkbox" name="bakim_modu" <?= ($ayar['bakim_modu'] == 1) ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div style="text-align: right;">
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Tüm Ayarları Kaydet
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

</body>
</html>
