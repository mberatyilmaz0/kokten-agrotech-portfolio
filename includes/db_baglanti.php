<?php
// --- VERİTABANI BAĞLANTI AYARLARI ---
require_once __DIR__ . '/config.php';

$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;

// Veritabanı bağlantı dizesi (DSN) tanımlanıyor
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

// PDO Yapılandırma Seçenekleri
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Hataları istisna (exception) olarak fırlat
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Verileri varsayılan olarak ilişkisel dizi şeklinde çek
    PDO::ATTR_EMULATE_PREPARES   => false,                 // SQL enjeksiyonuna karşı gerçek prepared statement kullan
];

try {
    // Veritabanı bağlantısını başlat
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Bağlantı hatası olursa hatayı log dosyasına kaydet
    error_log("Veritabanı bağlantı hatası: " . $e->getMessage());
    // Kullanıcıya teknik detay yerine genel bir hata mesajı göster ve işlemi durdur
    die("Sistemde bir hata oluştu. Lütfen daha sonra tekrar deneyin.");
}

/**
 * Admin Panel Loglama Fonksiyonu
 * Ürünler, Kategoriler ve Mesajlar için yapılan işlemleri kaydeder.
 */
function logKaydet($pdo, $islem_tipi, $islem_detay) {
    // Eğer oturum başlatılmadıysa başlat (Admin ID'sini alabilmek için)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Giriş yapan admin bilgisini al (Giriş yapılmadıysa 0 olarak kabul et)
    $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 0;
    
    // İşlemi yapan kullanıcının IP adresini al
    $ip_adresi = $_SERVER['REMOTE_ADDR'];
    
    try {
        // Log kaydını veritabanına ekleyen SQL sorgusu
        $sql = "INSERT INTO loglar (admin_id, islem_tipi, islem_detay, ip_adresi) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        // Sorguyu çalıştır
        $stmt->execute([$admin_id, $islem_tipi, $islem_detay, $ip_adresi]);
    } catch (PDOException $e) {
        // Loglama sırasında hata oluşursa ana akışı bozma, sadece hatayı kaydet
        error_log("Log kaydetme hatası: " . $e->getMessage());
    }
}
?>