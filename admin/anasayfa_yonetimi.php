<?php

ini_set('display_errors', 1);//gözükmeyen hataları gösterir.
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'guvenlik.php';//arama kısmından link yazarak girmeyi engeller ve login sayfasına atar
require_once '../includes/db_baglanti.php';

$mesaj = "";
$hata = "";

/* anasayfa sabit ayarlarını getirir */
function get_anasayfa_settings($pdo) {
    try {
        $sql = "SELECT anasayfa_paragraf, yillik_tecrube, yerli_uretim_yuzdesi, ilde_servis_sayisi, hikayemiz_gorsel_url 
                FROM AnasayfaVitrin WHERE vitrin_id = 1";
        $stmt = $pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return false;
    }
}

/* hero alanındaki videoları sıralı şekilde getirir */
function get_hero_videolari($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM AnasayfaVideolari ORDER BY siralama ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/* tüm vitrin bloklarını sıralı şekilde getirir */
function get_vitrin_bloklari($pdo) {
    try {
        $sql = "SELECT vitrin_id, baslik, aciklama, resim_url, etiket, siralama, link 
                FROM AnasayfaVitrin 
                ORDER BY siralama ASC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/* vitrin bloğu silme işlemi */
if (isset($_GET['sil_id'])) {

    $sil_id = intval($_GET['sil_id']);

    if ($sil_id > 1) {
        try {
            $stmt_get = $pdo->prepare("SELECT baslik, resim_url FROM AnasayfaVitrin WHERE vitrin_id = ?");
            $stmt_get->execute([$sil_id]);
            $silinecek_veri = $stmt_get->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("DELETE FROM AnasayfaVitrin WHERE vitrin_id = ?");
            $stmt->execute([$sil_id]);

            if ($stmt->rowCount() > 0) {
                logKaydet($pdo, 'Anasayfa', "Vitrin bloğu silindi: " . ($silinecek_veri['baslik'] ?? "ID: $sil_id"));

                if ($silinecek_veri['resim_url'] && file_exists("../" . $silinecek_veri['resim_url'])) {
                    unlink("../" . $silinecek_veri['resim_url']);
                }

                header("Location: anasayfa_yonetimi.php?durum=silindi");
                exit;
            }
        } catch (PDOException $e) {
            $hata = "Hata: " . $e->getMessage();
        }
    }
}

/* hero videosu silme işlemi */
if (isset($_GET['video_sil_id'])) {

    $video_sil_id = intval($_GET['video_sil_id']);

    try {
        $stmt_get = $pdo->prepare("SELECT video_url FROM AnasayfaVideolari WHERE id = ?");
        $stmt_get->execute([$video_sil_id]);
        $video_veri = $stmt_get->fetch(PDO::FETCH_ASSOC);

        if ($video_veri) {
            $pdo->prepare("DELETE FROM AnasayfaVideolari WHERE id = ?")->execute([$video_sil_id]);

            if (file_exists("../" . $video_veri['video_url'])) {
                unlink("../" . $video_veri['video_url']);
            }

            logKaydet($pdo, 'Anasayfa', "Hero videosu silindi ID: " . $video_sil_id);
            header("Location: anasayfa_yonetimi.php?durum=video_silindi");
            exit;
        }
    } catch (PDOException $e) {
        $hata = "Video silme hatası: " . $e->getMessage();
    }
}

/* vitrin bloğu düzenleme modu */
$duzenle_modu = false;
$duzenlenecek_veri = [];

if (isset($_GET['duzenle_id'])) {
    $duzenle_id = intval($_GET['duzenle_id']);
    $stmt = $pdo->prepare("SELECT * FROM AnasayfaVitrin WHERE vitrin_id = ?");
    $stmt->execute([$duzenle_id]);
    $bulunan_veri = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($bulunan_veri) {
        $duzenle_modu = true;
        $duzenlenecek_veri = $bulunan_veri;
    }
}

/* post ile gelen tüm işlemler */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    /* istatistik ve hikaye alanı güncelleme */
    if (isset($_POST['guncelle_tekil'])) {

        $hakkimizda = trim($_POST['anasayfa_paragraf'] ?? '');
        $tecrube = trim($_POST['yillik_tecrube'] ?? '');
        $uretim = trim($_POST['yerli_uretim_yuzdesi'] ?? '');
        $servis = trim($_POST['ilde_servis_sayisi'] ?? '');

        $ayarlar_post = get_anasayfa_settings($pdo);
        $mevcut_gorsel_url = $ayarlar_post['hikayemiz_gorsel_url'] ?? '';
        $guncel_gorsel_url = $mevcut_gorsel_url;
        //görsel ekleme 
        if (isset($_FILES['hikaye_gorsel']) && $_FILES['hikaye_gorsel']['error'] === UPLOAD_ERR_OK) {
            $hedef_yol = '../uploads/anasayfa/' . time() . "_" . basename($_FILES['hikaye_gorsel']['name']);
            //görselin ekleneceği klasörün yerini gösterir 
            if (!is_dir('../uploads/anasayfa/')) {
                mkdir('../uploads/anasayfa/', 0777, true);
            }

            if (move_uploaded_file($_FILES['hikaye_gorsel']['tmp_name'], $hedef_yol)) {
                if (!empty($mevcut_gorsel_url) && file_exists('../' . $mevcut_gorsel_url)) {
                    @unlink('../' . $mevcut_gorsel_url);
                }
                $guncel_gorsel_url = 'uploads/anasayfa/' . basename($hedef_yol);
            }
        }

       try {
    // güncellenecek veriler için sql sorgusu hazırlanır
    $stmt = $pdo->prepare("UPDATE AnasayfaVitrin 
        SET anasayfa_paragraf=?, yillik_tecrube=?, yerli_uretim_yuzdesi=?, ilde_servis_sayisi=?, hikayemiz_gorsel_url=? 
        WHERE vitrin_id = 1");

    // hazırlanan sorgu, formdan gelen verilerle çalıştırılır
    $stmt->execute([$hakkimizda, $tecrube, $uretim, $servis, $guncel_gorsel_url]);

    // yapılan işlem admin işlem geçmişine kaydedilir
    logKaydet($pdo, 'Anasayfa', "İstatistikler güncellendi.");

    // işlem başarılıysa yönetim sayfasına yönlendirilir
    header("Location: anasayfa_yonetimi.php?durum=guncellendi");
    exit;

} catch (PDOException $e) {
    // veritabanı hatası oluşursa hata mesajı alınır
    $hata = "Hata: " . $e->getMessage();
}

    }

   // yeni video dosyası yüklendiyse ve hata yoksa
if (isset($_FILES['yeni_video']) && $_FILES['yeni_video']['error'] === UPLOAD_ERR_OK) {

    $video_uzanti = strtolower(pathinfo($_FILES['yeni_video']['name'], PATHINFO_EXTENSION));

    // izin verilen video formatları
    $izin_verilenler = ['mp4', 'webm', 'ogg'];

    // video formatı uygunsa devam edilir
    if (in_array($video_uzanti, $izin_verilenler)) {

        // videonun kaydedileceği klasör
        $video_hedef_klasor = '../assets/videos/';

        // klasör yoksa oluşturulur
        if (!is_dir($video_hedef_klasor)) {
            mkdir($video_hedef_klasor, 0777, true);
        }

        // benzersiz video dosya adı oluşturulur
        $yeni_video_adi = 'hero_' . uniqid() . '.' . $video_uzanti;
        $video_hedef_yol = $video_hedef_klasor . $yeni_video_adi;

        // video geçici klasörden hedef klasöre taşınır
        if (move_uploaded_file($_FILES['yeni_video']['tmp_name'], $video_hedef_yol)) {

            // veritabanına kaydedilecek video yolu
            $db_video_yol = 'assets/videos/' . $yeni_video_adi;

            $sira = intval($_POST['video_sira'] ?? 0);

            try {
                $stmt_video = $pdo->prepare("INSERT INTO AnasayfaVideolari (video_url, siralama) VALUES (?, ?)");
                $stmt_video->execute([$db_video_yol, $sira]);

                // işlem loglanır
                logKaydet($pdo, 'Anasayfa', "Yeni video eklendi.");

                // başarılı işlem sonrası yönlendirme yapılır
                header("Location: anasayfa_yonetimi.php?durum=video_eklendi");
                exit;

            } catch (PDOException $e) {
                // veritabanı hatası oluşursa mesaj atanır
                $hata = "Veritabanı Hatası: " . $e->getMessage();
            }
        }
    } else {
        // izin verilmeyen video formatı
        $hata = "Geçersiz video formatı!";
    }
}


    /* vitrin bloğu ekleme ve güncelleme */
    if (isset($_POST['vitrin_islem'])) {

        $id = intval($_POST['vitrin_id_hidden'] ?? 0);
        $baslik = trim($_POST['baslik'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $etiket = trim($_POST['etiket'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $siralama = intval($_POST['siralama'] ?? 0);

        $resim_yolu = ($id > 0) ? $_POST['mevcut_resim'] : NULL;

        if (isset($_FILES['resim']) && $_FILES['resim']['error'] == 0) {

            $hedef_dosya = "../uploads/vitrin/" . uniqid('vitrin_', true) . '.' . pathinfo($_FILES["resim"]["name"], PATHINFO_EXTENSION);

            if (!is_dir("../uploads/vitrin/")) {
                mkdir("../uploads/vitrin/", 0777, true);
            }

            if (move_uploaded_file($_FILES["resim"]["tmp_name"], $hedef_dosya)) {

                if ($id > 0 && !empty($resim_yolu) && file_exists("../" . $resim_yolu)) {
                    @unlink("../" . $resim_yolu);
                }

                $resim_yolu = str_replace("../", "", $hedef_dosya);
            }
        }

                        // yeni kayıt ekleniyorsa ve resim yoksa hata verilir
                if (empty($resim_yolu) && $id == 0) {
                    $hata = "Lütfen yeni blok için bir görsel yükleyin.";
                } else {
                    try {

                        // id varsa mevcut vitrin bloğu güncellenir
                        if ($id > 0) {

                            // vitrin bloğu güncelleme sorgusu
                            $sql = "UPDATE AnasayfaVitrin 
                                    SET baslik=?, aciklama=?, resim_url=?, etiket=?, link=?, siralama=? 
                                    WHERE vitrin_id=?";

                            
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$baslik, $aciklama, $resim_yolu, $etiket, $link, $siralama, $id]);

                            // güncelleme işlemi loglanır
                            logKaydet($pdo, 'Anasayfa', "Vitrin bloğu güncellendi: " . $baslik);
                            $mesaj_kodu = "guncellendi";

                        } else {

                            // yeni vitrin bloğu ekleme sorgusu
                            $sql = "INSERT INTO AnasayfaVitrin 
                                    (baslik, aciklama, resim_url, etiket, link, siralama) 
                                    VALUES (?, ?, ?, ?, ?, ?)";

                            
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$baslik, $aciklama, $resim_yolu, $etiket, $link, $siralama]);

                            // ekleme işlemi loglanır
                            logKaydet($pdo, 'Anasayfa', "Yeni vitrin eklendi: " . $baslik);
                            $mesaj_kodu = "eklendi";
                        }

                        // işlem sonucuna göre yönlendirme yapılır
                        header("Location: anasayfa_yonetimi.php?durum=" . $mesaj_kodu);
                        exit;

                    } catch (PDOException $e) {
                        $hata = "Hata: " . $e->getMessage();
                    }
                }
                    }
                }


// --- VERİ ÇEKME ---
$ayarlar = get_anasayfa_settings($pdo);
$vitrin_bloklari = get_vitrin_bloklari($pdo);
$hero_videolari = get_hero_videolari($pdo);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">

    <title>Anasayfa Yönetimi | Admin</title>

 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

 
    <link rel="stylesheet" href="../assets/css/admin_anasayfa.css"> 
</head>
<body>

<div class="admin-wrapper">

    <!-- sol taraftaki yönetim menüsü -->
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        
        <!-- sayfanın üst başlık alanı -->
        <div class="page-header">
            <div>
                <div class="page-title">Anasayfa Yönetimi</div>
                <div class="page-subtitle">Site içeriğini, istatistikleri ve vitrin bloklarını buradan yönetin.</div>
            </div>
        </div>

        <!-- ===================== ANASAYFA VİDEOLARI KARTI ===================== -->
        <div class="card">

            <!-- kart başlığı -->
            <div class="card-header-title" style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:15px;">
                <i class="fas fa-video" style="color:#ef4444;"></i> Anasayfa Videoları
            </div>
            
            <!-- yeni video yükleme formu -->
            <form method="post" enctype="multipart/form-data" style="background:#f9fafb; padding:20px; border-radius:10px; border:1px dashed #d1d5db; margin-bottom:25px;">
                <div style="display:flex; align-items:center; gap:15px; flex-wrap:wrap;">

                    <!-- video dosyası seçme alanı -->
                    <div style="flex:1;">
                        <label style="font-weight:600; font-size:0.9rem; color:#374151; display:block; margin-bottom:5px;">
                            Yeni Video Ekle (MP4)
                        </label>
                        <input type="file" name="yeni_video" class="form-control" accept="video/mp4" required style="padding:10px; border:1px solid #d1d5db;">
                    </div>

                    <!-- videonun anasayfadaki sırasını belirler -->
                    <div style="width:100px;">
                        <label style="font-weight:600; font-size:0.9rem; color:#374151; display:block; margin-bottom:5px;">
                            Sıra
                        </label>
                        <input type="number" name="video_sira" class="form-control" placeholder="1" value="1" style="padding:10px;">
                    </div>

                    <!-- video yükleme butonu -->
                    <div style="margin-top:23px;">
                        <button type="submit" class="btn-submit" style="width:auto; padding:10px 25px; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-upload"></i> Yükle
                        </button>
                    </div>
                </div>

                <!-- sunucunun izin verdiği maksimum dosya boyutu bilgisi -->
                <div style="margin-top:10px; font-size:0.8rem; color:#6b7280;">
                    <i class="fas fa-info-circle"></i>
                    Maksimum dosya boyutu:
                    <b><?php echo ini_get('upload_max_filesize'); ?></b>.
                    Videolar anasayfada sırayla dönecektir.
                </div>
            </form>

            <!-- daha önce yüklenmiş videolar varsa -->
            <?php if(!empty($hero_videolari)): ?>

                <!-- videoların grid şeklinde listelendiği alan -->
                <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap:20px;">

                    <?php foreach($hero_videolari as $v): ?>

                        <!-- tek bir video kartı -->
                        <div style="position:relative; border:1px solid #e5e7eb; border-radius:10px; overflow:hidden; background:#fff; box-shadow:0 4px 6px rgba(0,0,0,0.05); transition:transform 0.2s;">

                            <!-- video önizleme alanı -->
                            <video src="../<?= htmlspecialchars($v['video_url']) ?>" style="width:100%; height:160px; object-fit:cover;" controls muted></video>

                            <!-- video bilgileri ve silme butonu -->
                            <div style="padding:12px; font-size:0.9rem; display:flex; justify-content:space-between; align-items:center; background:#fff; border-top:1px solid #e5e7eb;">
                                <span style="font-weight:bold; color:#374151;">
                                    <i class="fas fa-sort"></i> Sıra: <?= $v['siralama'] ?>
                                </span>

                                <!-- javascript ile video silme işlemi -->
                                <button onclick="videoSil(<?= $v['id'] ?>)" style="color:#ef4444; background:#fee2e2; padding:6px 12px; border:none; cursor:pointer; border-radius:6px; font-weight:500; transition:0.3s;">
                                    <i class="fas fa-trash"></i> Sil
                                </button>
                            </div>
                        </div>

                    <?php endforeach; ?>
                </div>

            <?php else: ?>

                <!-- hiç video yoksa bilgilendirme mesajı -->
                <div style="text-align:center; padding:40px; border:1px solid #e5e7eb; border-radius:10px; color:#9ca3af; background:#f9fafb;">
                    <i class="fas fa-film fa-3x" style="margin-bottom:15px; opacity:0.5;"></i>
                    <p>Henüz anasayfa için video yüklenmemiş.</p>
                </div>

            <?php endif; ?>
        </div>


      <div class="card">
    <div class="card-header-title"><i class="fas fa-pen-fancy"></i> Hikayemiz & İstatistikler</div>
    
    
    <form method="post" enctype="multipart/form-data">
        
        <input type="hidden" name="guncelle_tekil" value="1">
        
        <!-- İki kolonlu grid yapı -->
        <div class="grid-2">
            <div>
                <div style="margin-bottom: 20px;">
                    
                    <label class="form-label">Hikaye Görseli</label>

                    <!-- Mevcut görsel + yeni görsel yükleme alanı -->
                    <div style="display:flex; gap:15px; align-items:center; background:#f9fafb; padding:15px; border-radius:8px; border:1px solid #eee;">
                        
                        <!-- Daha önce yüklenmiş hikaye görseli varsa göster -->
                        <?php if (!empty($ayarlar['hikayemiz_gorsel_url'])): ?>
                            <img src="../<?= htmlspecialchars($ayarlar['hikayemiz_gorsel_url']) ?>" style="width:80px; height:80px; object-fit:cover; border-radius:8px; border:1px solid #ddd;">
                        <?php else: ?>
                            <!-- Görsel yoksa varsayılan ikon -->
                            <div style="width:80px; height:80px; background:#e5e7eb; border-radius:8px; display:flex; align-items:center; justify-content:center; color:#fff;">
                                <i class="fas fa-image fa-2x"></i>
                            </div>
                        <?php endif; ?>

                        <!-- Yeni hikaye görseli yükleme alanı -->
                        <div style="flex:1;">
                            <input type="file" name="hikaye_gorsel" class="form-control" style="padding:10px;">
                            <!-- Görsel boyut önerisi -->
                            <div style="font-size:0.8rem; color:#888; margin-top:5px;">Önerilen: 600x600 px</div>
                        </div>
                    </div>
                </div>

                <!-- Hakkımızda / hikaye metni alanı -->
                <div class="form-group">
                    <label class="form-label">Hakkımızda Metni</label>
                    <textarea 
                        name="anasayfa_paragraf" 
                        rows="5" 
                        class="form-control" 
                        required 
                        style="resize:vertical;">
                        <?= htmlspecialchars($ayarlar['anasayfa_paragraf'] ?? '') ?>
                    </textarea>
                </div>
            </div>

            <!-- Sağ kolon: sayaç (istatistik) verileri -->
            <div style="background:#f3f4f6; padding:20px; border-radius:10px;">
                <h4 style="margin-top:0; margin-bottom:15px; font-size:1rem; color:#374151;">Sayaç Verileri</h4>

                <!-- Yıllık tecrübe bilgisi -->
                <div class="form-group">
                    <label class="form-label">Yıllık Tecrübe (Örn: 20+)</label>
                    <input type="text" name="yillik_tecrube" class="form-control" value="<?= htmlspecialchars($ayarlar['yillik_tecrube'] ?? '') ?>">
                </div>

                <!-- Yerli üretim yüzdesi -->
                <div class="form-group">
                    <label class="form-label">Yerli Üretim Oranı (Örn: %100)</label>
                    <input type="text" name="yerli_uretim_yuzdesi" class="form-control" value="<?= htmlspecialchars($ayarlar['yerli_uretim_yuzdesi'] ?? '') ?>">
                </div>

                <!-- Servis noktası sayısı -->
                <div class="form-group">
                    <label class="form-label">Servis Noktası Sayısı</label>
                    <input type="number" name="ilde_servis_sayisi" class="form-control" value="<?= htmlspecialchars($ayarlar['ilde_servis_sayisi'] ?? '') ?>">
                </div>

                <!-- Güncelleme butonu -->
                <div style="text-align: right; margin-top:20px;">
                    <button type="submit" class="btn-submit btn-primary" style="width:100%;">
                        <i class="fas fa-check"></i> Bilgileri Güncelle
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>


        <!-- Vitrin formu kartı: ekleme veya düzenleme moduna göre sınıf alır -->
<div class="card <?= $duzenle_modu ? 'edit-mode' : '' ?>" id="vitrinFormAlani">
    
    <!-- Kart başlığı: moduna göre ikon ve başlık değişir -->
    <div class="card-header-title">
        <span>
            <i class="fas <?= $duzenle_modu ? 'fa-edit' : 'fa-plus-square' ?>"></i> 
            <?= $duzenle_modu ? 'Vitrin Bloğunu Düzenle' : 'Yeni Vitrin Bloğu Ekle' ?>
        </span>

        <!-- Düzenleme modunda iptal butonu -->
        <?php if($duzenle_modu): ?>
            <a href="anasayfa_yonetimi.php" class="btn-cancel">
                <i class="fas fa-times"></i> İptal
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Vitrin ekleme / güncelleme formu -->
    <form method="post" enctype="multipart/form-data">

        <!-- Vitrin işlemi yapıldığını belirten gizli alan -->
        <input type="hidden" name="vitrin_islem" value="1">

        <!-- Düzenleme modunda vitrin ID -->
        <input type="hidden" name="vitrin_id_hidden" value="<?= $duzenle_modu ? $duzenlenecek_veri['vitrin_id'] : 0 ?>">

        <!-- Mevcut görsel yolu (düzenleme için) -->
        <input type="hidden" name="mevcut_resim" value="<?= $duzenle_modu ? htmlspecialchars($duzenlenecek_veri['resim_url']) : '' ?>">

        <!-- Başlık + Etiket + Sıralama alanları -->
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Başlık</label>
                <input type="text" name="baslik" class="form-control" required
                       placeholder="Örn: Araç Arkası Römork"
                       value="<?= $duzenle_modu ? htmlspecialchars($duzenlenecek_veri['baslik']) : '' ?>">
            </div>

            <div class="grid-2" style="gap: 15px;">
                <div class="form-group">
                    <label class="form-label">Etiket (Tag)</label>
                    <input type="text" name="etiket" class="form-control" required
                           placeholder="Örn: YENİ"
                           value="<?= $duzenle_modu ? htmlspecialchars($duzenlenecek_veri['etiket']) : '' ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Sıra No</label>
                    <input type="number" name="siralama" class="form-control" required
                           value="<?= $duzenle_modu ? $duzenlenecek_veri['siralama'] : 1 ?>">
                </div>
            </div>
        </div>

        
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Yönlendirilecek Link</label>
                <input type="text" name="link" class="form-control" required
                       placeholder="Örn: urunler.php?kategori=2"
                       value="<?= $duzenle_modu ? htmlspecialchars($duzenlenecek_veri['link']) : '' ?>">
            </div>

            <div class="form-group">
                <label class="form-label">
                    Görsel Seç <?= $duzenle_modu ? '(Boş bırakırsanız eski resim kalır)' : '' ?>
                </label>
                
                <input type="file" name="resim" class="form-control" accept="image/*"
                       style="padding: 13px;" <?= $duzenle_modu ? '' : 'required' ?>>
            </div>
        </div>

        
        <div class="form-group">
            <label class="form-label">Kısa Açıklama</label>
            <textarea name="aciklama" rows="3" class="form-control" required
                      placeholder="Ürün veya hizmet hakkında kısa bilgi..."><?= $duzenle_modu ? htmlspecialchars($duzenlenecek_veri['aciklama']) : '' ?></textarea>
        </div>

        <!-- Form gönderme butonu -->
        <div style="text-align: right;">
            <button type="submit" class="btn-submit <?= $duzenle_modu ? 'btn-update' : '' ?>">
                <i class="fas <?= $duzenle_modu ? 'fa-save' : 'fa-plus' ?>"></i> 
                <?= $duzenle_modu ? 'Değişiklikleri Güncelle' : 'Listeye Ekle' ?>
            </button>
        </div>
    </form>
</div>


<div class="card">
    <div class="card-header-title">
        <i class="fas fa-list"></i> Mevcut Vitrin Blokları
    </div>

    <!-- Hiç vitrin bloğu yoksa -->
    <?php if (empty($vitrin_bloklari)): ?>
        <div style="text-align:center; padding:60px; color:#94a3b8; background:#f9fafb; border-radius:12px; border:2px dashed #e5e7eb;">
            <i class="fas fa-box-open fa-3x" style="margin-bottom:20px; opacity:0.3;"></i>
            <p style="font-size: 1.1rem;">Henüz vitrin bloğu eklenmemiş.</p>
        </div>
    <?php else: ?>

        <!-- Vitrin blokları tablo görünümü -->
        <table class="custom-table">
            <thead>
                <tr>
                    <th width="100">Görsel</th>
                    <th>Başlık & Etiket</th>
                    <th>Açıklama</th>
                    <th>Sıra</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vitrin_bloklari as $blok): ?>
                <tr>
              
                    <td>
                        <div class="thumb-box">
                            <img src="../<?= htmlspecialchars($blok['resim_url']) ?>">
                        </div>
                    </td>

                    <!-- Başlık ve etiket -->
                    <td>
                        <div style="font-weight:700; color:var(--secondary); font-size:1.05rem;">
                            <?= htmlspecialchars($blok['baslik']) ?>
                        </div>
                        <span style="background:#eff6ff; color:#3b82f6; padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; display:inline-block; margin-top:5px;">
                            <?= htmlspecialchars($blok['etiket']) ?>
                        </span>
                    </td>

                    <!-- Kısa açıklama (kırpılmış) -->
                    <td style="color:#64748b; max-width:300px;">
                        <?= htmlspecialchars(substr($blok['aciklama'], 0, 80)) . '...' ?>
                    </td>

                    <!-- Sıralama numarası -->
                    <td>
                        <div style="font-weight:700; color:#94a3b8; font-size:1.2rem;">
                            #<?= $blok['siralama'] ?>
                        </div>
                    </td>

                    <!-- Düzenle / sil işlemleri -->
                    <td>
                        <a href="?duzenle_id=<?= $blok['vitrin_id'] ?>" class="btn-icon btn-edit" title="Düzenle">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button onclick="silmeOnayi(<?= $blok['vitrin_id'] ?>)" class="btn-icon btn-delete" title="Sil">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    window.pageData = {
        status: "<?= isset($_GET['durum']) ? $_GET['durum'] : '' ?>",
        errorMessage: "<?= addslashes($hata) ?>"
    };
</script>

<script src="../assets/js/admin_anasayfa.js"></script>

</body>
</html>