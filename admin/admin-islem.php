<?php
session_start();
require_once '../includes/db_baglanti.php';

// hata mesajı varsa session’a atar ve belirtilen sayfaya yönlendirir
function yonlendir($hata = null, $hedef = 'login.php') {
    if ($hata) {
        $_SESSION['login_error'] = $hata;
    }
    header("Location: $hedef");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // formdan gelen giriş bilgileri
    $eposta = trim($_POST['email'] ?? '');
    $sifre  = $_POST['sifre'] ?? '';

    // Boş alan kontrolü
    if (empty($eposta) || empty($sifre)) {
        yonlendir("E-posta ve şifre alanları zorunludur.");
    }

    try {
        // üye ve yönetici tablolarını birleştirerek admin bilgilerini çek
        $sql = "SELECT 
                    u.uye_id, 
                    u.ad, 
                    u.soyad, 
                    u.eposta, 
                    u.sifre,   
                    y.rol,
                    y.yonetici_id
                FROM uye u
                INNER JOIN yonetici y ON u.uye_id = y.uye_id
                WHERE u.eposta = ? 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$eposta]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        // şifre hash doğrulaması
        if ($admin && password_verify($sifre, $admin['sifre'])) {

            // güvenlik için şifreyi bellekten temizle
            unset($admin['sifre']);

            // admin oturum bilgilerini tanımla
            $_SESSION['admin_oturum_aktif'] = true;
            $_SESSION['admin_id']          = $admin['yonetici_id'];
            $_SESSION['admin_uye_id']      = $admin['uye_id'];
            $_SESSION['admin_ad_soyad']    = $admin['ad'] . ' ' . $admin['soyad'];
            $_SESSION['admin_eposta']      = $admin['eposta'];
            $_SESSION['admin_rol']         = $admin['rol'];

            // giriş başarılı → panele yönlendir
            yonlendir(null, 'dashboard.php');

        } else {
            // hatalı giriş bilgisi
            yonlendir("E-posta veya şifre hatalı.");
        }

    } catch (PDOException $e) {
        // veritabanı hatasını logla, kullanıcıya genel mesaj göster
        error_log("Admin Girişi DB Hatası: " . $e->getMessage());
        yonlendir("Sistemde bir sorun oluştu. Lütfen yöneticinizle iletişime geçin.");
    }

} else {
    // POST dışı erişimleri engelle post:gönddermek.
    yonlendir();
}
?>
