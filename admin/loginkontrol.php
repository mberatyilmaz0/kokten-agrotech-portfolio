<?php
session_start();

require_once __DIR__ . '/../includes/db_baglanti.php';
require_once __DIR__ . '/log.php';

date_default_timezone_set('Europe/Istanbul');

$email = strtolower(trim($_POST['email'] ?? ''));
$sifre = $_POST['sifre'] ?? '';

// 1️⃣ Boş alan kontrolü
if (empty($email) || empty($sifre)) {
    $_SESSION['login_error'] = "E-posta ve şifre boş olamaz!";
    admin_log("HATALI GİRİŞ | Boş alan");
    header("Location: login.php");
    exit;
}

// 2️⃣ Üyeyi getir
$stmt = $pdo->prepare("SELECT * FROM uye WHERE eposta = ?");
$stmt->execute([$email]);
$uye = $stmt->fetch(PDO::FETCH_ASSOC);

// 3️⃣ Kullanıcı yoksa
if (!$uye) {
    $_SESSION['login_error'] = "E-posta veya şifre hatalı!";
    admin_log("HATALI GİRİŞ | $email (kullanıcı yok)");
    header("Location: login.php");
    exit;
}

// 4️⃣ Hesap kilitli mi?
if (!empty($uye['kilitli_mi']) && strtotime($uye['kilitli_mi']) > time()) {
    $_SESSION['login_error'] = "Hesap geçici olarak kilitli. Lütfen daha sonra tekrar deneyin.";
    admin_log("KİLİTLİ HESAP DENEMESİ | $email");
    header("Location: login.php");
    exit;
}

// 5️⃣ Şifre yanlışsa → sayaç artır
if (!password_verify($sifre, $uye['sifre'])) {

    $yeniSayac = $uye['hatali_giris_sayisi'] + 1;

    // 3 hatada kilitle
    if ($yeniSayac >= 3) {

        $kilitZamani = date("Y-m-d H:i:s", strtotime("+10 minutes"));

        $stmt = $pdo->prepare("
            UPDATE uye 
            SET hatali_giris_sayisi = ?, kilitli_mi = ?
            WHERE uye_id = ?
        ");
        $stmt->execute([$yeniSayac, $kilitZamani, $uye['uye_id']]);

        $_SESSION['login_error'] = "Çok fazla hatalı giriş. Hesap 10 dakika kilitlendi.";
        admin_log("HESAP KİLİTLENDİ | $email");

    } else {

        $stmt = $pdo->prepare("
            UPDATE uye 
            SET hatali_giris_sayisi = ?
            WHERE uye_id = ?
        ");
        $stmt->execute([$yeniSayac, $uye['uye_id']]);

        $_SESSION['login_error'] = "E-posta veya şifre hatalı!";
        admin_log("HATALI GİRİŞ ($yeniSayac) | $email");
    }

    header("Location: login.php");
    exit;
}

// 6️⃣ Yönetici mi?
$stmt = $pdo->prepare("SELECT * FROM yonetici WHERE uye_id = ?");
$stmt->execute([$uye['uye_id']]);
$yonetici = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$yonetici) {
    $_SESSION['login_error'] = "Bu kullanıcı yönetici değil!";
    admin_log("YETKİSİZ DENEME | $email");
    header("Location: login.php");
    exit;
}

// 7️⃣ BAŞARILI GİRİŞ → sayaç sıfırla
$stmt = $pdo->prepare("
    UPDATE uye 
    SET hatali_giris_sayisi = 0, kilitli_mi = NULL
    WHERE uye_id = ?
");
$stmt->execute([$uye['uye_id']]);

// 8️⃣ Oturum aç
$_SESSION['admin_oturum_aktif'] = true;
$_SESSION['admin_uye_id'] = $uye['uye_id'];
$_SESSION['admin_ad_soyad'] = $uye['ad'] . " " . $uye['soyad'];
$_SESSION['admin_rol'] = $yonetici['rol'] ?? 'Yönetici';

admin_log("GİRİŞ BAŞARILI | $email");

// 9️⃣ Dashboard
header("Location: dashboard.php");
exit;
