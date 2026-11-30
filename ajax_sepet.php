<?php
session_start();
require_once 'includes/db_baglanti.php';

if (!isset($_SESSION['sepet'])) {
    $_SESSION['sepet'] = [];
}

$islem = $_POST['islem'] ?? '';
$urun_id = intval($_POST['urun_id'] ?? 0);
$adet = intval($_POST['adet'] ?? 1);

$response = ['status' => 'error', 'message' => 'İşlem başarısız', 'count' => 0];

// --- SEPETE EKLE (ÜRÜNLER SAYFASINDAN) ---
if ($islem == 'ekle' && $urun_id > 0) {
    if (isset($_SESSION['sepet'][$urun_id])) {
        $_SESSION['sepet'][$urun_id]++;
    } else {
        $_SESSION['sepet'][$urun_id] = 1;
    }
    $response['status'] = 'success';
    $response['message'] = 'Ürün eklendi.';
}

// --- MİKTAR GÜNCELLEME (+ / -) ---
if ($islem == 'guncelle' && $urun_id > 0) {
    if ($adet > 0) {
        $_SESSION['sepet'][$urun_id] = $adet;
        $response['status'] = 'success';
    } else {
        // Adet 0 veya altı gelirse ürünü sil
        unset($_SESSION['sepet'][$urun_id]);
        $response['status'] = 'success';
    }
}

// --- ÜRÜN SİL ---
if ($islem == 'sil' && $urun_id > 0) {
    unset($_SESSION['sepet'][$urun_id]);
    $response['status'] = 'success';
}

// --- SEPETİ BOŞALT ---
if ($islem == 'bosalt') {
    $_SESSION['sepet'] = [];
    $response['status'] = 'success';
}

// Toplam ürün sayısını hesapla
$response['count'] = array_sum($_SESSION['sepet']);

echo json_encode($response);
?>