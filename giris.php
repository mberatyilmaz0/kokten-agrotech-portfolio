<?php
    $pageTitle = "Giriş Yap | Kökten AgroTech";
    
    // PHP Oturum Yönetimi ve Mesaj Gösterimi
    session_start(); // Oturumu başlat
    
    // Oturumda kayıtlı hata mesajı varsa al, yoksa boş geç
    $hata_mesaji = $_SESSION['login_hata_mesaji'] ?? '';
    
    // Hata mesajını bir kez gösterdikten sonra temizle (Sayfa yenilenince mesaj gitmesi için)
    unset($_SESSION['login_hata_mesaji']); 

    // URL üzerinden gelen başarı mesajlarını yakala (Örn: Şifre sıfırlama sonrası)
    $onay_mesaji = $_GET['mesaj'] ?? '';

    include 'includes/head.php';
    include 'includes/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="../assets/css/giris.css">

<div class="uyelik-container">
    <form action="giris-islem.php" method="POST" class="uyelik-form">
        
        <?php if (!empty($hata_mesaji)): ?>
            <div class="hata-mesaj" style="background:#f8d7da; color:#721c24; padding:10px; border-radius:5px; margin-bottom:15px;">
                <i class="fas fa-exclamation-triangle"></i> 
                <?php echo htmlspecialchars($hata_mesaji); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($onay_mesaji)): ?>
            <div class="onay-mesaj" style="background:#d4edda; color:#155724; padding:10px; border-radius:5px; margin-bottom:15px;">
                <i class="fas fa-check-circle"></i> 
                <?php echo htmlspecialchars($onay_mesaji); ?>
            </div>
        <?php endif; ?>
        
        <h2>Giriş Yap</h2>
        <p>Hesabınıza erişmek için bilgilerinizi girin.</p>
        
        <div class="form-grup">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" placeholder="E-posta adresiniz" required>
        </div>
        <div class="form-grup">
            <label for="sifre">Şifre</label>
            <input type="password" id="sifre" name="sifre" placeholder="Şifreniz" required>
        </div>
        
        <div class="form-secenekler" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <label><input type="checkbox" name="beni_hatirla"> Beni Hatırla</label>
            <a href="sifremi_unuttum.php" style="color: #d90429; font-weight: 600; text-decoration: none;">Şifremi Unuttum</a>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; background: #d90429; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Giriş Yap <i class="fas fa-sign-in-alt"></i>
        </button>
        
        <div class="form-yonlendirme" style="margin-top: 20px; text-align: center;">
            <p>Hesabınız yok mu? <a href="kayit.php" style="color: #d90429; font-weight: 600;">Hemen Kayıt Olun</a></p>
        </div>
    </form>
</div>
<br>
<?php include 'includes/footer.php'; ?>