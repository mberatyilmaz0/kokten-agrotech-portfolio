<?php
// admin/kategoriler.php
require_once 'guvenlik.php'; // Sayfa güvenliği ve yetkilendirme
require_once '../includes/db_baglanti.php'; // Veritabanı bağlantısı

$aktif_sayfa = 'kategoriler'; // Aktif sayfa değişkeni, sidebar için
$mesaj = "";  // Başarı mesajı
$hata = "";   // Hata mesajı

// GET ile gelen mesaj varsa al (ör. silme işleminden sonra yönlendirme)
if (isset($_GET['mesaj'])) {
    $mesaj = htmlspecialchars($_GET['mesaj']);
}

// --- SEO SLUG FONKSİYONU ---
// Türkçe karakterleri İngilizce karşılıklarına çevirir ve URL dostu slug üretir
function seofurl($tr1) {
    $turkce = array("ş", "Ş", "ı", "ü", "Ü", "ö", "Ö", "ç", "Ç", "ğ", "Ğ", "İ", " ");
    $duzgun = array("s", "s", "i", "u", "u", "o", "o", "c", "c", "g", "g", "i", "-");
    $tr1 = str_replace($turkce, $duzgun, $tr1);
    $tr1 = preg_replace("/[^a-zA-Z0-9-]/", "", $tr1); // Geçersiz karakterleri kaldır
    $tr1 = strtolower($tr1); // Küçük harfe çevir
    return $tr1;
}

// --- KATEGORİ EKLEME ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['kategori_ekle'])) {
    $ad = trim($_POST['ad']); // Girilen kategori adı boşluklardan arındırılır
    
    if (!empty($ad)) {
        try {
            // Otomatik sıralama: mevcut max sırayı al ve 1 artır
            $sira_sorgu = $pdo->query("SELECT MAX(siralama) FROM kategori");
            $max_sira = $sira_sorgu->fetchColumn();
            $yeni_sira = $max_sira + 1;

            $slug = seofurl($ad); // SEO uyumlu slug oluştur
            $aciklama = ""; // Kategori açıklaması boş bırakılır

            // Kategori ekleme sorgusu
            $sql = "INSERT INTO kategori (ad, aciklama, siralama, kategori_slug) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$ad, $aciklama, $yeni_sira, $slug]);
            
            logKaydet($pdo, 'Kategori', "Yeni kategori eklendi: " . $ad); // Log kaydı
            
            $mesaj = "Yeni kategori başarıyla oluşturuldu."; // Başarı mesajı
        } catch (PDOException $e) { 
            $hata = "Hata: " . $e->getMessage(); // Hata mesajı
        }
    }
}

// --- KATEGORİ SİLME ---
if (isset($_GET['sil'])) {
    $id = intval($_GET['sil']); // ID güvenli şekilde integer yap
    try {
        // Silinecek kategoriyi al
        $stmt_get = $pdo->prepare("SELECT ad FROM kategori WHERE kategori_id = ?");
        $stmt_get->execute([$id]);
        $kategori_data = $stmt_get->fetch();

        // Kategoriye bağlı ürün var mı kontrol et
        $urun_sayisi = 0;
        $tablo_varmı = $pdo->query("SHOW TABLES LIKE 'urun'")->rowCount(); // Ürün tablosu var mı?
        if ($tablo_varmı > 0) {
            $urun_kontrol = $pdo->prepare("SELECT COUNT(*) FROM urun WHERE kategori_id = ?");
            $urun_kontrol->execute([$id]);
            $urun_sayisi = $urun_kontrol->fetchColumn();
        }

        if ($urun_sayisi > 0) {
            $hata = "Silinemez! Bu kategoride $urun_sayisi adet ürün var."; // Silinemez uyarısı
        } else {
            if ($kategori_data) {
                $pdo->prepare("DELETE FROM kategori WHERE kategori_id = ?")->execute([$id]); // Kategoriyi sil
                logKaydet($pdo, 'Kategori', "Silindi: " . $kategori_data['ad']); // Log kaydı
                header("Location: kategoriler.php?mesaj=Kategori silindi"); // Yönlendirme
                exit;
            }
        }
    } catch (PDOException $e) { 
        $hata = "Veritabanı hatası: " . $e->getMessage(); // Hata mesajı
    }
}

// --- LİSTELEME ---
$kategoriler = $pdo->query("SELECT * FROM kategori ORDER BY siralama ASC")->fetchAll(PDO::FETCH_ASSOC); // Tüm kategorileri sırayla al
$toplam_kategori = count($kategoriler); // Toplam kategori sayısı
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kategori Yönetimi | Kökten Agrotech</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin_kategoriler.css"> 
</head>
<body>

<div class="admin-wrapper">
    <?php require_once '../includes/sidebar.php'; ?> <!-- Sidebar -->

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <i class="fas fa-layer-group" style="color: var(--primary);"></i>
                Kategoriler
                <span class="count-badge"><?= $toplam_kategori ?> Adet</span> <!-- Kategori sayısı -->
            </div>
        </div>

        <!-- Hızlı ekleme kartı -->
        <div class="card">
            <h3 style="margin-top:0; margin-bottom: 20px; font-size: 1rem; color:#888; text-transform:uppercase; letter-spacing:1px;">Hızlı Ekle</h3>
            <form method="post">
                <div class="add-category-wrapper">
                    <div class="input-group">
                        <i class="fas fa-tag input-icon"></i>
                        <input type="text" name="ad" class="modern-input" required placeholder="Yeni kategori adını buraya yazın..." autocomplete="off">
                    </div>
                    <button type="submit" name="kategori_ekle" class="btn-add">
                        <i class="fas fa-plus-circle"></i> Ekle
                    </button>
                </div>
            </form>
        </div>

        <!-- Kategori listesi kartı -->
        <div class="card" style="padding: 0; overflow: hidden;">
            <?php if(empty($kategoriler)): ?>
                <!-- Kategori yoksa bilgi mesajı -->
                <div style="padding: 40px; text-align: center; color: #a0aec0;">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; display: block;"></i>
                    Henüz hiç kategori eklenmemiş.
                </div>
            <?php else: ?>
                <div class="category-list">
                    <?php foreach($kategoriler as $k): ?>
                    <div class="category-item">
                        <div class="cat-name">
                            <?= htmlspecialchars($k['ad']) ?> <!-- Kategori adı -->
                        </div>
                        <div class="actions">
                            <!-- Silme butonu -->
                            <button type="button" onclick="silmeOnayi(<?= $k['kategori_id'] ?>)" class="btn-delete" title="Sil">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- SweetAlert2 kütüphanesi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- PHP mesajlarını JS değişkenine aktar -->
<script>
    window.pageData = {
        mesaj: "<?= $mesaj ? addslashes($mesaj) : '' ?>",
        hata: "<?= $hata ? addslashes($hata) : '' ?>"
    };
</script>

<!-- Sayfa JS -->
<script src="../assets/js/admin_kategoriler.js"></script>

</body>
</html>
