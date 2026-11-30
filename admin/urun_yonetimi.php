<?php
// =========================================================
// YÖNETİCİ PANELİ - ÜRÜN YÖNETİMİ SAYFASI
// =========================================================
// Bu sayfa, yönetici panelindeki ürünlerin listelenmesi, yeni ürün eklenmesi 
// ve mevcut ürünlerin silinmesi işlemlerini yönetir.

// 1. Güvenlik Kontrolü: Oturum açmamış kullanıcıların erişimini engeller.
require_once 'guvenlik.php';
// 2. Veritabanı Bağlantısı: $pdo nesnesini sayfaya dahil eder.
require_once '../includes/db_baglanti.php'; 

// Sayfa durumunu belirleyen değişkenler
$aktif_sayfa = 'urunler'; // Sidebar'da aktif menüyü işaretlemek için
$mesaj = ""; // Başarı mesajları için
$hata = "";  // Hata mesajları için

// --- YARDIMCI FONKSİYONLAR ---

/**
 * Veritabanındaki tüm kategorileri çeker.
 * Ürün ekleme formundaki 'Kategori' seçim kutusunu doldurmak için kullanılır.
 */
function get_kategoriler($pdo) {
    try {
        $stmt = $pdo->query("SELECT kategori_id, ad FROM Kategori ORDER BY ad");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return []; }
}

/**
 * Veritabanındaki tüm ürünleri, kategori isimleriyle birlikte çeker.
 * Ürün listesi tablosunu doldurmak için kullanılır.
 */
function get_urunler($pdo) {
    try {
        // Ürün tablosunu (Urun) Kategori tablosuyla birleştirerek (INNER JOIN)
        // her ürünün kategori ismini de alıyoruz.
        $sql = "SELECT 
                    u.urun_id, 
                    u.ad, 
                    u.aciklama, 
                    u.fiyat, 
                    u.stok, 
                    u.resim_url, 
                    k.ad AS kategori_ad 
                FROM Urun u
                INNER JOIN Kategori k ON u.kategori_id = k.kategori_id
                ORDER BY u.urun_id DESC"; // En son eklenen ürün en üstte görünsün
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return []; }
}

// =========================================================
// 1. İŞLEM: YENİ ÜRÜN EKLEME (CREATE)
// =========================================================
// Formdan 'ekle' isimli bir POST isteği gelirse çalışır.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ekle'])) {
    
    // --- Form Verilerini Al ve Temizle ---
    $ad = trim($_POST['ad']);
    
    // --- ÖZEL VERİ İŞLEME: 3'LÜ BİLGİ ALANI ---
    // Model, Kapasite ve Garanti bilgileri formdan ayrı ayrı alınır.
    // Ancak veritabanında 'aciklama' sütununda tek bir metin olarak saklanırlar.
    // Bu yüzden bu verileri özel bir formatla birleştiriyoruz.
    $model = trim($_POST['model']);
    $kapasite = trim($_POST['kapasite']);
    $garanti = trim($_POST['garanti']);
    $ham_aciklama = trim($_POST['aciklama']); // Kullanıcının girdiği detaylı açıklama

    // Birleştirilmiş format: VERI_START:Model|||Kapasite|||Garanti (Yeni satır) Açıklama
    $aciklama = "VERI_START:" . $model . "|||" . $kapasite . "|||" . $garanti . "\n" . $ham_aciklama;

    // Diğer verileri al
    $teknik_ozellikler = trim($_POST['teknik_ozellikler']);
    $fiyat = floatval($_POST['fiyat']);
    $stok = intval($_POST['stok']);
    $kategori_id = intval($_POST['kategori_id']);
    
    // --- ANA RESİM YÜKLEME ---
    $resim_yolu = NULL;
    $target_dir = "../uploads/urunler/"; // Resimlerin yükleneceği klasör
    
    // Klasör yoksa oluştur
    if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

    // Eğer bir resim seçildiyse yükleme işlemini yap
    if (isset($_FILES['resim']) && $_FILES['resim']['error'] == 0) {
        $file_extension = pathinfo($_FILES["resim"]["name"], PATHINFO_EXTENSION);
        $new_file_name = uniqid('urun_', true) . '.' . $file_extension; // Benzersiz isim oluştur
        $target_file = $target_dir . $new_file_name;
        
        if (move_uploaded_file($_FILES["resim"]["tmp_name"], $target_file)) {
            $resim_yolu = "uploads/urunler/" . $new_file_name; // DB'ye kaydedilecek yol
        } else {
            $hata = "Ana resim yüklenirken hata oluştu.";
        }
    }
    
    // --- DOĞRULAMA VE KAYIT ---
    // Zorunlu alanların dolu olup olmadığını kontrol et
    if (empty($ad) || $fiyat <= 0 || $stok < 0 || $kategori_id <= 0) {
        $hata = "Lütfen tüm zorunlu alanları doğru doldurun.";
    } else if (empty($hata)) {
        try {
            // 1. Ürünü Veritabanına Ekle
            $sql = "INSERT INTO Urun (kategori_id, ad, aciklama, teknik_ozellikler, fiyat, stok, resim_url, eklenme_tarihi) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$kategori_id, $ad, $aciklama, $teknik_ozellikler, $fiyat, $stok, $resim_yolu]);
            
            // Eklenen ürünün ID'sini al (Ek resimler için gerekli)
            $yeni_urun_id = $pdo->lastInsertId();

            // --- 2. EK RESİMLERİ YÜKLEME (GALERİ) ---
            // Eğer çoklu resim seçildiyse döngü ile yükle ve veritabanına kaydet
            if (isset($_FILES['ek_resimler'])) {
                $toplam_dosya = count($_FILES['ek_resimler']['name']);
                $ek_resim_sql = "INSERT INTO UrunResimler (urun_id, resim_url) VALUES (?, ?)";
                $ek_resim_stmt = $pdo->prepare($ek_resim_sql);

                for ($i = 0; $i < $toplam_dosya; $i++) {
                    if ($_FILES['ek_resimler']['error'][$i] == 0) {
                        $ek_uzanti = pathinfo($_FILES['ek_resimler']['name'][$i], PATHINFO_EXTENSION);
                        $ek_yeni_ad = uniqid('ek_', true) . '.' . $ek_uzanti;
                        $ek_hedef = $target_dir . $ek_yeni_ad;

                        if (move_uploaded_file($_FILES['ek_resimler']['tmp_name'][$i], $ek_hedef)) {
                            $db_yol = "uploads/urunler/" . $ek_yeni_ad;
                            $ek_resim_stmt->execute([$yeni_urun_id, $db_yol]); // UrunResimler tablosuna kaydet
                        }
                    }
                }
            }
            
            // İşlem kaydını logla
            logKaydet($pdo, 'Ürün', "Yeni ürün eklendi: " . $ad);
            $mesaj = "Ürün başarıyla eklendi!";
        } catch (PDOException $e) {
            $hata = "Veritabanı hatası: " . $e->getMessage();
            // Hata durumunda yüklenen ana resmi temizle (Yetim dosya kalmaması için)
            if ($resim_yolu && file_exists($target_dir . basename($resim_yolu))) { 
                unlink($target_dir . basename($resim_yolu)); 
            } 
        }
    }
    // İşlem sonrası sayfayı yenile (GET parametreleri ile durum bildir)
    header("Location: urun_yonetimi.php?mesaj=" . urlencode($mesaj) . "&hata=" . urlencode($hata));
    exit;
}

// =========================================================
// 2. İŞLEM: ÜRÜN SİLME (DELETE)
// =========================================================
// URL'den 'sil_id' parametresi gelirse çalışır.
if (isset($_GET['sil_id'])) {
    $sil_id = intval($_GET['sil_id']);
    $mesaj_url = ""; $hata_url = "";

    if ($sil_id > 0) {
        try {
            // Silinecek ürünün adını ve resim yolunu çek (Log ve dosya silme için)
            $stmt_get = $pdo->prepare("SELECT ad, resim_url FROM Urun WHERE urun_id = ?");
            $stmt_get->execute([$sil_id]);
            $urun_data = $stmt_get->fetch();

            if ($urun_data) {
                // 1. Ürüne ait ek resimleri sunucudan sil
                $ek_resimler = $pdo->query("SELECT resim_url FROM UrunResimler WHERE urun_id = $sil_id")->fetchAll(PDO::FETCH_COLUMN);
                foreach($ek_resimler as $ek_resim) {
                    $dosya_yolu = "../" . $ek_resim;
                    if(file_exists($dosya_yolu)) { unlink($dosya_yolu); }
                }
                
                // 2. Veritabanından ürünü sil (CASCADE ayarlıysa ek resim kayıtları da silinir)
                $sql = "DELETE FROM Urun WHERE urun_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$sil_id]);

                if ($stmt->rowCount() > 0) {
                    // Log kaydı oluştur
                    logKaydet($pdo, 'Ürün', "Ürün silindi: " . $urun_data['ad'] . " (ID: $sil_id)");
                    
                    // 3. Ana resmi sunucudan sil
                    if ($urun_data['resim_url']) {
                        $sunucu_path = "../" . $urun_data['resim_url']; 
                        if (file_exists($sunucu_path)) { unlink($sunucu_path); }
                    }
                    $mesaj_url = "Ürün başarıyla silindi!";
                } else { $hata_url = "Silinecek ürün bulunamadı."; }
            }
        } catch (PDOException $e) { $hata_url = "Hata: " . $e->getMessage(); }
        // İşlem sonrası sayfayı yenile
        header("Location: urun_yonetimi.php?mesaj=" . urlencode($mesaj_url) . "&hata=" . urlencode($hata_url));
        exit;
    }
}

// --- SAYFA YÜKLENDİĞİNDE VERİLERİ ÇEK ---
$kategoriler = get_kategoriler($pdo); // Kategori listesi (Dropdown için)
$urunler = get_urunler($pdo);         // Ürün listesi (Tablo için)

// URL'den gelen mesajları al (Sayfa yenilendiğinde göstermek için)
if (isset($_GET['mesaj'])) $mesaj = htmlspecialchars($_GET['mesaj']);
if (isset($_GET['hata'])) $hata = htmlspecialchars($_GET['hata']);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kökten Agrotech | Admin Paneli</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin_urun_yonetimi.css"> 
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div class="admin-wrapper">
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-section">
            <h1>Ürün Yönetimi</h1>
            <div class="user-info">
                <i class="fas fa-user-circle"></i> Yönetici Paneli
            </div>
        </div>

        <?php if (!empty($mesaj)): ?><div class="alert alert-success"> <i class="fas fa-check-circle"></i> <?php echo $mesaj; ?></div><?php endif; ?>
        <?php if (!empty($hata)): ?><div class="alert alert-error"> <i class="fas fa-exclamation-triangle"></i> HATA: <?php echo $hata; ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-plus-circle"></i> Yeni Ürün Ekle</h2>
            </div>
            <div class="card-body">
                <form action="urun_yonetimi.php" method="post" enctype="multipart/form-data" id="urunEkleForm">
                    <input type="hidden" name="ekle" value="1">
                    
                    <div class="form-group">
                        <label for="ad">Ürün Adı <span style="color:red">*</span></label>
                        <input type="text" id="ad" name="ad" class="form-control" placeholder="Örn: Çift Dingilli Römork" required>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Model</label>
                            <input type="text" name="model" class="form-control" placeholder="Örn: 2025 Standart" required>
                        </div>
                        <div class="form-group">
                            <label>Kapasite</label>
                            <input type="text" name="kapasite" class="form-control" placeholder="Örn: 5 Ton" required>
                        </div>
                        <div class="form-group">
                            <label>Garanti</label>
                            <input type="text" name="garanti" class="form-control" value="2 Yıl" required>
                        </div>
                    </div>

                    <div class="form-grid">
                         <div class="form-group">
                            <label for="kategori_id">Kategori <span style="color:red">*</span></label>
                            <select id="kategori_id" name="kategori_id" class="form-control" required>
                                <option value="">Seçiniz...</option>
                                <?php foreach ($kategoriler as $k): ?>
                                    <option value="<?php echo htmlspecialchars($k['kategori_id']); ?>"><?php echo htmlspecialchars($k['ad']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="fiyat">Fiyat (TL) <span style="color:red">*</span></label>
                            <input type="number" step="0.01" id="fiyat" name="fiyat" class="form-control" placeholder="0.00" required min="0.01">
                        </div>
                        <div class="form-group">
                            <label for="stok">Stok Adedi <span style="color:red">*</span></label>
                            <input type="number" id="stok" name="stok" class="form-control" placeholder="0" required min="0">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Ana Ürün Resmi</label>
                            <div class="file-upload-box">
                                <input type="file" id="resim" name="resim" accept="image/*">
                                <div class="file-upload-label"><i class="fas fa-cloud-upload-alt"></i> Dosya Seç veya Sürükle</div>
                            </div>
                            <div id="main-preview-area" class="preview-single"></div>
                        </div>
                        <div class="form-group">
                            <label>Ek Galeri Resimleri (Çoklu)</label>
                            <div class="file-upload-box" style="border-color: #d1d5db; background: #fff;">
                                <input type="file" id="ek_resimler" name="ek_resimler[]" accept="image/*" multiple>
                                <div class="file-upload-label" style="color: #4b5563;"><i class="fas fa-images"></i> Çoklu Seçim Yapabilirsiniz</div>
                            </div>
                            <small style="color: #9ca3af; display: block; margin-top: 5px; font-size: 0.8rem;">(CTRL tuşuna basılı tutarak birden fazla seçin)</small>
                            <div id="gallery-preview-area" class="preview-grid"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="aciklama">Ürün Açıklaması</label>
                        <textarea id="aciklama" name="aciklama" class="form-control" rows="4" placeholder="Ürün hakkında detaylı bilgi..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="teknik_ozellikler">Teknik Özellikler</label>
                        <textarea id="teknik_ozellikler" name="teknik_ozellikler" class="form-control" rows="4" placeholder="Her satıra bir özellik yazın..."></textarea>
                    </div>
                  
                    <div class="form-group" style="text-align: right; margin-bottom: 0;">
                        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Ürünü Kaydet</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-list"></i> Mevcut Ürün Listesi</h2>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($urunler)): ?>
                    <div style="padding: 40px; text-align: center; color: #9ca3af;">
                        <i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>Henüz eklenmiş bir ürün bulunmuyor.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="urun-tablo">
                            <thead>
                                <tr>
                                    <th>Görsel</th><th>ID</th><th>Ürün Adı</th><th>Kategori</th><th>Fiyat</th><th>Stok</th><th style="text-align: right;">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($urunler as $urun): ?>
                                <tr>
                                    <td>
                                        <?php if ($urun['resim_url']): ?>
                                            <img src="<?php echo htmlspecialchars("../" . $urun['resim_url']); ?>" alt="Ürün" class="urun-resim-thumb">
                                        <?php else: ?>
                                            <div style="width:50px; height:50px; background:#eee; border-radius:8px; display:flex; align-items:center; justify-content:center; color:#ccc;"><i class="fas fa-image"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>#<?php echo htmlspecialchars($urun['urun_id']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($urun['ad']); ?></strong></td>
                                    <td><span style="background:#e5e7eb; padding:3px 8px; border-radius:4px; font-size:0.8rem;"><?php echo htmlspecialchars($urun['kategori_ad']); ?></span></td>
                                    <td style="color: var(--primary-color); font-weight: 600;"><?php echo number_format($urun['fiyat'], 2, ',', '.'); ?> TL</td>
                                    <td><?php echo htmlspecialchars($urun['stok']); ?> Adet</td>
                                    <td>
                                        <div class="action-btns" style="justify-content: flex-end;">
                                            <a href="urun_guncelle.php?id=<?php echo htmlspecialchars($urun['urun_id']); ?>" class="btn-action btn-edit"><i class="fas fa-edit"></i> Düzenle</a>
                                            <a href="javascript:void(0);" 
                                               onclick="silmeOnayi(<?php echo htmlspecialchars($urun['urun_id']); ?>)" 
                                               class="btn-action btn-delete">
                                                <i class="fas fa-trash-alt"></i> Sil
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin_urun_yonetimi.js"></script>

</body>
</html>