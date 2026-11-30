<?php
ob_start();
session_start();

// Saat dilimi (LOG SAATLERİ DOĞRU OLSUN DİYE)
date_default_timezone_set('Europe/Istanbul');

// Admin giriş yapmamışsa login'e gönder
if (!isset($_SESSION['admin_oturum_aktif']) || $_SESSION['admin_oturum_aktif'] !== true) {
    header("Location: login.php");
    exit;
}

// Admin bilgileri
$admin_ad_soyad = $_SESSION['admin_ad_soyad'] ?? "Yönetici";
$admin_uye_id   = $_SESSION['admin_uye_id'] ?? 0;
$admin_rol      = $_SESSION['admin_rol'] ?? "Yönetici";
