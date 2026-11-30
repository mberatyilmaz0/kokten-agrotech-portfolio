<?php
// Veritabanı bağlantı dosyasını sayfaya dahil et
require_once 'includes/db_baglanti.php';

// Veritabanından bakım modu ayarını (0 veya 1) çek
$sorgu = $pdo->query("SELECT bakim_modu FROM ayarlar WHERE id = 1");
$ayar = $sorgu->fetch(PDO::FETCH_ASSOC);

// Bakım modu KAPALI ise (0), kullanıcıyı bu ekranda tutma, anasayfaya yönlendir
if ($ayar['bakim_modu'] == 0) {
    header("Location: anasayfa.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bakımdayız | Kökten Agrotech</title>
    <style>
        /* Sayfa düzeni ve stil ayarları */
        body { text-align: center; padding: 100px; font-family: sans-serif; background: #edf2f4; }
        h1 { font-size: 50px; color: #d90429; }
        p { font-size: 20px; color: #2b2d42; }
        .logo { max-width: 200px; margin-bottom: 30px; }
    </style>
</head>
<body>
    <img src="assets/img/logo.png" class="logo">
    <h1>Size Daha İyi Hizmet Verebilmek İçin Bakımdayız!</h1>
    <p>Çok yakında tekrar yayında olacağız. Anlayışınız için teşekkür ederiz.</p>
    
    <script>
        // Sayfayı her 10 saniyede bir yenileyerek bakım modunun bitip bitmediğini kontrol et
        setTimeout(function(){
            location.reload();
        }, 10000); 
    </script>
</body>
</html>