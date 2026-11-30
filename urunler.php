<?php
// 1. VERİTABANI BAĞLANTISI EN BAŞTA OLMALIDIR
require_once 'includes/db_baglanti.php'; 

$pageTitle = "Ürünlerimiz | Kökten AgroTech";

// --- SQL Veri Çekme Fonksiyonları ---

// Tüm kategorileri çeker (Filtre için)
function get_kategoriler_filtre($pdo) {
    try {
        $stmt = $pdo->query("SELECT ad FROM Kategori ORDER BY ad");
        return $stmt->fetchAll(PDO::FETCH_COLUMN); // Sadece kategori adlarını içeren düz bir dizi
    } catch (PDOException $e) { return []; }
}

// Tüm ürünleri çeker (STOK SÜTUNU KALDIRILDI)
function get_urunler_listesi($pdo) {
    try {
        $sql = "SELECT 
                    u.urun_id, 
                    u.ad, 
                    u.aciklama, 
                    u.teknik_ozellikler,
                    u.resim_url, 
                    k.ad AS kategori_ad
                FROM Urun u
                INNER JOIN Kategori k ON u.kategori_id = k.kategori_id
                ORDER BY k.ad, u.urun_id ASC";
        
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Ürün listesi çekme hatası: " . $e->getMessage());
        return [];
    }
}

// Verileri çekme işlemi
$kategori_adlari = get_kategoriler_filtre($pdo);
$urunler = get_urunler_listesi($pdo);

// Header/Footer dosyalarını dahil etme
include 'includes/head.php';
include 'includes/header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<main>
    <section class="products-hero" style="background-image: url('assets/img/urunlerresim.jpg');">
        <div class="hero-content" data-aos="zoom-in">
            <h1>Ürün Kataloğumuz</h1>
            <p>Sektörünüze özel, yüksek kaliteli ve dayanıklı çözümlerimiz</p>
        </div>
    </section>
    <br><br>
    <div style="text-align: center;">
        <div class="container" data-aos="fade-up">
            <div class="filter-menu">
                <button class="filter-btn active" data-filter="all">Tümü</button>
                
                <?php foreach ($kategori_adlari as $kategori_ad): 
                    // Slug oluşturma
                    $kategori_slug = strtolower(str_replace([' ', 'ğ', 'ü', 'ş', 'ı', 'ö', 'ç', '-'], ['', 'g', 'u', 's', 'i', 'o', 'c', '_'], $kategori_ad));
                ?>
                    <button class="filter-btn" data-filter="<?php echo htmlspecialchars($kategori_slug); ?>">
                        <?php echo htmlspecialchars($kategori_ad); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="products-container">
            
            <?php 
            if (empty($urunler)): 
                echo '<p style="text-align: center; padding: 50px; width: 100%;">Katalogda listelenecek ürün bulunmamaktadır.</p>';
            else:
                
                $tum_urunler = $urunler; 

                foreach ($tum_urunler as $urun): 
                    $urun_kategori_slug = strtolower(str_replace([' ', 'ğ', 'ü', 'ş', 'ı', 'ö', 'ç', '-'], ['', 'g', 'u', 's', 'i', 'o', 'c', '_'], $urun['kategori_ad'] ?? '')); // Hata Kontrolü Eklendi
                    
                    // Açıklama alanını 4 özelliğe bölmek için basit parse işlemi
                    $aciklama_satirlari = explode("\n", htmlspecialchars($urun['teknik_ozellikler'] ?? '')); 
                    $spec_items = array_slice($aciklama_satirlari, 0, 4); 
            ?>
            
            <div class="pro-card" data-category="<?php echo $urun_kategori_slug; ?>" data-aos="fade-up">
                <div class="pro-img-box">
                    <div class="badge-container">
                        <span class="badge badge-primary">YERLİ ÜRETİM</span>
                        </div>
                    
                    <img src="<?php echo htmlspecialchars($urun['resim_url'] ?? 'assets/img/placeholder.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($urun['ad'] ?? 'Ürün'); ?>">
                </div>
                
                <div class="pro-details">
                    <span class="pro-cat"><?php echo htmlspecialchars($urun['kategori_ad'] ?? 'Genel'); ?></span>
                    <h3 class="pro-title"><?php echo htmlspecialchars($urun['ad'] ?? 'İsimsiz Ürün'); ?></h3>
                    
                    <div class="spec-grid">
                        <?php 
                        $icon_classes = ['fas fa-weight-hanging', 'fas fa-layer-group', 'fas fa-ruler-combined', 'fas fa-cogs']; 
                        $i = 0;
                        foreach ($spec_items as $spec):
                            $parts = explode('|', trim($spec), 2); 
                            $label = trim($parts[0] ?? '');
                            $value = trim($parts[1] ?? $label);
                            $icon = $icon_classes[$i % count($icon_classes)]; 
                            $i++;
                            if (!empty($label) && !empty($value)):
                        ?>
                            
                            <div class="spec-item">
                                <strong><i class="<?php echo $icon; ?>"></i> <?php echo htmlspecialchars($value); ?></strong>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                    
                    <a href="urun-detay.php?id=<?php echo htmlspecialchars($urun['urun_id'] ?? ''); ?>" class="btn-card">DETAYLI İNCELE <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            
            <?php 
                endforeach; 
            endif;
            ?>
            
        </div>
    </div>
    
    <section class="bottom-cta">
        <div class="container" data-aos="fade-up">
            <h2>Özel Ölçü veya Farklı Bir İhtiyacınız mı Var?</h2>
            <p>Mühendis ekibimizle görüşerek işletmenize en uygun çözümü projelendirelim.</p>
            <a href="iletisim.php" class="btn-white">BİZİMLE İLETİŞİME GEÇİN</a>
        </div>
    </section>
</main>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 1000,
        easing: 'ease-out-cubic',
        once: true
    });

    // FİLTRELEME İÇİN JAVASCRIPT MANTIĞI 
    document.addEventListener('DOMContentLoaded', function() {
        const filterButtons = document.querySelectorAll('.filter-btn');
        const productCards = document.querySelectorAll('.pro-card');

        filterButtons.forEach(button => {
            button.addEventListener('click', () => {
                filterButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');

                const filter = button.getAttribute('data-filter');

                productCards.forEach(card => {
                    const category = card.getAttribute('data-category');
                    if (filter === 'all' || filter === category) {
                        card.style.display = 'block';
                        card.setAttribute('data-aos', 'fade-up');
                    } else {
                        card.style.display = 'none';
                        card.removeAttribute('data-aos');
                    }
                });
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>