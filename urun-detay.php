<?php
// 1. VERİTABANI BAĞLANTISI
require_once 'includes/db_baglanti.php';

// URL'den ürün ID'sini al
$urun_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// --- ÜRÜN DETAYINI VERİTABANINDAN ÇEKME ---
function get_urun_detay($pdo, $id) {
    if ($id <= 0) return false;
    try {
        $sql = "SELECT
                    u.*,
                    u.teknik_ozellikler,
                    k.ad AS kategori_ad
                FROM Urun u
                INNER JOIN Kategori k ON u.kategori_id = k.kategori_id
                WHERE u.urun_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return false; }
}

// --- EK RESİMLERİ ÇEKME ---
function get_urun_resimleri($pdo, $id) {
    try {
        $sql = "SELECT resim_url FROM UrunResimler WHERE urun_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) { return []; }
}

$urun = get_urun_detay($pdo, $urun_id);

if (!$urun) {
    $pageTitle = "Ürün Bulunamadı";
    include 'includes/head.php';
    include 'includes/header.php';
    echo '<main><section class="container" style="padding: 100px; text-align: center;"><h1>Hata: Ürün Bulunamadı!</h1><p>Aradığınız ürün kataloğumuzda mevcut değil.</p><a href="urunler.php" class="btn">Tüm Ürünlere Dön</a></section></main>';
    include 'includes/footer.php';
    exit;
}

// --- GALERİ OLUŞTURMA ---
$galeri = [];
if (!empty($urun['resim_url'])) {
    $galeri[] = str_replace('../', '', $urun['resim_url']);
}
$ek_resimler = get_urun_resimleri($pdo, $urun_id);
foreach ($ek_resimler as $ek) {
    $galeri[] = str_replace('../', '', $ek);
}
if (empty($galeri)) {
    $galeri[] = 'assets/img/placeholder.jpg';
}

// --- VERİ AYIKLAMA (YENİ SİSTEM) ---
$ham_veri = $urun['aciklama'] ?? '';
$model = "Belirtilmemiş";
$kapasite = "Belirtilmemiş";
$garanti = "2 Yıl";
$urun_hakkinda_metni = $ham_veri; 

if (strpos($ham_veri, 'VERI_START:') !== false) {
    $parcalar = explode("\n", $ham_veri, 2); 
    $veri_satiri = $parcalar[0]; 
    $urun_hakkinda_metni = isset($parcalar[1]) ? trim($parcalar[1]) : ''; 
    $veri_satiri = str_replace('VERI_START:', '', $veri_satiri);
    $veriler = explode('|||', $veri_satiri);
    
    if (isset($veriler[0]) && !empty($veriler[0])) $model = $veriler[0];
    if (isset($veriler[1]) && !empty($veriler[1])) $kapasite = $veriler[1];
    if (isset($veriler[2]) && !empty($veriler[2])) $garanti = $veriler[2];
} else {
    $model = $urun['ad'];
    $urun_hakkinda_metni = $ham_veri;
}

$teknik_ozellikler_metni = $urun['teknik_ozellikler'] ?? '';
$teknik_ozellikler_maddeleri = array_filter(explode("\n", $teknik_ozellikler_metni));

$pageTitle = htmlspecialchars($urun['ad']) . " Detayları | Kökten AgroTech";
include 'includes/head.php';
include 'includes/header.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
/* Buradaki stilleri harici CSS dosyasına almanız önerilir */
</style>

<main class="product-detail-page">
    <div class="container">
        <nav class="breadcrumb-nav">
            <a href="anasayfa.php">Anasayfa</a> <span>/</span>
            <a href="urunler.php">Ürünler</a> <span>/</span>
            <strong><?php echo htmlspecialchars($urun['ad']); ?></strong>
        </nav>

        <div class="detail-grid">
            <div class="product-gallery">
                <span class="product-badge">YERLİ ÜRETİM</span>
                <div class="main-image-container" id="swipe-container">
                    <?php if (count($galeri) > 1): ?>
                        <button class="nav-btn prev-btn" onclick="changeSlide(-1)"><i class="fas fa-chevron-left"></i></button>
                        <button class="nav-btn next-btn" onclick="changeSlide(1)"><i class="fas fa-chevron-right"></i></button>
                    <?php endif; ?>
                    <img id="mainImage" src="<?php echo htmlspecialchars($galeri[0]); ?>" alt="<?php echo htmlspecialchars($urun['ad']); ?>">
                </div>
                <?php if (count($galeri) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($galeri as $index => $resim): ?>
                        <div class="thumb-item <?php echo $index === 0 ? 'active' : ''; ?>" onclick="setImageByIndex(<?php echo $index; ?>)">
                            <img src="<?php echo htmlspecialchars($resim); ?>" alt="Ürün">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="product-info-col">
                <div>
                    <span class="category-tag"><?php echo htmlspecialchars($urun['kategori_ad']); ?></span>
                    <h1 class="product-name"><?php echo htmlspecialchars($urun['ad']); ?></h1>
                    
                    <div class="product-price-box">
                        <?php if(!empty($urun['fiyat']) && $urun['fiyat'] > 0): ?>
                            <span class="price-amount"><?php echo number_format($urun['fiyat'], 2, ',', '.'); ?></span>
                            <span class="price-currency">TL</span>
                        <?php else: ?>
                            <span class="price-ask">Fiyat Teklifte Belirtilecektir</span>
                        <?php endif; ?>
                    </div>

                    <div class="specs-summary">
                        <div class="spec-item"><span>MODEL</span> <strong><?php echo htmlspecialchars($model); ?></strong></div>
                        <div class="spec-item"><span>KAPASİTE</span> <strong><?php echo htmlspecialchars($kapasite); ?></strong></div>
                        <div class="spec-item"><span>GARANTİ</span> <strong><?php echo htmlspecialchars($garanti); ?></strong></div>
                    </div>

                    <div class="product-desc">
                        <h3>Ürün Açıklaması</h3>
                        <p><?php echo nl2br(htmlspecialchars($urun_hakkinda_metni)); ?></p>
                    </div>

                    <div class="product-features">
                        <h3>Teknik Özellikler</h3>
                        <?php if (!empty($teknik_ozellikler_maddeleri)): ?>
                            <div class="features-list-grid">
                                <?php
                                $all_icons = ['fas fa-tools', 'fas fa-check-circle', 'fas fa-truck-loading', 'fas fa-cogs', 'fas fa-bolt', 'fas fa-tractor'];
                                $i = 0;
                                foreach ($teknik_ozellikler_maddeleri as $madde):
                                    $madde = trim($madde);
                                    if (empty($madde)) continue;
                                    $icon_class = $all_icons[$i % count($all_icons)];
                                    $i++;
                                ?>
                                    <div class="feature-item-card"><i class="<?php echo $icon_class; ?>"></i><p><?php echo htmlspecialchars($madde); ?></p></div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #6c757d;">Teknik özellik belirtilmemiş.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="action-area">
                    <div class="action-row">
                        <button type="button" class="btn-action btn-offer" onclick="sepeteEkle(<?php echo $urun['urun_id']; ?>)">
                            <i class="fas fa-cart-plus"></i> SEPETE EKLE
                        </button>

                        <a href="https://wa.me/905327867205?text=Merhaba,%20<?php echo urlencode($urun['ad']); ?>%20hakkında%20bilgi%20almak%20istiyorum." target="_blank" class="btn-action btn-whatsapp"><i class="fab fa-whatsapp"></i> WHATSAPP</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="btn-back-container">
            <a href="urunler.php" class="btn-back"><i class="fas fa-arrow-left"></i> Tüm Ürünlere Geri Dön</a>
        </div>

    </div>
</main>

<div class="model-viewer-wrapper" style="position: relative; width: 80%; height: 75vh; margin: 50px auto;">
    <div id="loading-text" style="position: absolute; top:50%; left:50%; transform:translate(-50%, -50%); color: #333; font-weight: bold; z-index: 5;">
        3D Model Yükleniyor...
    </div>
    <div id="canvas-container" style="width: 100%; height: 100%; background: #eef2f3; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.1); overflow: hidden;"></div>
    <div class="controls-panel">
        <div style="font-weight: 700; color: #333; font-size: 1rem; min-width: 40px; text-align:right;">
            <span id="degreeDisplay">0°</span>
        </div>
        <input type="range" id="rotationSlider" min="0" max="360" value="0" step="1" style="cursor: grab;">
        <button onclick="resetCamera()" style="background: #fff; color: #333; border: 1px solid #ccc; padding: 8px 12px; border-radius: 50%; cursor: pointer;" title="Sıfırla">
            <i class="fas fa-sync-alt"></i>
        </button>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128/examples/js/controls/OrbitControls.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128/examples/js/loaders/GLTFLoader.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128/examples/js/loaders/RGBELoader.js"></script>

<script>
    window.productImages = <?php echo json_encode($galeri); ?>;
</script>

<script src="assets/js/urun-detay.js"></script>

<?php include 'includes/footer.php'; ?>