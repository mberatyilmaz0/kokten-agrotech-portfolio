<?php
// =========================================================
// YÖNETİCİ PANELİ - ÜRÜN GÜNCELLEME SAYFASI
// =========================================================
// Bu sayfa, adminlerin mevcut ürün bilgilerini (ad, fiyat, stok vb.) düzenlemesini,
// yeni resimler yüklemesini veya mevcut resimleri silmesini sağlar.

// 1. Güvenlik Kontrolü: Oturum açmamış kullanıcıları engeller.
require_once 'guvenlik.php';
// 2. Veritabanı Bağlantısı: $pdo nesnesini sayfaya dahil eder.
require_once '../includes/db_baglanti.php'; 

// Kullanıcıya gösterilecek bilgilendirme mesajları
$mesaj = "";
$hata = "";

// --- YARDIMCI FONKSİYONLAR ---
/**
 * Veritabanındaki tüm kategorileri çeker.
 * Ürün düzenleme formundaki 'Kategori' seçim kutusunu doldurmak için kullanılır.
 */
function get_kategoriler($pdo) {
    try {
        $stmt = $pdo->query("SELECT kategori_id, ad FROM Kategori ORDER BY ad");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { return []; }
}

// =========================================================
// 1. ADIM: URL PARAMETRESİ (ID) KONTROLÜ
// =========================================================
// Sayfa açıldığında URL'de ?id=... parametresi var mı kontrol edilir.
// Yoksa veya geçersizse kullanıcı ürün listesi sayfasına yönlendirilir.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: urun_yonetimi.php?hata=" . urlencode("Geçersiz ürün kimliği."));
    exit;
}
$urun_id = intval($_GET['id']); // Güvenlik için ID tam sayıya çevrilir.

// =========================================================
// 2. ADIM: GÜNCELLEME İŞLEMİ (FORM GÖNDERİLDİĞİNDE)
// =========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guncelle'])) {
    
    // --- TEMEL BİLGİLERİ AL ---
    $ad = trim($_POST['ad']);
    
    // --- ÖZEL VERİ İŞLEME: 3'LÜ BİLGİ ALANI ---
    // Model, Kapasite ve Garanti bilgileri formdan ayrı ayrı alınır.
    // Ancak veritabanında 'aciklama' sütununda tek bir metin olarak saklanırlar.
    // Bu yüzden bu verileri özel bir formatla (||| ayırıcıları ile) birleştiriyoruz.
    $model = trim($_POST['model']);
    $kapasite = trim($_POST['kapasite']);
    $garanti = trim($_POST['garanti']);
    $ham_aciklama = trim($_POST['aciklama']); // Kullanıcının yazdığı normal açıklama metni

    // Birleştirilmiş format: VERI_START:Model|||Kapasite|||Garanti (Alt Satır) Açıklama
    $aciklama = "VERI_START:" . $model . "|||" . $kapasite . "|||" . $garanti . "\n" . $ham_aciklama;
    // --------------------------------------

    // Diğer form verilerini al ve güvenli hale getir
    $kategori_id = intval($_POST['kategori_id']);
    $fiyat = floatval($_POST['fiyat']);
    $stok = intval($_POST['stok']);
    $teknik_ozellikler = trim($_POST['teknik_ozellikler']); 
    $mevcut_resim_url = $_POST['mevcut_resim_url']; // Eğer yeni resim yüklenmezse eski resim yolu korunur

    $resim_yolu = $mevcut_resim_url;
    $target_dir = "../uploads/urunler/"; // Resimlerin sunucuda saklanacağı klasör

    // --- A) RESİM SİLME İŞLEMİ (EK RESİMLER) ---
    // Kullanıcı arayüzde 'Sil' butonuna bastığında, silinecek resimlerin ID'leri 
    // 'silinecek_resimler' adında bir dizi olarak POST edilir.
    if (isset($_POST['silinecek_resimler']) && is_array($_POST['silinecek_resimler'])) {
        foreach ($_POST['silinecek_resimler'] as $sil_id) {
            $sil_id = intval($sil_id);
            // 1. Önce resmin dosya yolunu veritabanından bul
            $stmt_bul = $pdo->prepare("SELECT resim_url FROM UrunResimler WHERE id = ? AND urun_id = ?");
            $stmt_bul->execute([$sil_id, $urun_id]);
            $silinecek_veri = $stmt_bul->fetch(PDO::FETCH_ASSOC);

            if ($silinecek_veri) {
                // 2. Dosyayı sunucudan fiziksel olarak sil
                $dosya_yolu = "../" . $silinecek_veri['resim_url'];
                if (file_exists($dosya_yolu)) { unlink($dosya_yolu); }
                // 3. Kaydı veritabanından sil
                $pdo->prepare("DELETE FROM UrunResimler WHERE id = ?")->execute([$sil_id]);
            }
        }
    }

    // --- B) ANA RESİM GÜNCELLEME ---
    // Kullanıcı yeni bir ana resim seçtiyse bu blok çalışır.
    if (isset($_FILES['resim']) && $_FILES['resim']['error'] == 0) {
        $file_extension = pathinfo($_FILES["resim"]["name"], PATHINFO_EXTENSION);
        $new_file_name = uniqid('urun_', true) . '.' . $file_extension; // Benzersiz isim oluştur
        $target_file = $target_dir . $new_file_name;
        
        // Klasör yoksa oluştur
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

        // Dosyayı geçici klasörden hedef klasöre taşı
        if (move_uploaded_file($_FILES["resim"]["tmp_name"], $target_file)) {
            $resim_yolu = "uploads/urunler/" . $new_file_name; // DB'ye kaydedilecek göreceli yol
            // Eski ana resmi sunucudan sil (Yer tasarrufu için)
            if (!empty($mevcut_resim_url)) {
                $eski_dosya_yolu = "../" . $mevcut_resim_url;
                if (file_exists($eski_dosya_yolu)) { unlink($eski_dosya_yolu); }
            }
        }
    }

    // --- C) YENİ EK RESİMLERİ YÜKLEME (ÇOKLU) ---
    // Kullanıcı birden fazla ek resim seçtiyse döngü ile hepsi yüklenir.
    if (isset($_FILES['ek_resimler'])) {
        $toplam_dosya = count($_FILES['ek_resimler']['name']);
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        // Hazırlanan sorgu (Performans için döngü dışında prepare edildi)
        $ek_resim_stmt = $pdo->prepare("INSERT INTO UrunResimler (urun_id, resim_url) VALUES (?, ?)");

        for ($i = 0; $i < $toplam_dosya; $i++) {
            if ($_FILES['ek_resimler']['error'][$i] == 0) {
                $ek_uzanti = pathinfo($_FILES['ek_resimler']['name'][$i], PATHINFO_EXTENSION);
                $ek_yeni_ad = uniqid('ek_', true) . '.' . $ek_uzanti;
                $ek_hedef = $target_dir . $ek_yeni_ad;

                if (move_uploaded_file($_FILES['ek_resimler']['tmp_name'][$i], $ek_hedef)) {
                    $db_yol = "uploads/urunler/" . $ek_yeni_ad;
                    $ek_resim_stmt->execute([$urun_id, $db_yol]); // DB'ye yeni kayıt ekle
                }
            }
        }
    }
    
    // --- VERİTABANI GÜNCELLEME SORGUSU ---
    // Zorunlu alanların dolu olup olmadığını kontrol et
    if (empty($ad) || $fiyat < 0 || $stok < 0 || $kategori_id <= 0) {
        $hata = "Lütfen tüm zorunlu alanları doğru doldurun.";
    } else if (empty($hata)) {
        try {
            // SQL Update komutu
            $sql = "UPDATE Urun SET 
                        ad = ?, aciklama = ?, teknik_ozellikler = ?, 
                        fiyat = ?, stok = ?, kategori_id = ?, resim_url = ?
                    WHERE urun_id = ?";
            
            $stmt = $pdo->prepare($sql);
            // Parametreleri sırasıyla eşleştir ve çalıştır
            $stmt->execute([$ad, $aciklama, $teknik_ozellikler, $fiyat, $stok, $kategori_id, $resim_yolu, $urun_id]);
            
            // İşlem logunu kaydet
            logKaydet($pdo, 'Ürün', "Ürün güncellendi: " . $ad . " (ID: " . $urun_id . ")");
            
            // Başarılı olursa sayfayı yeniden yükle ve mesaj göster
            $mesaj = "Ürün başarıyla güncellendi!";
            header("Location: urun_guncelle.php?id=" . $urun_id . "&mesaj=" . urlencode($mesaj));
            exit;

        } catch (PDOException $e) {
            $hata = "Veritabanı hatası: " . $e->getMessage();
        }
    }
}

// =========================================================
// 3. ADIM: MEVCUT VERİLERİ ÇEKME (FORMU DOLDURMAK İÇİN)
// =========================================================
try {
    // Düzenlenecek ürünün verilerini çek
    $stmt = $pdo->prepare("SELECT * FROM Urun WHERE urun_id = ?");
    $stmt->execute([$urun_id]);
    $urun = $stmt->fetch(PDO::FETCH_ASSOC);

    // Eğer ürün bulunamazsa listeye geri at
    if (!$urun) { header("Location: urun_yonetimi.php?hata=" . urlencode("Ürün bulunamadı.")); exit; }

    // --- VERİ PARÇALAMA (Model, Kapasite, Garanti Ayrıştırma) ---
    // Veritabanında birleşik duran 'aciklama' verisini parçalayıp
    // ilgili input alanlarına (Model, Kapasite vb.) dağıtıyoruz.
    $db_aciklama = $urun['aciklama'];
    
    // Varsayılan Değerler
    $val_model = ""; 
    $val_kapasite = ""; 
    $val_garanti = "2 Yıl"; 
    $val_aciklama = $db_aciklama; 

    // Yeni Sistem Kontrolü: Veri 'VERI_START:' ile başlıyorsa parçala
    if (strpos($db_aciklama, 'VERI_START:') === 0) {
        $ilk_satir_sonu = strpos($db_aciklama, "\n");
        if ($ilk_satir_sonu === false) $ilk_satir_sonu = strlen($db_aciklama);
        
        // İlk satırdaki özel verileri al
        $veri_satiri = substr($db_aciklama, 0, $ilk_satir_sonu);
        // Geri kalan kısmı normal açıklama olarak al
        $val_aciklama = trim(substr($db_aciklama, $ilk_satir_sonu)); 
        
        // Etiketi kaldır ve ||| işaretine göre böl
        $veri_satiri = str_replace('VERI_START:', '', $veri_satiri);
        $parcalar = explode('|||', $veri_satiri);
        
        $val_model = $parcalar[0] ?? '';
        $val_kapasite = $parcalar[1] ?? '';
        $val_garanti = $parcalar[2] ?? '';
    } 
    // Eski Sistem Kontrolü: Geriye dönük uyumluluk için
    else if (strpos($db_aciklama, 'Model:') === 0) {
        $ilk_satir_sonu = strpos($db_aciklama, "\n");
        if ($ilk_satir_sonu !== false) {
            $val_aciklama = trim(substr($db_aciklama, $ilk_satir_sonu));
        } else {
            $val_aciklama = "";
        }
    }
    // ---------------------------------------------

    // Ürüne ait ek resimleri (galeri) çek
    $ek_resimler = $pdo->prepare("SELECT * FROM UrunResimler WHERE urun_id = ?");
    $ek_resimler->execute([$urun_id]);
    $ek_resimler = $ek_resimler->fetchAll(PDO::FETCH_ASSOC);
    
    // Kategorileri çek (Dropdown için)
    $kategoriler = get_kategoriler($pdo); 
    
} catch (PDOException $e) { die("Hata: " . $e->getMessage()); }

// URL parametrelerinden mesajları al (Sayfa yenilendiğinde göstermek için)
if (isset($_GET['mesaj'])) $mesaj = htmlspecialchars($_GET['mesaj']);
if (isset($_GET['hata'])) $hata = htmlspecialchars($_GET['hata']);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Düzenle | Admin Paneli</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin_urun_guncelle.css"> 
</head>
<body>

<div class="admin-wrapper">
    <?php require_once '../includes/sidebar.php'; ?><!-- sidebar entegre etme kodu -->

    <div class="main-content">
        <div class="header-section">
            <h1><i class="fas fa-edit"></i> Ürün Düzenle</h1>
            <a href="urun_yonetimi.php" style="color: #6b7280; text-decoration: none;"><i class="fas fa-arrow-left"></i> Listeye Dön</a>
        </div>

        <?php if ($mesaj): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $mesaj; ?></div><?php endif; ?>
        <?php if ($hata): ?><div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $hata; ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Ürün Bilgileri: <?= htmlspecialchars($urun['ad']) ?></h2>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" id="guncellemeFormu">
                    <input type="hidden" name="guncelle" value="1">
                    <input type="hidden" name="mevcut_resim_url" value="<?= htmlspecialchars($urun['resim_url'] ?? '') ?>">
                    
                    <div id="silinecekler-container"></div>

                    <div class="form-group">
                        <label>Ürün Adı <span style="color:red">*</span></label>
                        <input type="text" name="ad" class="form-control" value="<?= htmlspecialchars($urun['ad']) ?>" required>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Model</label>
                            <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($val_model) ?>" placeholder="Örn: 2025" required>
                        </div>
                        <div class="form-group">
                            <label>Kapasite</label>
                            <input type="text" name="kapasite" class="form-control" value="<?= htmlspecialchars($val_kapasite) ?>" placeholder="Örn: 5 Ton" required>
                        </div>
                        <div class="form-group">
                            <label>Garanti</label>
                            <input type="text" name="garanti" class="form-control" value="<?= htmlspecialchars($val_garanti) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Kategori <span style="color:red">*</span></label>
                            <select name="kategori_id" class="form-control" required>
                                <?php foreach ($kategoriler as $k): ?>
                                    <option value="<?= $k['kategori_id'] ?>" <?= ($urun['kategori_id'] == $k['kategori_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['ad']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Fiyat (TL) <span style="color:red">*</span></label>
                            <input type="number" step="0.01" name="fiyat" class="form-control" value="<?= $urun['fiyat'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Stok <span style="color:red">*</span></label>
                            <input type="number" name="stok" class="form-control" value="<?= $urun['stok'] ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Ürün Açıklaması <span style="color:red">*</span></label>
                        <textarea name="aciklama" class="form-control" rows="5" required placeholder="Ürün hakkında detaylı bilgi..."><?= htmlspecialchars($val_aciklama) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Teknik Özellikler</label>
                        <textarea name="teknik_ozellikler" class="form-control" rows="5" placeholder="Her satıra bir özellik yazın..."><?= htmlspecialchars($urun['teknik_ozellikler']) ?></textarea>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Ana Ürün Resmi</label>
                            <div class="file-upload-box">
                                <input type="file" name="resim" id="ana_resim_input" accept="image/*">
                                <span style="color: #6b7280; font-weight:500;"><i class="fas fa-cloud-upload-alt"></i> Değiştirmek için tıkla</span>
                            </div>
                            
                            <div id="ana-resim-container" style="margin-top: 10px;">
                                <?php if (!empty($urun['resim_url'])): ?>
                                    <img src="../<?= htmlspecialchars($urun['resim_url']) ?>" id="mevcut_ana_resim" style="height: 100px; border-radius: 6px; border: 1px solid #ddd; object-fit:cover;">
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Ek Galeri Resimleri</label>
                            <div class="file-upload-box">
                                <input type="file" name="ek_resimler[]" id="ek_resimler_input" accept="image/*" multiple>
                                <span style="color: #6b7280; font-weight:500;"><i class="fas fa-images"></i> Yeni ekle (Çoklu)</span>
                            </div>
                            
                            <div id="yeni-eklenenler-onizleme" class="preview-area-new"></div>

                            <?php if (!empty($ek_resimler)): ?>
                                <h4 style="margin: 15px 0 5px 0; font-size: 0.9rem; color:#666;">Mevcut Galeri:</h4>
                                <div class="ek-resimler-galeri">
                                    <?php foreach ($ek_resimler as $ek): ?>
                                        <div class="ek-resim-item" id="resim-kutu-<?= $ek['id'] ?>">
                                            <img src="../<?= htmlspecialchars($ek['resim_url']) ?>">
                                            <button type="button" class="btn-sil-resim" onclick="resmiListedenKaldir(this, <?= $ek['id'] ?>)" title="Sil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <small style="color: #ef4444; margin-top:5px; display:block; font-size:0.8rem;">* Çöp kutusuna bastıklarınız kaydettikten sonra silinir.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group" style="text-align: right; margin-top: 20px;">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Değişiklikleri Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin_urun_guncelle.js"></script>

</body>
</html>