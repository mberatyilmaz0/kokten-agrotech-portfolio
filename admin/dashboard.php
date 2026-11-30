<?php
require_once 'guvenlik.php';                // Admin yetki ve oturum kontrolü
require_once '../includes/db_baglanti.php'; // PDO veritabanı bağlantısı

$aktif_sayfa = 'dashboard';                 // Sidebar aktif sayfa
$admin_ad_soyad = $_SESSION['admin_ad_soyad'] ?? "Yönetici";

/* ================== VERİ ÇEKME FONKSİYONLARI ================== */

// Veritabanının toplam boyutunu (MB) hesaplar
function get_db_size($pdo) {
    try {
        $sql = "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()";
        return $pdo->query($sql)->fetchColumn() ?: 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Günlük / aylık / yıllık ziyaret sayılarını döndürür
function get_ziyaret_istatistikleri($pdo) {
    $istatistik = [];
    $istatistik['gunluk'] = $pdo->query(
        "SELECT SUM(tiklama_sayisi) FROM ziyaret_loglari WHERE ziyaret_tarihi = CURDATE()"
    )->fetchColumn() ?: 0;

    $istatistik['aylik'] = $pdo->query(
        "SELECT SUM(tiklama_sayisi) FROM ziyaret_loglari WHERE ziyaret_tarihi >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
    )->fetchColumn() ?: 0;

    $istatistik['yillik'] = $pdo->query(
        "SELECT SUM(tiklama_sayisi) FROM ziyaret_loglari WHERE ziyaret_tarihi >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)"
    )->fetchColumn() ?: 0;

    return $istatistik;
}

// Ziyaret grafiği için tarih + tıklama verisi üretir
function get_ziyaret_rapor_verisi($pdo, $gun_sayisi = 7) {
    $sql = "SELECT ziyaret_tarihi, tiklama_sayisi 
            FROM ziyaret_loglari 
            WHERE ziyaret_tarihi >= DATE_SUB(CURDATE(), INTERVAL ? DAY) 
            ORDER BY ziyaret_tarihi ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$gun_sayisi]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Toplam gelen teklif sayısı
function get_toplam_teklif_sayisi($pdo) {
    try {
        return $pdo->query("SELECT COUNT(*) FROM teklifler")->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

// Sistemde kayıtlı ürün sayısı
function get_toplam_urun_sayisi($pdo) {
    return $pdo->query("SELECT COUNT(urun_id) FROM urun")->fetchColumn();
}

// Kategori bazlı ürün dağılımı (grafik için)
function get_kategori_grafik_verisi($pdo) {
    $sql = "SELECT k.ad, COUNT(u.urun_id) AS adet 
            FROM kategori k 
            LEFT JOIN urun u ON k.kategori_id = u.kategori_id 
            GROUP BY k.kategori_id";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Son 7 günün mesaj yoğunluğu
function get_haftalik_mesaj_verisi($pdo) {
    $sql = "SELECT DATE(tarih) AS gun, COUNT(id) AS adet 
            FROM iletisimtalebi 
            WHERE tarih >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
            GROUP BY DATE(tarih) 
            ORDER BY gun ASC";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Dashboard’da gösterilecek son 5 talep
function get_son_talepler($pdo) {
    $sql = "SELECT id, ad, konu, tarih, durum 
            FROM iletisimtalebi 
            ORDER BY tarih DESC 
            LIMIT 5";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/* ================== VERİLER ================== */

$db_boyutu               = get_db_size($pdo);                  // Veritabanı boyutu
$ziyaret_verileri        = get_ziyaret_istatistikleri($pdo);   // KPI ziyaret verileri
$ziyaret_grafik_verisi   = get_ziyaret_rapor_verisi($pdo, 30); // 30 günlük grafik
$toplam_teklif_sayisi    = get_toplam_teklif_sayisi($pdo);     // Teklif sayısı
$toplam_urun_sayisi      = get_toplam_urun_sayisi($pdo);       // Ürün sayısı
$kategori_verileri       = get_kategori_grafik_verisi($pdo);   // Kategori grafiği
$mesaj_verileri          = get_haftalik_mesaj_verisi($pdo);    // Mesaj grafiği
$son_talepler            = get_son_talepler($pdo);             // Son talepler
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Dashboard | Kökten AgroTech</title>

<!-- Font Awesome ikonlar -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

<!-- Grafik kütüphanesi -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Dashboard özel CSS -->
<link rel="stylesheet" href="../assets/css/admin_dashboard.css">
</head>

<body>

<!-- Sol menü -->
<?php require_once '../includes/sidebar.php'; ?>

<div class="main-content">

    <!-- Ziyaret KPI kartları -->
    <div class="kpi-grid" style="margin-bottom: 20px;">
        <div class="kpi-card" style="border-left-color:#3182ce;">
            <h3><?= number_format($ziyaret_verileri['gunluk']) ?></h3>
            <p>Bugünkü Ziyaret</p>
        </div>

        <div class="kpi-card" style="border-left-color:#38a169;">
            <h3><?= number_format($ziyaret_verileri['aylik']) ?></h3>
            <p>Son 30 Günlük Ziyaret</p>
        </div>

        <div class="kpi-card" style="border-left-color:#ecc94b;">
            <h3><?= number_format($ziyaret_verileri['yillik']) ?></h3>
            <p>Yıllık Toplam Ziyaret</p>
        </div>
    </div>

    <!-- Teklif / ürün / veritabanı kartları -->
    <div class="kpi-grid">
        <div class="kpi-card" style="border-left-color: #d90429;">
            <h3><?= $toplam_teklif_sayisi ?></h3>
            <p>Gelen Teklifler</p>
            <a href="teklifler.php">Tekliflere Git →</a>
        </div>

        <div class="kpi-card" style="border-left-color:#007bff;">
            <h3><?= $toplam_urun_sayisi ?></h3>
            <p>Toplam Ürün</p>
            <a href="urun_yonetimi.php">Ürünleri Gör →</a>
        </div>

        <div class="kpi-card" style="border-left-color:#6f42c1;">
            <h3><?= $db_boyutu ?> MB</h3>
            <p>Veritabanı Boyutu</p>
            <div style="font-size: 0.8rem; color: #888;">Canlı Veri</div>
        </div>
    </div>

    <!-- Ziyaretçi analiz grafiği -->
    <div class="activity-card" style="margin-top: 20px;">
        <h2><i class="fas fa-chart-line"></i> Ziyaretçi Analizi</h2>
        <div style="height: 350px;">
            <canvas id="visitorAnalysisChart"></canvas>
        </div>
    </div>

    <!-- Grafik alanları -->
    <div class="charts-grid">
        <div class="chart-container">
            <h2>Ürün Dağılımı</h2>
            <canvas id="categoryChart"></canvas>
        </div>

        <div class="chart-container">
            <h2>Haftalık Mesaj Trafiği</h2>
            <canvas id="messageChart"></canvas>
        </div>
    </div>

    <!-- Son talepler tablosu -->
    <div class="activity-card">
        <h2><i class="fas fa-history"></i> Son Talepler</h2>
        <table class="activity-table">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>Konu</th>
                    <th>Tarih</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($son_talepler as $talep):
                $bekliyor = empty($talep['durum']) || strtolower($talep['durum']) === 'beklemede';
            ?>
                <tr>
                    <td><?= htmlspecialchars($talep['ad']) ?></td>
                    <td><?= htmlspecialchars($talep['konu']) ?></td>
                    <td><?= date('d.m.Y', strtotime($talep['tarih'])) ?></td>
                    <td>
                        <span class="badge <?= $bekliyor ? 'badge-warn' : 'badge-success' ?>">
                            <?= $bekliyor ? 'Beklemede' : 'Yanıtlandı' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- PHP’den gelen verileri JS tarafına aktarır -->
<script>
window.dashboardData = {
    visitor: {
        labels: <?= json_encode(array_map(fn($v) => date('d M', strtotime($v['ziyaret_tarihi'])), $ziyaret_grafik_verisi)) ?>,
        data: <?= json_encode(array_column($ziyaret_grafik_verisi, 'tiklama_sayisi')) ?>
    },
    category: {
        labels: <?= json_encode(array_column($kategori_verileri, 'ad')) ?>,
        data: <?= json_encode(array_column($kategori_verileri, 'adet')) ?>
    },
    message: {
        labels: <?= json_encode(array_map(fn($v) => date('d M', strtotime($v['gun'])), $mesaj_verileri)) ?>,
        data: <?= json_encode(array_column($mesaj_verileri, 'adet')) ?>
    }
};
</script>

<!-- Grafiklerin çizildiği JS dosyası -->
<script src="../assets/js/admin_dashboard.js"></script>

</body>
</html>
