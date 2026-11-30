<?php
session_start();

// Tüm oturum değişkenlerini temizle
$_SESSION = array();

// Oturumu yok et
session_destroy();

// Anasayfaya yönlendir
header("Location: anasayfa.php");
exit;
?>