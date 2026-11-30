<?php
// Güvenlik kontrolü (yetkisiz erişimi engeller)
require_once 'guvenlik.php';

// Veritabanı bağlantısı
require_once '../includes/db_baglanti.php'; 

// Kullanıcıya gösterilecek mesaj ve hata değişkenleri
$mesaj = ""; 
$hata = "";

// ==================================================
// SSS (Sıkça Sorulan Sorular) GÜNCELLEME İŞLEMİ
// ==================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sss_kaydet'])) {
    try {
        // SSS sorularını ve cevaplarını güncelleyen SQL sorgusu
        $sql_sss = "UPDATE ayarlar SET 
            sss_soru1=?, sss_cevap1=?, 
            sss_soru2=?, sss_cevap2=?, 
            sss_soru3=?, sss_cevap3=? 
            WHERE id=1";

        // Hazırlanan sorguyu çalıştır
        $pdo->prepare($sql_sss)->execute([
            $_POST['sss_soru1'], $_POST['sss_cevap1'],
            $_POST['sss_soru2'], $_POST['sss_cevap2'],
            $_POST['sss_soru3'], $_POST['sss_cevap3']
        ]);
        
        // --------------------------------------------------
        // LOG KAYDI (İşlem geçmişine ekleme)
        // --------------------------------------------------
        if(function_exists('logKaydet')) {
            // SSS güncelleme işlemi loglanır
            logKaydet($pdo, 'İletişim', "Sıkça Sorulan Sorular (SSS) güncellendi.");
        }
        
        // Başarılı işlem mesajı
        $mesaj = "Sıkça Sorulan Sorular başarıyla güncellendi!";
    } catch (PDOException $e) { 
        // Veritabanı hatası yakalanır
        $hata = "Hata: " . $e->getMessage(); 
    }
}

// ==================================================
// MEVCUT AYARLARI VERİTABANINDAN ÇEK
// ==================================================
$ayar = $pdo->query("SELECT * FROM ayarlar WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>

    <meta charset="UTF-8">


    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <title>SSS Yönetimi | Admin Paneli</title>
    

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">


    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <link rel="stylesheet" href="../assets/css/admin_iletisim_mesajlari.css"> 
</head>

<body>

<div class="admin-wrapper">
    <!-- Sol menü (sidebar) -->
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">

        <!-- Sayfa başlığı alanı -->
        <div class="header-section">
            <h1>
                <i class="fas fa-question-circle" style="color: var(--primary-color);"></i>
                SSS Yönetimi
            </h1>
            <div style="color: #6b7280; font-size: 0.9rem;">
                İletişim sayfasındaki soruları buradan düzenleyebilirsiniz.
            </div>
        </div>

        <!-- Başarılı işlem mesajı -->
        <?php if($mesaj): ?>
            <div class="alert-box alert-success">
                <i class="fas fa-check-circle"></i> <?= $mesaj ?>
            </div>
        <?php endif; ?>
        
        <!-- Hata mesajı -->
        <?php if($hata): ?>
            <div class="alert-box alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?= $hata ?>
            </div>
        <?php endif; ?>

        <!-- SSS düzenleme kartı -->
        <div class="card">
            <h3><i class="fas fa-edit"></i> Soruları Düzenle</h3>
            
            <!-- SSS formu -->
            <form method="post">

                <!-- 3 adet soru-cevap bloğu döngü ile oluşturulur -->
                <?php for($i=1; $i<=3; $i++): ?>
                    <div style="background: #f9fafb; padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #eee;">
                        
                        <!-- Soru bloğu başlığı -->
                        <h4 style="margin-top: 0; color: var(--secondary-color); margin-bottom: 15px;">
                            #<?= $i ?>. Soru Bloğu
                        </h4>
                        
                        <!-- Soru alanı -->
                        <div class="form-group">
                            <label class="form-label">Soru <?= $i ?></label>
                            <input 
                                type="text" 
                                name="sss_soru<?= $i ?>" 
                                value="<?= htmlspecialchars($ayar['sss_soru'.$i] ?? '') ?>" 
                                class="form-control" 
                                placeholder="Örn: Kargo süreci nasıl işliyor?">
                        </div>
                        
                        <!-- Cevap alanı -->
                        <div class="form-group">
                            <label class="form-label">Cevap <?= $i ?></label>
                            <textarea 
                                name="sss_cevap<?= $i ?>" 
                                class="form-control" 
                                placeholder="Cevabı buraya yazın..."><?= htmlspecialchars($ayar['sss_cevap'.$i] ?? '') ?></textarea>
                        </div>
                    </div>
                <?php endfor; ?>

                <!-- Kaydet butonu -->
                <div style="text-align: right;">
                    <button type="submit" name="sss_kaydet" class="btn-save">
                        <i class="fas fa-save"></i> Değişiklikleri Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>
