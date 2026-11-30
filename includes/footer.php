<?php
// Veritabanından site genel ayarlarını (telefon, adres vb.) çekme işlemi
try {
    $ayar_sorgu = $pdo->query("SELECT * FROM ayarlar WHERE id = 1");
    $site_ayarlar = $ayar_sorgu->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Veritabanı hatası olursa veya veri yoksa varsayılan değerleri kullan
    $site_ayarlar = [
        'telefon' => '+90 (532) 786 72 05',
        'eposta' => 'info@koktenagrotech.com',
        'adres' => 'Fatih Mah. Gökpınar Cad. No:238/9 Çeltik/KONYA',
        'facebook' => '#',
        'instagram' => '#'
    ];
}
?>

<footer class="main-footer">
    <div class="container footer-grid">
        
        <div class="footer-section about">
            <h4>Kökten Agrotech</h4>
            <p>Tarım makineleri alanındaki tecrübemizi kaliteyle buluşturarak, toprağa güç katan ve çiftçimize güven veren çözümler sunuyoruz.</p>
        </div>
        
        <div class="footer-section links">
            <h4>Hızlı Erişim</h4>
            <ul>
                <li><a href="anasayfa.php">Anasayfa</a></li>
                <li><a href="hakkimizda.php">Hakkımızda</a></li>
                <li><a href="urunler.php">Ürünler</a></li>
                <li><a href="iletisim.php">İletişim</a></li>
            </ul>
        </div>
        
        <div class="footer-section contact">
            <h4>İletişim</h4>
            
            <p><i class="fas fa-map-marker-alt"></i>
                <?php echo !empty($site_ayarlar['adres']) ? htmlspecialchars($site_ayarlar['adres']) : 'Adres bilgisi girilmemiştir.'; ?>
            </p>
            
            <p><i class="fas fa-phone"></i>
                <?php echo !empty($site_ayarlar['telefon']) ? htmlspecialchars($site_ayarlar['telefon']) : '+90 --- --- -- --'; ?>
            </p>
            
            <p><i class="fas fa-envelope"></i>
                <?php echo !empty($site_ayarlar['eposta']) ? htmlspecialchars($site_ayarlar['eposta']) : 'info@site.com'; ?>
            </p>
        </div>
        
        <div class="footer-section social">
            <h4>Bizi Takip Edin</h4>
            <a href="<?php echo htmlspecialchars($site_ayarlar['facebook'] ?? '#'); ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
            <a href="https://www.tiktok.com/@koktenagrotech" target="_blank"><i class="fab fa-tiktok"></i></a>
            <a href="<?php echo htmlspecialchars($site_ayarlar['instagram'] ?? '#'); ?>" target="_blank"><i class="fab fa-instagram"></i></a>
        </div>
    </div>

    <div class="footer-bottom">
        <p>© <?php echo date("Y"); ?> Kökten Agrotech & Trailer Solutions. Tüm Hakları Saklıdır.</p>
    </div>
</footer>