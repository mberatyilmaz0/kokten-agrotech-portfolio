<?php
session_start();
require_once __DIR__ . '/log.php';

$admin = $_SESSION['admin_ad_soyad'] ?? 'Bilinmeyen';

admin_log("ÇIKIŞ | $admin");

session_unset();
session_destroy();

header("Location: login.php");
exit;
