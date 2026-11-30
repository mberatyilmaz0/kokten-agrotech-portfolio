<?php
    session_start();
    $pageTitle = "Kayıt Ol | Kökten AgroTech";
    
    // İşlem dosyasından gelen hataları ve eski verileri al
    $hatalar = $_SESSION['kayit_hatalari'] ?? [];
    $eski_veriler = $_SESSION['kayit_verileri'] ?? [];

    // Verileri kullandıktan sonra oturumdan temizle
    unset($_SESSION['kayit_hatalari'], $_SESSION['kayit_verileri']);

    include 'includes/head.php';
    include 'includes/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="../assets/css/kayit.css">

<div class="uyelik-container">
    <form action="kayit-islem.php" method="POST" class="uyelik-form">
        
        <?php if (!empty($hatalar)): ?>
            <div class="hata-listesi">
                <i class="fas fa-exclamation-triangle"></i> Kayıt sırasında aşağıdaki hatalar oluştu:
                <ul>
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?php echo htmlspecialchars($hata); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <h2>Kayıt Ol</h2>
        <p>Hemen bir hesap oluşturarak ürünlerimizi incelemeye başlayın.</p>
        
        <div class="form-grup">
            <label for="adsoyad">Adınız Soyadınız</label>
            <input type="text" id="adsoyad" name="adsoyad" 
                   value="<?php echo htmlspecialchars($eski_veriler['adsoyad'] ?? ''); ?>" required>
        </div>
        
        <div class="form-grup">
            <label for="email">E-posta Adresi</label>
            <input type="email" id="email" name="email" 
                   value="<?php echo htmlspecialchars($eski_veriler['email'] ?? ''); ?>" required>
        </div>
        
        <div class="form-grup">
            <label for="telefon">Telefon Numarası</label>
            <input type="text" id="telefon" name="telefon" 
                   value="<?php echo htmlspecialchars($eski_veriler['telefon'] ?? ''); ?>" required>
        </div>
        
        <div class="form-grup">
            <label for="sifre">Şifre</label>
            <input type="password" id="sifre" name="sifre" placeholder="Şifreniz" required>
        </div>
        
        <button type="submit" class="btn btn-primary">
            Kayıt Ol <i class="fas fa-user-plus"></i>
        </button>
        
        <div class="form-yonlendirme">
            <p>Zaten hesabınız var mı? <a href="giris.php">Giriş Yapın</a></p>
        </div>
    </form>
</div>
<br>
<?php include 'includes/footer.php'; ?>