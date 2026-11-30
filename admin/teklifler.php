<?php
// =========================================================
// YÖNETİCİ PANELİ - GELEN KUTUSU (TEKLİFLER VE MESAJLAR)
// =========================================================

// Güvenlik kontrolü dosyasını dahil et (Oturum kontrolü vb.)
require_once 'guvenlik.php';
// Veritabanı bağlantı dosyasını dahil et ($pdo nesnesi buradan gelir)
require_once '../includes/db_baglanti.php';

// --- NOT: Sayfa görüntüleme logu buradan kaldırıldı. ---
// Artık sadece kritik işlemler (silme vb.) yapıldığında log tutulacak.

// Kullanıcıya gösterilecek mesaj ve hata değişkenlerini tanımla
$mesaj = "";
$hata = "";

// =========================================================
// 1. BÖLÜM: SİLME İŞLEMİ MANTIĞI
// =========================================================
// URL'den 'sil_id' ve 'kaynak_tur' parametreleri gelmiş mi kontrol et
if (isset($_GET['sil_id']) && isset($_GET['kaynak_tur'])) {
    
    // Güvenlik için ID'yi tam sayıya çevir
    $sil_id = intval($_GET['sil_id']);
    // Kaynak türünü al (teklif mi, iletisim mi?)
    $kaynak_tur = $_GET['kaynak_tur'];
    
    // Gelen türe göre veritabanındaki tablo adını belirle
    // Eğer 'iletisim' ise 'iletisimtalebi', değilse 'teklifler' tablosunu kullan
    $tablo_adi = ($kaynak_tur == 'iletisim') ? 'iletisimtalebi' : 'teklifler';
    
    try {
        // --- LOGLAMA İÇİN ÖN HAZIRLIK ---
        // Silmeden önce, kimin silindiğini loglara yazmak için veriyi çekiyoruz
        $stmt_bilgi = $pdo->prepare("SELECT * FROM $tablo_adi WHERE id = ?");
        $stmt_bilgi->execute([$sil_id]);
        $veri = $stmt_bilgi->fetch(PDO::FETCH_ASSOC);
        
        // İsim verisi tablolarda farklı sütunlarda olabilir (musteri_ad veya ad), uygun olanı al
        $silinen_kisi = $veri['musteri_ad'] ?? $veri['ad'] ?? 'Bilinmiyor';

        // --- İLİŞKİLİ VERİ TEMİZLİĞİ ---
        // Eğer silinen kayıt bir 'teklif' ise, bu teklifin detaylarını (ürünlerini) da silmeliyiz.
        // Aksi takdirde veritabanında yetim (orphaned) veriler kalır.
        if ($kaynak_tur == 'teklif') {
            $pdo->prepare("DELETE FROM teklif_urunler WHERE teklif_id = ?")->execute([$sil_id]);
        }

        // --- ANA KAYDI SİLME ---
        // Belirlenen tablodan ilgili ID'ye sahip satırı sil
        $stmt = $pdo->prepare("DELETE FROM $tablo_adi WHERE id = ?");
        $stmt->execute([$sil_id]);

        // --- İŞLEMİ LOGLA ---
        // Eğer sistemde loglama fonksiyonu varsa kaydet
        if (function_exists('logKaydet')) {
            logKaydet($pdo, 'İletişim', "$silinen_kisi kişisine ait kayıt silindi (ID: $sil_id).");
        }
        
        // İşlem başarılıysa kullanıcıyı temiz URL'ye yönlendir ve mesaj göster
        header("Location: teklifler.php?mesaj=silindi");
        exit; // Kodun devamını çalıştırma
    } catch (PDOException $e) { 
        // Veritabanı hatası oluşursa değişkene ata
        $hata = "Silme Hatası: " . $e->getMessage(); 
    }
}

// =========================================================
// 2. BÖLÜM: LİSTELEME İŞLEMİ (VERİ ÇEKME)
// =========================================================
$tum_mesajlar = [];

try {
    // --- SQL MANTIĞI: UNION ALL KULLANIMI ---
    // 'teklifler' ve 'iletisimtalebi' tabloları farklı yapılardadır.
    // Bunları tek bir listede göstermek için sütun sayılarını ve isimlerini eşitliyoruz.
    // 'UNION ALL' ile iki sorgunun sonucunu alt alta birleştiriyoruz.
    
    $sql = "
    (
        -- 1. Sorgu: Teklifler Tablosu
        SELECT 
            t.id, 
            t.musteri_ad as ad, -- Ortak isim: 'ad'
            t.eposta, 
            t.telefon, 
            t.notlar as mesaj, -- Ortak isim: 'mesaj'
            t.tarih, 
            t.durum, 
            t.urun_id,
            'teklif' as kaynak, -- Hangi tablodan geldiğini ayırt etmek için etiket
            u.ad as ana_urun_adi  -- Eski sistemdeki tekil ürün adı (varsa)
        FROM teklifler t
        LEFT JOIN Urun u ON t.urun_id = u.urun_id -- Ürün ismini almak için JOIN
    )
    UNION ALL
    (
        -- 2. Sorgu: İletişim Talepleri Tablosu
        SELECT 
            i.id, 
            i.ad, 
            i.eposta, 
            i.telefon, 
            i.mesaj, 
            i.tarih, 
            'Beklemede' as durum, -- İletişim tablosunda durum yoksa varsayılan ata
            0 as urun_id,         -- İletişimde ürün olmaz, hata vermesin diye 0 ata
            'iletisim' as kaynak, -- Kaynak etiketi
            i.konu as ana_urun_adi -- Konu başlığını ürün adı yerine kullan
        FROM iletisimtalebi i
    )
    -- Sonuçları tarihe göre yeniden eskiye sırala
    ORDER BY tarih DESC
    ";
    
    // Sorguyu çalıştır ve sonuçları al
    $stmt = $pdo->query($sql);
    $tum_mesajlar = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) { 
    $hata = "Veri okuma hatası: " . $e->getMessage();//hata yakalama
}

// URL'den gelen başarı mesajı kontrolü
if (isset($_GET['mesaj']) && $_GET['mesaj'] == 'silindi') { $mesaj = "Kayıt başarıyla silindi."; }
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gelen Kutusu | Admin Paneli</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="../assets/css/admin_teklifler.css"> 
</head>
<body>

<div class="admin-wrapper">
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-section">
            <h1><i class="fas fa-inbox" style="color: var(--primary-color);"></i> Gelen Kutusu</h1>
            <div class="user-info"><i class="fas fa-user-shield"></i> Yönetici Paneli</div>
        </div>

        <?php if($hata): ?>
            <div style="background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #fecaca;">
                <?= $hata ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Tüm Mesajlar</h2>
                <span class="badge-count"><i class="fas fa-layer-group"></i> <?= count($tum_mesajlar) ?> Kayıt</span>
            </div>
            <div class="card-body">
                <?php if (empty($tum_mesajlar)): ?>
                    <div style="padding: 100px 20px; text-align: center; color: #94a3b8;">
                        <i class="fas fa-inbox" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 15px;"></i>
                        <p style="font-size: 1.2rem; margin:0;">Henüz gelen bir mesaj veya teklif yok.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th style="width: 20%;">Müşteri Bilgileri</th>
                                    <th style="width: 30%;">İlgili Ürünler / Konu</th>
                                    <th style="width: 25%;">Mesaj</th>
                                    <th>Tarih</th>
                                    <th style="text-align: center;">Durum</th>
                                    <th style="text-align: right;">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tum_mesajlar as $t): 
                                    // --- Satır Verilerini Hazırla ---
                                    $durum = $t['durum'] ?: 'Beklemede'; // Durum boşsa varsayılan ata
                                    $isReplied = ($durum == 'Yanıtlandı'); // Yanıtlandı mı kontrolü
                                    $kaynak = $t['kaynak']; // Kaynak (teklif/iletisim)
                                    $isTeklif = ($kaynak == 'teklif'); // Teklif mi kontrolü
                                    
                                    // Görsel sınıfları ve ikonları kaynağa göre belirle
                                    $kaynakClass = $isTeklif ? 'source-teklif' : 'source-iletisim';
                                    $kaynakIcon = $isTeklif ? 'fa-tag' : 'fa-envelope';
                                    $kaynakText = $isTeklif ? 'Teklif' : 'İletişim';
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge-source <?= $kaynakClass ?>">
                                            <i class="fas <?= $kaynakIcon ?>"></i> <?= $kaynakText ?>
                                        </span>
                                        <div class="musteri-box">
                                            <div class="musteri-name"><?= htmlspecialchars($t['ad']) ?></div>
                                            <div class="musteri-contact"><i class="fas fa-envelope"></i> <?= htmlspecialchars($t['eposta']) ?></div>
                                            <div class="musteri-contact"><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($t['telefon'] ?? '-') ?></div>
                                        </div>
                                    </td>

                                    <td>
                                        <?php if($isTeklif): ?>
                                            <div class="multi-product-list">
                                                <?php 
                                                // --- İÇ İŞLEM: Teklife ait ürünleri 'teklif_urunler' tablosundan çek ---
                                                // Bu işlem her satır için ayrı sorgu yapar (performans için gerekirse JOIN ile optimize edilebilir)
                                                $stmt_detay = $pdo->prepare("
                                                    SELECT tu.adet, u.ad, u.resim_url 
                                                    FROM teklif_urunler tu 
                                                    JOIN Urun u ON tu.urun_id = u.urun_id 
                                                    WHERE tu.teklif_id = ?
                                                ");
                                                $stmt_detay->execute([$t['id']]);
                                                $sepet_urunleri = $stmt_detay->fetchAll(PDO::FETCH_ASSOC);

                                                // Eğer sepette ürün varsa listele
                                                if (!empty($sepet_urunleri)):
                                                    foreach($sepet_urunleri as $urun):
                                                ?>
                                                    <div class="product-card">
                                                        <div class="product-icon">
                                                            <?php if(!empty($urun['resim_url'])): ?>
                                                                <img src="../<?= htmlspecialchars($urun['resim_url']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:8px;">
                                                            <?php else: ?>
                                                                <i class="fas fa-shopping-cart"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="product-info" style="flex:1;">
                                                            <span class="product-name"><?= htmlspecialchars($urun['ad']) ?></span>
                                                        </div>
                                                        <div class="qty-badge"><?= $urun['adet'] ?> Adet</div>
                                                    </div>
                                                <?php 
                                                    endforeach;
                                                // Sepet boşsa ama eski sistemden kalan tekil ürün varsa onu göster
                                                elseif (!empty($t['ana_urun_adi'])): 
                                                ?>
                                                    <div class="product-card">
                                                        <div class="product-icon"><i class="fas fa-shopping-cart"></i></div>
                                                        <div class="product-info">
                                                            <span class="product-label">TEK ÜRÜN</span>
                                                            <span class="product-name"><?= htmlspecialchars($t['ana_urun_adi']) ?></span>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="genel-badge">
                                                        <i class="fas fa-info-circle"></i> Genel Teklif / Ürün Belirtilmemiş
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="subject-badge">
                                                Konu: <?= htmlspecialchars($t['ana_urun_adi'] ?? 'Genel') ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="mesaj-preview">
                                            <?= nl2br(htmlspecialchars($t['mesaj'] ?? '')) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="date-box">
                                            <span><?= date("d.m.Y", strtotime($t['tarih'])) ?></span>
                                            <small><?= date("H:i", strtotime($t['tarih'])) ?></small>
                                        </div>
                                    </td>

                                    <td style="text-align: center;">
                                        <?php if($isReplied): ?>
                                            <span class="badge-status status-reply"><i class="fas fa-check-double"></i> Yanıtlandı</span>
                                        <?php else: ?>
                                            <span class="badge-status status-wait"><i class="fas fa-clock"></i> Bekliyor</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="action-group">
                                            <a href="yanitla.php?id=<?= $t['id'] ?>&tur=<?= $kaynak ?>" class="btn-action btn-reply" title="Yanıtla">
                                                <i class="fas fa-reply"></i> <span>Yanıtla</span>
                                            </a>
                                            
                                            <button onclick="silmeOnayi(<?= $t['id'] ?>, '<?= $kaynak ?>')" class="btn-action btn-delete" title="Sil">
                                                <i class="fas fa-trash-alt"></i> <span>Sil</span>
                                            </button>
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="../assets/js/admin_teklifler.js"></script>

</body>
</html>