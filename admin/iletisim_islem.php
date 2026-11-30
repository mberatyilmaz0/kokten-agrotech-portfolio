<?php

// admin/iletisim_islem.php
session_start();
// db_baglanti.php dosyasının form işlem dosyasında da olması gerekir
require_once '../includes/db_baglanti.php'; 

// Hata mesajı formatını ve yönlendirmeyi basitleştiren fonksiyon
function yonlendir($mesaj, $tip = 'hata') {
    if ($tip == 'hata') {
        $_SESSION['hata_mesaji'] = $mesaj;
    } else {
        $_SESSION['basari_mesaji'] = $mesaj;
    }
    // Formun bulunduğu sayfaya geri yönlendirme
    header("Location: ../iletisim.php"); 
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Güvenli veri çekme ve temizleme
    $ad = trim($_POST['ad'] ?? '');
    $eposta = filter_var(trim($_POST['eposta'] ?? ''), FILTER_SANITIZE_EMAIL);
    $konu = trim($_POST['konu'] ?? '');
    $mesaj_metni = trim($_POST['mesaj'] ?? '');
    $telefon = trim($_POST['telefon'] ?? NULL);
    
    // Diğer gerekli alanları tanımla
    $tarih = date('Y-m-d H:i:s');
    
    // KRİTİK DÜZELTME: Durum değişkenini, Admin panelinin okuduğu string değer ile tanımlıyoruz.
    $durum_degeri = 'Beklemede'; 
    
    // Oturum açıksa, uye_id'yi al, aksi takdirde NULL (misafir)
    $uye_id = $_SESSION['user_id'] ?? NULL; 

    // --- Basit Doğrulama ---
    if (empty($ad) || empty($eposta) || empty($konu) || empty($mesaj_metni)) {
        yonlendir("Lütfen ad, e-posta, konu ve mesaj alanlarını doldurun.");
    }

    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        yonlendir("Geçerli bir e-posta adresi giriniz.");
    }

    try {
        // SQL Sorgusu: Placeholder ve sütun isimleri düzeltildi.
        $sql = "INSERT INTO iletisimtalebi (uye_id, ad, telefon, eposta, konu, mesaj, tarih, durum)
                VALUES (:uye_id, :ad, :telefon, :eposta, :konu, :mesaj, :tarih, :durum)";
        
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([
            ':uye_id' => $uye_id,
            ':ad' => $ad,
            ':telefon' => $telefon, 
            ':eposta' => $eposta,
            ':konu' => $konu,
            ':mesaj' => $mesaj_metni, // DÜZELTME: SQL placeholder'ı :mesaj ile eşleşti.
            ':tarih' => $tarih,
            ':durum' => $durum_degeri // DÜZELTME: 'Beklemede' stringi DB'ye doğru şekilde gönderildi.
        ]);

        if ($stmt->rowCount() > 0) {
            // Başarılı kaydetme
            yonlendir("Mesajınız başarıyla kaydedildi. En kısa sürede size dönüş yapılacaktır.", 'basari');
        } else {
            // Kaydetme başarılı olmadı (ancak hata da fırlatılmadı)
            yonlendir("Mesajınız veritabanına kaydedilirken bir sorun oluştu. Lütfen tekrar deneyin.");
        }

    } catch (PDOException $e) {
        // Detaylı hatayı log dosyasına kaydet
        error_log("İletişim Formu DB Hatası: " . $e->getMessage());
        // Kullanıcıya genel bir hata mesajı göster
        yonlendir("Mesajınızı kaydederken bir sistem hatası oluştu."); 
    }

} else {
    // POST metodu kullanılmadıysa iletişim sayfasına geri gönder
    header("Location: ../iletisim.php"); 
    exit;
}
?>