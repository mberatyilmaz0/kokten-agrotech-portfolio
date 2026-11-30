<?php
// =========================================================
// YÖNETİCİ PANELİ - ÜYE YÖNETİMİ SAYFASI
// =========================================================
// Bu sayfa, yönetici panelindeki üyelerin listelenmesi, aranması
// ve silinmesi işlemlerini yönetir.

// 1. Güvenlik Kontrolü: Oturum açmamış kullanıcıların erişimini engeller.
require_once 'guvenlik.php';
// 2. Veritabanı Bağlantısı: $pdo nesnesini sayfaya dahil eder.
require_once '../includes/db_baglanti.php';

// Sidebar'da aktif menüyü işaretlemek için sayfa değişkeni
$aktif_sayfa = 'uyeler';
// Kullanıcı bildirim mesajları için değişkenler
$mesaj = "";
$hata = "";

// =========================================================
// 1. İŞLEM: ARAMA FİLTRESİ
// =========================================================
// URL'den 'q' parametresi (arama sorgusu) gelmişse al, yoksa boş bırak.
// trim() ile baştaki ve sondaki boşlukları temizle.
$arama_sorgusu = isset($_GET['q']) ? trim($_GET['q']) : "";

// =========================================================
// 2. İŞLEM: ÜYE SİLME (DELETE)
// =========================================================
// URL'den 'sil_id' parametresi gelmişse silme işlemini başlat.
if (isset($_GET['sil_id'])) {
    $sil_id = intval($_GET['sil_id']); // Güvenlik için ID tam sayıya çevrilir.
    try {
        // Silinmeden önce üyenin adını çek (Log kaydı için gerekli)
        $stmt_get = $pdo->prepare("SELECT ad, soyad FROM uye WHERE uye_id = ?");
        $stmt_get->execute([$sil_id]);
        $uye_verisi = $stmt_get->fetch(PDO::FETCH_ASSOC);
        
        // Ad ve Soyadı birleştir
        $tam_ad = $uye_verisi['ad'] . " " . $uye_verisi['soyad'];

        // Üyeyi veritabanından sil
        $sql_sil = "DELETE FROM uye WHERE uye_id = ?";
        $stmt_sil = $pdo->prepare($sql_sil);
        $stmt_sil->execute([$sil_id]);

        // İşlem başarılıysa log kaydı oluştur ve mesaj ver
        if ($stmt_sil->rowCount() > 0) {
            logKaydet($pdo, 'Üye', "Üye silindi: $tam_ad (ID: $sil_id)");
            $mesaj = "Üye başarıyla silindi.";
        }
    } catch (PDOException $e) { 
        $hata = "Silme hatası: " . $e->getMessage(); 
    }
}

// =========================================================
// 3. İŞLEM: ÜYELERİ LİSTELEME (READ)
// =========================================================
try {
    // Eğer bir arama sorgusu varsa filtreli sorgu çalıştır
    if (!empty($arama_sorgusu)) {
        // SQL LIKE operatörü ile ad veya soyadda arama yap
        // % işareti, aranan kelimenin başında veya sonunda herhangi bir karakter olabileceğini belirtir.
        $sql = "SELECT * FROM uye WHERE ad LIKE ? OR soyad LIKE ? ORDER BY kayit_tarihi DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["%$arama_sorgusu%", "%$arama_sorgusu%"]);
        $uyeler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Arama yoksa tüm üyeleri en son kayıt olandan başlayarak listele
        $sorgu = "SELECT * FROM uye ORDER BY kayit_tarihi DESC";
        $uyeler = $pdo->query($sorgu)->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) { 
    $uyeler = []; 
    $hata = "Veritabanı hatası: " . $e->getMessage();
}

// URL üzerinden gelen mesaj varsa al (Sayfa yenilendiğinde göstermek için)
if (isset($_GET['mesaj'])) $mesaj = htmlspecialchars($_GET['mesaj']);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Üye Yönetimi | Kökten Agrotech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin_uyeler.css">
</head>
<body>

<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="header-section" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1><i class="fas fa-users" style="color: var(--primary-red);"></i> Üye Yönetimi</h1>
        <span style="color: #666;">Toplam <?= count($uyeler) ?> Kayıt</span>
    </div>

    <div class="search-box-wrapper">
        <form action="" method="GET" class="search-form">
            <div class="search-input-group">
                <input type="text" name="q" placeholder="Üye adı veya soyadı ile ara..." value="<?= htmlspecialchars($arama_sorgusu) ?>">
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Ara</button>
                
                <?php if(!empty($arama_sorgusu)): ?>
                    <a href="uyeler.php" class="btn-reset-search">Temizle</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if($mesaj) echo "<div style='background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px;'><i class='fas fa-check-circle'></i> $mesaj</div>"; ?>
    <?php if($hata) echo "<div style='background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px;'><i class='fas fa-exclamation-circle'></i> $hata</div>"; ?>

    <div class="card">
        <table class="uye-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Kayıt Tarihi</th>
                    <th style="text-align: center;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($uyeler as $uye): ?>
                <tr>
                    <td style="color: #999;">#<?= $uye['uye_id'] ?></td>
                    <td><strong><?= htmlspecialchars($uye['ad'] . " " . $uye['soyad']) ?></strong></td>
                    <td><?= htmlspecialchars($uye['eposta']) ?></td>
                    <td><?= htmlspecialchars($uye['telefon'] ?? '-') ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($uye['kayit_tarihi'])) ?></td>
                    <td style="text-align: center;">
                        <a href="?sil_id=<?= $uye['uye_id'] ?>" 
                           onclick="return confirm('<?= htmlspecialchars($uye['ad']) ?> isimli üyeyi silmek istediğinize emin misiniz?')" 
                           class="action-btn" title="Üyeyi Sil">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if(empty($uyeler)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 30px; color: #999;">Arama kriterlerine uygun üye bulunamadı.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>