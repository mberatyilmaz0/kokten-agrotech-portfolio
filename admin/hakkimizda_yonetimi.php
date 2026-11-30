<?php
// admin/hakkimizda_yonetimi.php
// Bu dosya, admin panelinden "Hakkımızda" sayfası içeriklerinin yönetimini sağlar

require_once 'guvenlik.php'; 
// Kullanıcının yetkili (admin) olup olmadığını kontrol eder

require_once '../includes/db_baglanti.php';
// Veritabanı bağlantısını sağlar

// Sidebar'da aktif menüyü belirler
$aktif_sayfa = 'hakkimizda'; 

// Kullanıcıya gösterilecek mesaj ve hata değişkenleri
$mesaj = "";
$hata = "";

/* =====================================================
   YARDIMCI FONKSİYON
   Hakkımızda, Misyon ve Vizyon metinlerini veritabanından çeker
   ===================================================== */
function get_hakkimizda_metinleri($pdo) {
    try {
        // Tek kayıtlı hakkımızda verisini alır
        $sql = "SELECT hakkimizda_paragraf, misyon, vizyon FROM hakkimizda WHERE id = 1"; 
        $stmt = $pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { 
        // Hata oluşursa log dosyasına yazılır
        error_log("Hakkımızda Metin Çekme Hatası: " . $e->getMessage());
        return false; 
    } 
}

/* =====================================================
   FORM GÖNDERİLDİĞİNDE ÇALIŞAN GÜNCELLEME İŞLEMİ
   ===================================================== */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['hakkimizda_kaydet'])) {
    
    // Formdan gelen metinler alınır
    $hakkimizda_paragraf = $_POST['hakkimizda_paragraf'] ?? '';
    $misyon_metni = $_POST['misyon_metni'] ?? ''; 
    $vizyon_metni = $_POST['vizyon_metni'] ?? ''; 
    
    // Boş alan kontrolü
    if (empty($hakkimizda_paragraf) || empty($misyon_metni) || empty($vizyon_metni)) {
         $hata = "Lütfen tüm metin alanlarını doldurun.";
    }

    // Hata yoksa güncelleme işlemine geçilir
    if (empty($hata)) {
        try {
            // Hakkımızda tablosundaki verileri günceller
            $sql_hakkimizda = "UPDATE hakkimizda SET 
                                hakkimizda_paragraf = ?, 
                                misyon = ?, 
                                vizyon = ?
                            WHERE id = 1";
            
            $stmt_hakkimizda = $pdo->prepare($sql_hakkimizda);
            $stmt_hakkimizda->execute([
                $hakkimizda_paragraf,
                $misyon_metni,
                $vizyon_metni
            ]);
            
            // Yapılan işlem log tablosuna kaydedilir
            logKaydet(
                $pdo,
                'Hakkımızda',
                "Kurumsal bilgiler (Hakkımızda, Misyon, Vizyon) güncellendi."
            );
            
            // Başarılı mesajı
            $mesaj = "Hakkımızda sayfası metinleri başarıyla güncellendi!";
            
        } catch (PDOException $e) {
            // Veritabanı hatası loglanır
            error_log("Hakkımızda Ayar DB Hatası: " . $e->getMessage());
            $hata = "Veritabanı güncelleme hatası oluştu.";
        }
    }

    // Sayfa yenilenir ve mesajlar GET ile taşınır
    header(
        "Location: hakkimizda_yonetimi.php?mesaj=" .
        urlencode($mesaj) .
        "&hata=" .
        urlencode($hata)
    );
    exit;
}

/* =====================================================
   SAYFA YÜKLENİRKEN MEVCUT VERİLERİ ÇEK
   ===================================================== */
$ayarlar = get_hakkimizda_metinleri($pdo);

// GET ile gelen mesajlar güvenli şekilde alınır
if (isset($_GET['mesaj'])) $mesaj = htmlspecialchars($_GET['mesaj']);
if (isset($_GET['hata'])) $hata = htmlspecialchars($_GET['hata']);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Hakkımızda Yönetimi | Admin</title>

    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">

    
    <link rel="stylesheet" href="../assets/css/admin_hakkimizda_yonetimi.css">
</head>
<body>

<div class="admin-wrapper">
    
    <!-- Sol menü (Sidebar) -->
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1><i class="fas fa-info-circle"></i> Hakkımızda Sayfası Yönetimi</h1>

        <!-- Başarılı işlem mesajı -->
        <?php if (!empty($mesaj)) echo '<div class="mesaj"><i class="fas fa-check-circle"></i> '.$mesaj.'</div>'; ?>

        <!-- Hata mesajı -->
        <?php if (!empty($hata)) echo '<div class="hata"><i class="fas fa-exclamation-circle"></i> HATA: '.$hata.'</div>'; ?>

        <!-- Hakkımızda formu -->
        <form action="hakkimizda_yonetimi.php" method="post">
            <input type="hidden" name="hakkimizda_kaydet" value="1">

            <!-- Hakkımızda metni -->
            <div class="card">
                <h2><i class="fas fa-book"></i> Hakkımızda Giriş Metni</h2>
                <div class="form-group">
                    <label for="hakkimizda_paragraf">Ana Tanıtım Metni:</label>
                    <textarea
                        id="hakkimizda_paragraf"
                        name="hakkimizda_paragraf"
                        required
                    ><?php echo htmlspecialchars($ayarlar['hakkimizda_paragraf'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Misyon & Vizyon -->
            <div class="card">
                <h2><i class="fas fa-bullseye"></i> Kurumsal Değerler</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="misyon_metni">Misyonumuz:</label>
                        <textarea id="misyon_metni" name="misyon_metni"><?php echo htmlspecialchars($ayarlar['misyon'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="vizyon_metni">Vizyonumuz:</label>
                        <textarea id="vizyon_metni" name="vizyon_metni"><?php echo htmlspecialchars($ayarlar['vizyon'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Kaydet butonu -->
            <div style="text-align: right; padding-bottom: 50px;">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Değişiklikleri Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
