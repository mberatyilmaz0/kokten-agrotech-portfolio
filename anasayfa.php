<?php 
    session_start();
    require_once 'includes/db_baglanti.php'; 

    /* ================== ZİYARETÇİ SAYACI ================== */
    // Admin giriş yapmamışsa, bugünkü ziyaretçi sayısını veritabanında artırır.
    date_default_timezone_set('Europe/Istanbul');
    $bugun = date('Y-m-d');

    if (!isset($_SESSION['admin_id'])) {
        try {
            // Eğer bugün için kayıt varsa güncelle, yoksa yeni ekle (ON DUPLICATE KEY UPDATE)
            $sql_sayac = "INSERT INTO ziyaret_loglari (ziyaret_tarihi, tiklama_sayisi) 
                          VALUES (:bugun, 1) 
                          ON DUPLICATE KEY UPDATE tiklama_sayisi = tiklama_sayisi + 1";
            $stmt_sayac = $pdo->prepare($sql_sayac);
            $stmt_sayac->execute(['bugun' => $bugun]);
        } catch (PDOException $e) { error_log("Sayaç hatası: " . $e->getMessage()); }
    }
    
    $pageTitle = "Anasayfa | Kökten AgroTech";

    // --- VERİTABANI FONKSİYONLARI ---
    
    // Anasayfa vitrinindeki (Slider altı) ürün kartlarını çeker
    function get_anasayfa_vitrin_bloklari($pdo) {
        try {
            $sql = "SELECT baslik, aciklama, resim_url, etiket, link 
                    FROM AnasayfaVitrin ORDER BY siralama ASC";
            $stmt = $pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    // Hakkımızda bölümündeki metin ve istatistikleri (tecrübe, servis sayısı vb.) çeker
    function get_anasayfa_settings($pdo) {
        try {
            $sql = "SELECT anasayfa_paragraf, yillik_tecrube, yerli_uretim_yuzdesi, ilde_servis_sayisi, hikayemiz_gorsel_url 
                    FROM AnasayfaVitrin WHERE vitrin_id = 1";
            $stmt = $pdo->query($sql);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return false; }
    }

    // Slider alanında oynatılacak videoların URL listesini çeker
    function get_hero_videolari($pdo) {
        try {
            $stmt = $pdo->query("SELECT video_url FROM AnasayfaVideolari ORDER BY siralama ASC");
            return $stmt->fetchAll(PDO::FETCH_COLUMN); // Sadece URL dizisi döndür
        } catch (PDOException $e) { return []; }
    }

    // --- VERİLERİ ÇEKME VE ATAMA ---
    $vitrin_bloklari = get_anasayfa_vitrin_bloklari($pdo);
    $hakkimizda_veri = get_anasayfa_settings($pdo);
    $videolar = get_hero_videolari($pdo);

    // Veri yoksa varsayılan değerleri kullan (Null Coalescing Operator ??)
    $hakkimizda_paragraf = $hakkimizda_veri['anasayfa_paragraf'] ?? 'Şirket hikayesi bekleniyor.';
    $tecrube = $hakkimizda_veri['yillik_tecrube'] ?? '0+';
    $uretim_yuzdesi = $hakkimizda_veri['yerli_uretim_yuzdesi'] ?? '0%';
    $servis_sayisi = $hakkimizda_veri['ilde_servis_sayisi'] ?? '0';
    $hikayemiz_gorsel_yol = $hakkimizda_veri['hikayemiz_gorsel_url'] ?? 'assets/img/varsayilan.jpg';
    
    include 'includes/head.php'; 
    include 'includes/header.php';
?>

<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<style>
    /* Video yoksa gösterilecek yedek arka plan görseli */
    .hero-bg-image {
        background-image: url('assets/img/hakkımızdafoto.jpg');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
    }
    /* Video geçiş efekti için CSS ayarları */
    .hero-video {
        transition: opacity 0.5s ease-in-out; /* 0.5 saniye yumuşak geçiş */
        object-fit: cover;
    }
    .fade-out {
        opacity: 0; /* Görünmezlik sınıfı */
    }
</style>

<main style="overflow-x: hidden; width: 105%;">

    <section class="hero <?php echo empty($videolar) ? 'hero-bg-image' : ''; ?>">
        
        <?php if (!empty($videolar)): ?>
            <video id="heroPlayer" class="hero-video" autoplay muted playsinline loop>
                <source src="<?php echo htmlspecialchars($videolar[0]); ?>" type="video/mp4">
            </video>
        <?php endif; ?>

        <div class="hero-overlay"></div> <div class="hero-content" data-aos="fade-up" data-aos-duration="1200">
            <h1>Geleceğin Tarımı <br> Güçlü Yarınlar</h1>
            <p>Toprağın gücünü modern teknolojiyle birleştiriyoruz.</p>
            <a href="urunler.php" class="btn btn-primary">ÜRÜNLERİMİZİ KEŞFET</a>
        </div>
    </section>
    
    <section class="featured-products">
        <div class="container">
            <div class="section-header" data-aos="fade-down">
                <h2 class="section-title">Vitrin Ürünlerimiz</h2>
                <p class="section-subtitle">Yüksek mühendislik ve dayanıklılıkla üretilen ekipmanlarımız.</p>
            </div>
            
            <div class="product-grid">
                <?php if (empty($vitrin_bloklari)): ?>
                    <p style="text-align: center; width: 100%; color: #999;">Vitrin ürünleri bulunamadı.</p>
                <?php else: ?>
                    <?php foreach ($vitrin_bloklari as $index => $blok): ?>
                    <div class="minimal-card" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                        <div class="card-image">
                            <span class="card-tag"><?php echo htmlspecialchars($blok['etiket']); ?></span>
                            <img src="<?php echo htmlspecialchars($blok['resim_url']); ?>" alt="<?php echo htmlspecialchars($blok['baslik']); ?>">
                        </div>
                        <div class="card-info">
                            <h3><?php echo htmlspecialchars($blok['baslik']); ?></h3>
                            <p><?php echo htmlspecialchars($blok['aciklama']); ?></p>
                            <br>
                            <a href="<?php echo htmlspecialchars($blok['link'] ?? 'urunler.php'); ?>" class="btn-product-outline">İNCELE <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <section class="about-all">
        <div class="container">
            <div class="about-row">
                <div class="about-col-text" data-aos="fade-right">
                    <span class="sub-heading">HİKAYEMİZ</span>
                    <h2>Tecrübe ve Mühendisliğin <br> Buluşma Noktası.</h2>
                    
                    <p><?php echo nl2br(htmlspecialchars($hakkimizda_paragraf)); ?></p>
                    
                    <div class="stats-container">
                        <div class="stat-box">
                            <h4><?php echo htmlspecialchars($tecrube); ?></h4>
                            <p>Yıllık Tecrübe</p>
                        </div>
                        <div class="stat-box">
                            <h4><?php echo htmlspecialchars($uretim_yuzdesi); ?></h4>
                            <p>Yerli Üretim</p>
                        </div>
                        <div class="stat-box">
                            <h4><?php echo htmlspecialchars($servis_sayisi); ?></h4>
                            <p>İlde Servis</p>
                        </div>
                    </div>
                    <a href="hakkimizda.php" class="btn btn-primary">DAHA FAZLASINI OKU</a>
                </div>
                
                <div class="about-col-img" data-aos="fade-left">
                    <img src="<?php echo htmlspecialchars($hikayemiz_gorsel_yol); ?>" alt="Şirket Hikayemiz Görseli">
                </div>
            </div>
        </div>
    </section>
</main>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<script>
    // PHP dizisini JavaScript global değişkenine aktarıyoruz
    window.heroVideoList = <?php echo json_encode(!empty($videolar) ? $videolar : []); ?>;
</script>

<script src="assets/js/anasayfa.js"></script>

<?php include 'includes/footer.php'; ?>