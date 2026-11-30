<?php
require_once 'guvenlik.php'; // Sayfaya erişim kontrolü
require_once '../includes/db_baglanti.php'; // Veritabanı bağlantısı

$aktif_sayfa = 'islem_gecmisi'; // Aktif sayfa değişkeni
$mesaj = ""; // Başarı mesajı
$hata = "";  // Hata mesajı

// --- LOGLARI TEMİZLEME İŞLEMİ ---
if (isset($_POST['temizle'])) { // Temizle butonuna basıldığında
    try {
        $sql = "DELETE FROM loglar"; // Log tablosundaki tüm verileri sil
        $pdo->exec($sql);
        
        // Eğer logKaydet fonksiyonu varsa, log kaydı oluştur
        if(function_exists('logKaydet')){
             logKaydet($pdo, 'Sistem', "Tüm işlem geçmişi temizlendi.");
        }
        
        $mesaj = "İşlem geçmişi başarıyla temizlendi."; // Başarı mesajı
    } catch (PDOException $e) {
        $hata = "Temizleme hatası: " . $e->getMessage(); // Hata mesajı
    }
}

try {
    // Son 100 log kaydını tarihe göre sırala
    $sorgu = "SELECT * FROM loglar ORDER BY tarih DESC LIMIT 100";
    $stmt = $pdo->query($sorgu);
    $loglar = $stmt->fetchAll(PDO::FETCH_ASSOC); // Verileri dizi olarak al
} catch (PDOException $e) {
    $loglar = [];
    $hata = "Veriler çekilemedi: " . $e->getMessage(); // Hata mesajı
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İşlem Geçmişi | Admin Paneli</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin_islem_gecmisi.css">
</head>
<body>

    <div class="admin-wrapper">
        <?php require_once '../includes/sidebar.php'; ?> <!-- Sidebar dahil et -->

        <div class="main-content">
            <div class="header-box">
                <h1><i class="fas fa-history" style="color: var(--primary-red);"></i> İşlem Geçmişi</h1>
                <!-- Geçmişi temizleme formu -->
                <form method="POST" onsubmit="return confirm('Tüm işlem geçmişi kalıcı olarak silinecektir. Emin misiniz?');">
                    <button type="submit" name="temizle" class="btn-clear">
                        <i class="fas fa-trash-alt"></i> Geçmişi Temizle
                    </button>
                </form>
            </div>

            <!-- Başarı ve hata mesajları -->
            <?php if ($mesaj): ?> 
                <div class="alert alert-success"><?= $mesaj ?></div> 
            <?php endif; ?>
            <?php if ($hata): ?> 
                <div class="alert" style="background:#fee2e2; color:#991b1b;"><?= $hata ?></div> 
            <?php endif; ?>

            <div class="card">
                <?php if (empty($loglar)): ?>
                    <!-- Log yoksa bilgilendirme mesajı -->
                    <p style="text-align: center; color: #718096; padding: 30px;">Henüz kaydedilmiş bir hareket bulunmuyor.</p>
                <?php else: ?>
                    <!-- Log tablosu -->
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th>Tarih & Saat</th>
                                <th>Modül</th>
                                <th>Yapılan İşlem</th>
                                <th>IP Adresi</th>
                            </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($loglar as $log): 
                            // İşlem tipini güvenli şekilde küçük harfe çevir
                            $tip = mb_strtolower($log['islem_tipi'], 'UTF-8');
                            
                            // İşlem tipine göre renk sınıfı belirle
                            if (mb_strpos($tip, 'ürün', 0, 'UTF-8') !== false || mb_strpos($tip, 'urun', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-urun';
                            } elseif (mb_strpos($tip, 'kategori', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-kategori';
                            } elseif (mb_strpos($tip, 'iletisim', 0, 'UTF-8') !== false || mb_strpos($tip, 'iletişim', 0, 'UTF-8') !== false) { 
                                $renk_sinifi = 'bg-iletisim';
                            } elseif (mb_strpos($tip, 'mesaj', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-mesaj';
                            } elseif (mb_strpos($tip, 'hakkımızda', 0, 'UTF-8') !== false || mb_strpos($tip, 'hakkimizda', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-hakkimizda';
                            } elseif (mb_strpos($tip, 'anasayfa', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-anasayfa';
                            } elseif (mb_strpos($tip, 'ayarlar', 0, 'UTF-8') !== false) {
                                $renk_sinifi = 'bg-ayarlar';
                            } elseif (mb_strpos($tip, 'üye', 0, 'UTF-8') !== false || mb_strpos($tip, 'uye', 0, 'UTF-8') !== false) { 
                                $renk_sinifi = 'bg-uye';
                            } else {
                                $renk_sinifi = 'bg-varsayilan'; // Varsayılan renk
                            }
                        ?>

                            <tr>
                                <td style="font-weight: 600; color: var(--dark-blue); width: 180px;">
                                    <!-- Tarih ve saat -->
                                    <i class="far fa-clock"></i> <?= date('d.m.Y H:i', strtotime($log['tarih'])) ?>
                                </td>
                                <td>
                                    <!-- İşlem tipi etiketi -->
                                    <span class="badge <?= $renk_sinifi ?>">
                                        <?= htmlspecialchars($log['islem_tipi']) ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- İşlem detayı -->
                                    <?= htmlspecialchars($log['islem_detay']) ?>
                                </td>
                                <td style="font-family: monospace; color: #a0aec0; font-size: 0.8rem;">
                                    <!-- IP adresi -->
                                    <?= htmlspecialchars($log['ip_adresi']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
