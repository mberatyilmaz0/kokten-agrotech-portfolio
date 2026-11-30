<?php
$pageTitle = "Hesap Bilgilerim";
require_once 'includes/db_baglanti.php';

// --- 1. OTURUM GÜVENLİK KONTROLÜ ---
// Oturum başlatılmamışsa başlat, kullanıcı giriş yapmamışsa giriş sayfasına yönlendir.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['uye_id'])) { header("Location: giris.php"); exit; }

$uye_id = $_SESSION['uye_id'];
$swal = null; // SweetAlert bildirimlerini tutacak değişken

// --- 2. GÜNCELLEME İŞLEMİ (FORM POST EDİLDİĞİNDE) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Formdan gelen verileri temizleyerek al
    $ad = trim($_POST['ad']);
    $soyad = trim($_POST['soyad']);
    $eposta = trim($_POST['eposta']);
    $telefon = trim($_POST['telefon']);
    $mevcut_sifre = $_POST['mevcut_sifre'];
    $yeni_sifre = $_POST['yeni_sifre'];

    // Güvenlik Adımı: İşlemi yapanın gerçek kullanıcı olduğunu doğrulamak için mevcut şifreyi kontrol et
    $kontrol = $pdo->prepare("SELECT sifre FROM uye WHERE uye_id = ?");
    $kontrol->execute([$uye_id]);
    $kullanici = $kontrol->fetch(PDO::FETCH_ASSOC);

    // Mevcut şifre doğruysa güncelleme işlemine başla
    if ($kullanici && password_verify($mevcut_sifre, $kullanici['sifre'])) {
        try {
            // Durum A: Yeni şifre girilmişse, şifreyi de güncelle (Hashleyerek)
            if (!empty($yeni_sifre)) {
                $yeni_sifre_hash = password_hash($yeni_sifre, PASSWORD_DEFAULT);
                $sql = "UPDATE uye SET ad=?, soyad=?, eposta=?, telefon=?, sifre=? WHERE uye_id=?";
                $params = [$ad, $soyad, $eposta, $telefon, $yeni_sifre_hash, $uye_id];
                $msg = "Bilgileriniz ve şifreniz başarıyla güncellendi.";
            } 
            // Durum B: Yeni şifre boşsa, sadece profil bilgilerini güncelle
            else {
                $sql = "UPDATE uye SET ad=?, soyad=?, eposta=?, telefon=? WHERE uye_id=?";
                $params = [$ad, $soyad, $eposta, $telefon, $uye_id];
                $msg = "Bilgileriniz başarıyla güncellendi.";
            }

            // Sorguyu çalıştır
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Header'daki ismin anlık değişmesi için oturum verisini güncelle
            $_SESSION['uye_ad'] = $ad . ' ' . $soyad;
            
            // Başarılı işlem bildirimi ayarla
            $swal = [
                'icon' => 'success',
                'title' => 'Harika!',
                'text' => $msg
            ];

        } catch (PDOException $e) {
            // Veritabanı hatası oluşursa
            $swal = ['icon' => 'error', 'title' => 'Hata', 'text' => "Veritabanı hatası: " . $e->getMessage()];
        }
    } else {
        // Mevcut şifre yanlış girildiyse
        $swal = ['icon' => 'error', 'title' => 'Yetkisiz İşlem', 'text' => "Mevcut şifrenizi yanlış girdiniz."];
    }
}

// --- 3. MEVCUT BİLGİLERİ ÇEKME ---
// Form inputlarını doldurmak için güncel kullanıcı verilerini çek
$sorgu = $pdo->prepare("SELECT * FROM uye WHERE uye_id = ?");
$sorgu->execute([$uye_id]);
$uye = $sorgu->fetch(PDO::FETCH_ASSOC);

// --- HATA DÜZELTME KISMI ---
// Eğer üye veritabanında bulunamazsa (örn: silinmişse), oturumu kapat ve girişe at.
if (!$uye) {
    session_destroy();
    header("Location: giris.php");
    exit;
}

// Avatar için ad ve soyadın baş harflerini al (Örn: Ahmet Yılmaz -> AY)
$ilkHarf = mb_substr($uye['ad'], 0, 1, 'UTF-8');
$ikinciHarf = mb_substr($uye['soyad'], 0, 1, 'UTF-8');

include 'includes/head.php';
include 'includes/header.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="../assets/css/giris.css">
<link rel="stylesheet" href="assets/css/hesabim.css">

<div class="account-wrapper">
    <div class="container">
        <div class="account-grid">
            
            <aside class="account-sidebar">
                <div class="user-profile-header">
                    <div class="user-avatar"><?= $ilkHarf . $ikinciHarf ?></div>
                    <div class="user-name"><?= htmlspecialchars($uye['ad'] . ' ' . $uye['soyad']) ?></div>
                    <div class="user-email"><?= htmlspecialchars($uye['eposta']) ?></div>
                </div>
                <ul class="sidebar-menu">
                    <li><a href="hesabim.php" class="active"><i class="fas fa-user-circle"></i> Profil Bilgilerim</a></li>
                    <li><a href="sepet.php"><i class="fas fa-shopping-cart"></i> Sepetim</a></li>
                    <li><a href="cikis.php" style="color: #e03131;"><i class="fas fa-sign-out-alt"></i> Güvenli Çıkış</a></li>
                </ul>
            </aside>

            <main class="profile-card">
                <h1 class="section-title"><i class="fas fa-user-edit" style="color:#d90429;"></i> Bilgilerimi Güncelle</h1>
                
                <form method="POST" autocomplete="off">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Adınız</label>
                            <input type="text" name="ad" class="form-control" value="<?= htmlspecialchars($uye['ad']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Soyadınız</label>
                            <input type="text" name="soyad" class="form-control" value="<?= htmlspecialchars($uye['soyad']) ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>E-posta Adresi</label>
                            <input type="email" name="eposta" class="form-control" value="<?= htmlspecialchars($uye['eposta']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Telefon Numarası</label>
                            <input type="text" name="telefon" class="form-control" value="<?= htmlspecialchars($uye['telefon'] ?? '') ?>" placeholder="05XX XXX XX XX">
                        </div>
                    </div>

                    <div class="password-section">
                        <h4 style="margin: 0 0 15px 0; color: #495057; font-size: 1rem;"><i class="fas fa-key"></i> Şifre Değiştir (Opsiyonel)</h4>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Yeni Şifre</label>
                            <input type="password" name="yeni_sifre" class="form-control" placeholder="Değiştirmek istemiyorsanız boş bırakın">
                            <small style="color: #888; font-size: 0.8rem; margin-top: 5px; display: block;">En az 6 karakter olması önerilir.</small>
                        </div>
                    </div>

                    <div class="save-section">
                        <div class="form-group">
                            <label style="color: #d90429;">Mevcut Şifreniz (Güvenlik İçin Gerekli) <span style="color:red">*</span></label>
                            <input type="password" name="mevcut_sifre" class="form-control confirm-password-input" required placeholder="İşlemi onaylamak için şu anki şifrenizi girin">
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Değişiklikleri Kaydet
                        </button>
                    </div>
                </form>
            </main>

        </div>
    </div>
</div>

<?php if ($swal): ?>
<script>
    // PHP'den gelen mesajı kullanıcıya göster
    Swal.fire({
        icon: '<?= $swal['icon'] ?>',
        title: '<?= $swal['title'] ?>',
        text: '<?= $swal['text'] ?>',
        confirmButtonColor: '#d90429',
        confirmButtonText: 'Tamam'
    });
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>