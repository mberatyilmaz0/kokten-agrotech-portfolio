<?php
session_start();
require_once 'includes/db_baglanti.php';

// Güvenli yönlendirme fonksiyonu (hata mesajlarını oturuma kaydeder)
function yonlendir($hatalar) {
    $_SESSION['kayit_hatalari'] = $hatalar;
    $_SESSION['kayit_verileri'] = $_POST; // Girilen verileri formda tutmak için
    header("Location: kayit.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Verileri Güvenli Alma
    $ad_soyad = trim($_POST['adsoyad'] ?? '');
    $eposta = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? ''); 
    $sifre = $_POST['sifre'] ?? ''; // Şifreyi hashlemek için temizlemiyoruz
    
    // Ad ve Soyadı Ayırma (Veritabanı Uyum Kontrolü)
    $isim_parcalari = explode(' ', $ad_soyad);
    $ad = array_shift($isim_parcalari);
    $soyad = implode(' ', $isim_parcalari); // Geriye kalan soyad olur
    
    $hatalar = [];
    
    // --- VALIDASYONLAR ---
    if (!preg_match('/^[a-zA-ZöçşığüÖÇŞİĞÜ ]+$/u', $ad_soyad) || empty($ad_soyad)) {
        $hatalar[] = "Ad Soyad alanına sadece harf ve boşluk girebilirsiniz.";
    }
    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = "Lütfen geçerli bir e-posta adresi girin.";
    }
    // Telefon numarası isteğe bağlıysa ctype_digit kontrolü sadece veri varsa yapılmalı
    if (!empty($telefon) && !ctype_digit($telefon)) {
        $hatalar[] = "Telefon numarası sadece rakamlardan oluşmalıdır.";
    }
    $sifreRegex = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/';
    if (!preg_match($sifreRegex, $sifre)) {
        $hatalar[] = "Şifreniz en az 8 karakter olmalı, bir büyük harf, bir küçük harf ve bir rakam içermelidir.";
    }
    
    if (empty($hatalar)) {
        // E-posta Tekrar Kontrolü
        try {
            $sql = "SELECT uye_id FROM Uye WHERE eposta = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$eposta]);
            if ($stmt->fetchColumn()) {
                $hatalar[] = "Bu e-posta adresi zaten kayıtlı. Lütfen farklı bir e-posta deneyin veya giriş yapın.";
            }
        } catch (PDOException $e) {
            error_log("Kayıt E-posta Kontrol Hatası: " . $e->getMessage());
            $hatalar[] = "Veritabanı sorgu hatası oluştu.";
        }
    }
    
    // Hata Varsa Geri Yönlendir
    if (count($hatalar) > 0) {
        yonlendir($hatalar);
    }
    
    // --- KRİTİK INSERT İŞLEMİ ---
    try {
        // Şifreyi Hashle (Güvenlik)
        $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
        
        // DÜZELTİLDİ: Sütun adları tabloya uygun ('ad', 'soyad', 'sifre')
        $sql_insert = "INSERT INTO Uye (ad, soyad, eposta, telefon, sifre, kayit_tarihi) 
                       VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([$ad, $soyad, $eposta, $telefon, $sifre_hash]);
        
        // Kayıt başarılı, oturum mesajı ve yönlendirme
        $_SESSION['basari_mesaji'] = "Kayıt başarılı! Giriş yapabilirsiniz.";
        header("Location: giris.php");
        exit;
        
    } catch (PDOException $e) {
        error_log("Kayıt INSERT Hatası: " . $e->getMessage());
        $hatalar[] = "Kayıt sırasında beklenmedik bir hata oluştu. Lütfen tekrar deneyin.";
        yonlendir($hatalar);
    }
} else {
    // POST metodu dışında erişim varsa yönlendir
    header("Location: kayit.php");
    exit;
}
?>