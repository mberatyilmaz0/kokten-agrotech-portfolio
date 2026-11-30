<?php
$pageTitle = "Teklif Sepetim";
require_once 'includes/db_baglanti.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- ÜYE BİLGİLERİ ---
$kullanici_bilgi = ['ad_soyad' => '', 'telefon' => '', 'eposta' => ''];
if (isset($_SESSION['uye_id'])) {
    try {
        $stmt_uye = $pdo->prepare("SELECT ad, soyad, telefon, eposta FROM uye WHERE uye_id = ?");
        $stmt_uye->execute([$_SESSION['uye_id']]);
        $uye = $stmt_uye->fetch(PDO::FETCH_ASSOC);
        if ($uye) {
            $kullanici_bilgi['ad_soyad'] = $uye['ad'] . ' ' . $uye['soyad'];
            $kullanici_bilgi['telefon'] = $uye['telefon'];
            $kullanici_bilgi['eposta'] = $uye['eposta'];
        }
    } catch (Exception $e) {}
}

// --- SEPET VERİLERİ ---
$sepet_urunler = [];
$toplam_tutar = 0;
if (!empty($_SESSION['sepet'])) {
    $ids = implode(',', array_keys($_SESSION['sepet']));
    if (!empty($ids)) {
        $sql = "SELECT * FROM Urun WHERE urun_id IN ($ids)";
        $stmt = $pdo->query($sql);
        $sepet_urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// --- TEKLİF GÖNDERME İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['teklif_gonder'])) {
    if (!empty($_SESSION['sepet'])) {
        $ad = htmlspecialchars($_POST['ad']);
        $tel = htmlspecialchars($_POST['tel']);
        $email = htmlspecialchars($_POST['email']);
        $not = htmlspecialchars($_POST['not']);

        // Sepetteki ilk ürünün ID'sini al (Admin panelindeki "urun_id" sütunu için)
        reset($_SESSION['sepet']); 
        $ilk_urun_id = key($_SESSION['sepet']); 

        try {
            // Ana tabloya ekleme
            $stmt = $pdo->prepare("INSERT INTO teklifler (musteri_ad, telefon, eposta, notlar, urun_id, tarih) VALUES (?,?,?,?,?, NOW())");
            $stmt->execute([$ad, $tel, $email, $not, $ilk_urun_id]);
            
            $teklif_id = $pdo->lastInsertId();

            // Detay tablosuna ekleme (Çoklu ürünler için)
            $stmt_detay = $pdo->prepare("INSERT INTO teklif_urunler (teklif_id, urun_id, adet) VALUES (?,?,?)");
            foreach ($_SESSION['sepet'] as $u_id => $adet) {
                $stmt_detay->execute([$teklif_id, $u_id, $adet]);
            }

            // Sepeti Boşalt
            $_SESSION['sepet'] = [];
            $basarili = true;

        } catch (PDOException $e) {
            // Hata durumunda alternatif kayıt (Geriye dönük uyumluluk)
            try {
                $stmt = $pdo->prepare("INSERT INTO teklifler (musteri_ad, telefon, eposta, notlar, tarih) VALUES (?,?,?,?, NOW())");
                $stmt->execute([$ad, $tel, $email, $not]);
                $_SESSION['sepet'] = [];
                $basarili = true;
            } catch(Exception $ex) {
                $hata_mesaji = $ex->getMessage();
            }
        }
    }
}

include 'includes/head.php';
include 'includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="assets/css/sepet.css"> 

<div class="sepet-container">
    <div class="container">
        
        <?php if (isset($basarili)): ?>
            <div class="empty-state-card" style="border-top: 5px solid #28a745;">
                <div class="empty-icon-box" style="background: #d4edda;">
                    <i class="fas fa-check" style="color: #28a745;"></i>
                </div>
                <h2 class="empty-title">Talebiniz Alındı!</h2>
                <p class="empty-desc">
                    Teklif isteğiniz başarıyla satış ekibimize iletilmiştir.<br>
                    En kısa sürede sizinle iletişime geçeceğiz.
                </p>
                <a href="urunler.php" class="btn-empty-cta">
                    Ürünleri İncelemeye Devam Et
                </a>
            </div>

        <?php elseif (empty($sepet_urunler)): ?>
            
            <div class="empty-state-card">
                <div class="empty-icon-box">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2 class="empty-title">Sepetinizde Ürün Yok</h2>
                <p class="empty-desc">
                    Henüz listenize bir ürün eklemediniz.<br>
                    Projeleriniz için en uygun ekipmanları incelemeye hemen başlayın.
                </p>
                <a href="urunler.php" class="btn-empty-cta">
                    <i class="fas fa-tractor"></i> Ürünleri Keşfet
                </a>
            </div>

        <?php else: ?>

            <div class="sepet-grid">
                
                <div class="cart-list-box">
                    <h2 style="margin-bottom: 25px; color: #2b2d42; font-size: 1.5rem; border-bottom: 1px solid #f1f1f1; padding-bottom: 15px;">
                        <i class="fas fa-clipboard-list" style="color: #d90429;"></i> Teklif Listesi 
                        <span style="font-size: 1rem; color: #888; font-weight: 400;">(<?php echo count($sepet_urunler); ?> Ürün)</span>
                    </h2>

                    <?php foreach ($sepet_urunler as $urun): 
                        $adet = $_SESSION['sepet'][$urun['urun_id']];
                        $resim = !empty($urun['resim_url']) ? $urun['resim_url'] : 'assets/img/placeholder.jpg';
                        $birim_fiyat = $urun['fiyat'];
                        $toplam_tutar += ($birim_fiyat * $adet);
                    ?>
                        <div class="cart-item">
                            <img src="<?php echo htmlspecialchars($resim); ?>" alt="Ürün" class="cart-img">
                            
                            <div class="cart-info">
                                <p class="cart-cat"><?php echo htmlspecialchars($urun['kategori_ad'] ?? ''); ?></p>
                                <h3 class="cart-title">
                                    <a href="urun-detay.php?id=<?php echo $urun['urun_id']; ?>" style="text-decoration:none; color:inherit;">
                                        <?php echo htmlspecialchars($urun['ad']); ?>
                                    </a>
                                </h3>
                                <?php if($birim_fiyat > 0): ?>
                                    <div class="cart-price"><?php echo number_format($birim_fiyat, 2, ',', '.'); ?> TL</div>
                                <?php else: ?>
                                    <div class="cart-price" style="color:#888; font-weight:500;">Fiyat Teklifte Verilecek</div>
                                <?php endif; ?>
                            </div>

                            <div class="qty-control">
                                <button type="button" class="qty-btn" onclick="miktarGuncelle(<?php echo $urun['urun_id']; ?>, -1)">-</button>
                                <input type="text" value="<?php echo $adet; ?>" class="qty-input" readonly>
                                <button type="button" class="qty-btn" onclick="miktarGuncelle(<?php echo $urun['urun_id']; ?>, 1)">+</button>
                            </div>

                            <button class="btn-remove" onclick="urunuSil(<?php echo $urun['urun_id']; ?>)" title="Listeden Çıkar">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>

                    <div style="text-align: right;">
                        <button onclick="sepetiBosalt()" class="btn-clear-cart">
                            <i class="fas fa-trash"></i> Listeyi Temizle
                        </button>
                    </div>
                </div>

                <div class="summary-card">
                    <h3 class="summary-title"><i class="fas fa-file-signature"></i> Teklif İste</h3>
                    
                    <?php if($toplam_tutar > 0): ?>
                        <div style="background: #fff0f3; padding: 15px; border-radius: 10px; display:flex; justify-content:space-between; margin-bottom:25px; border: 1px solid #ffccd5;">
                            <span style="font-weight: 600; color: #2b2d42;">Tahmini Tutar:</span>
                            <span style="color:#d90429; font-weight: 800; font-size: 1.1rem;"><?php echo number_format($toplam_tutar, 2, ',', '.'); ?> TL</span>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:0.9rem; color:#495057;">Adınız Soyadınız</label>
                        <input type="text" name="ad" required class="form-input" placeholder="Örn: Ahmet Yılmaz" 
                               value="<?php echo htmlspecialchars($kullanici_bilgi['ad_soyad']); ?>">

                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:0.9rem; color:#495057;">Telefon Numaranız</label>
                        <input type="text" name="tel" required class="form-input" placeholder="05XX XXX XX XX"
                               value="<?php echo htmlspecialchars($kullanici_bilgi['telefon']); ?>">

                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:0.9rem; color:#495057;">E-posta Adresiniz</label>
                        <input type="email" name="email" class="form-input" placeholder="ornek@mail.com"
                               value="<?php echo htmlspecialchars($kullanici_bilgi['eposta']); ?>">

                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:0.9rem; color:#495057;">Notunuz (Opsiyonel)</label>
                        <textarea name="not" rows="3" class="form-input" placeholder="Varsa özel istekleriniz..."></textarea>

                        <button type="submit" name="teklif_gonder" class="btn-submit">
                            TEKLİFİ GÖNDER <i class="fas fa-paper-plane" style="margin-left:5px;"></i>
                        </button>
                        
                        <p style="font-size:0.75rem; color:#adb5bd; text-align:center; margin-top:15px; line-height: 1.4;">
                            <i class="fas fa-lock"></i> Kişisel verileriniz KVKK kapsamında korunmaktadır.
                        </p>
                    </form>
                </div>

            </div>

        <?php endif; ?>
    </div>
</div>

<script src="assets/js/sepet.js"></script>

<?php if(isset($hata_mesaji)): ?>
<script>alert('Hata: <?php echo $hata_mesaji; ?>');</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>