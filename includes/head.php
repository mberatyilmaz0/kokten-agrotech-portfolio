<?php
// Mevcut sayfanın dosya adını al (örn: anasayfa.php). Aşağıda CSS seçimi için kullanılacak.
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title><?php echo isset($pageTitle) ? $pageTitle : "Kökten AgroTech"; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/style.css">
    
    <?php if ($currentPage == 'anasayfa.php'): ?>
        <link rel="stylesheet" href="assets/css/anasayfa.css">
    <?php elseif ($currentPage == 'iletisim.php'): ?>
        <link rel="stylesheet" href="assets/css/iletisim.css">
    <?php elseif ($currentPage == 'hakkimizda.php'): ?>
        <link rel="stylesheet" href="assets/css/hakkimizda.css">
    <?php elseif ($currentPage == 'urunler.php'): ?>
        <link rel="stylesheet" href="assets/css/urunler.css">
    <?php elseif ($currentPage == 'giris.php' || $currentPage == 'kayit.php'): ?>
        <link rel="stylesheet" href="assets/css/uyelik.css">
    <?php elseif ($currentPage == 'admin/admin.php'): ?>
        <link rel="stylesheet" href="admin/admin.css">
    <?php elseif ($currentPage == 'urun-detay.php'): ?>
        <link rel="stylesheet" href="assets/css/urun-detay.css">    
    <?php endif; ?>

<link rel="icon" type="image/png" sizes="32x32" href="assets/img/eskilogo.png">
</head>
<body>