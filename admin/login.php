<?php
session_start(); // Oturumu başlat

$pageTitle = "Yönetim Paneli Girişi"; // Sayfa başlığı

// Eğer admin zaten giriş yaptıysa dashboard sayfasına yönlendir
if (!empty($_SESSION['admin_oturum_aktif']) && $_SESSION['admin_oturum_aktif'] === true) {
    header("Location: dashboard.php"); // Dashboard sayfasına yönlendir
    exit; // Yönlendirmeden sonra scriptin devam etmesini önle
}

// Oturumdan hata mesajını al
$error_message = '';
if (!empty($_SESSION['login_error'])) {
    $error_message = $_SESSION['login_error']; // Hata mesajını al
    unset($_SESSION['login_error']); // Mesajı bir kez gösterdikten sonra sil
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title> <!-- Dinamik başlık -->


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <link rel="stylesheet" href="../assets/css/admin_login.css">
</head>
<body>

    <!-- Logo alanı -->
    <div class="logo">
        <img src="../assets/img/logo.png" alt="Logo" class="login-logo">
    </div>

    <!-- Giriş formu konteyneri -->
    <div class="login-container">

        <!-- Giriş formu -->
        <form action="loginkontrol.php" method="POST" class="login-form">
            <h2>Yönetim Paneli</h2>
            <p>Devam etmek için lütfen giriş yapın.</p>

            <!-- Hata mesajı gösterimi -->
            <?php if ($error_message): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <!-- E-posta alanı -->
            <div class="input-group">
                <i class="fas fa-user"></i> <!-- Kullanıcı ikonu -->
                <input type="email" name="email" placeholder="E-posta Adresiniz" required>
            </div>

            <!-- Şifre alanı -->
            <div class="input-group">
                <i class="fas fa-lock"></i> <!-- Kilit ikonu -->
                <input type="password" name="sifre" placeholder="Şifreniz" required>
            </div>

            <!-- Giriş butonu -->
            <button type="submit" class="btn-login">Giriş Yap</button>

            <!-- Siteye geri dön linki -->
            <div class="back-to-site">
                <a href="../anasayfa.php">Siteye Geri Dön</a>
            </div>
        </form>

    </div>

</body>
</html>
