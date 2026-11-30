<?php
/**
 * Uygulama ayarları.
 *
 * Gizli bilgiler (veritabanı ve SMTP şifreleri) kodda tutulmaz.
 * Değerler sırasıyla şuradan okunur:
 *   1. includes/config.local.php (git'e eklenmez, config.example.php'den kopyalanır)
 *   2. Ortam değişkenleri (DB_HOST, DB_NAME, DB_USER, DB_PASS, SMTP_HOST, SMTP_USER, SMTP_PASS, SMTP_PORT, MAIL_FROM, SITE_URL)
 */

$yerelAyarlar = __DIR__ . '/config.local.php';
$ayar = file_exists($yerelAyarlar) ? require $yerelAyarlar : [];

function ayar(array $ayar, string $anahtar, string $varsayilan = ''): string
{
    if (isset($ayar[$anahtar]) && $ayar[$anahtar] !== '') {
        return (string) $ayar[$anahtar];
    }
    $env = getenv($anahtar);
    return $env !== false ? $env : $varsayilan;
}

define('DB_HOST', ayar($ayar, 'DB_HOST', 'localhost'));
define('DB_NAME', ayar($ayar, 'DB_NAME'));
define('DB_USER', ayar($ayar, 'DB_USER'));
define('DB_PASS', ayar($ayar, 'DB_PASS'));

define('SMTP_HOST', ayar($ayar, 'SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_USER', ayar($ayar, 'SMTP_USER'));
define('SMTP_PASS', ayar($ayar, 'SMTP_PASS'));
define('MAIL_FROM', ayar($ayar, 'MAIL_FROM', SMTP_USER));

// Şifre sıfırlama bağlantısı gibi mutlak adresler için sitenin kök adresi (sonunda / olmadan)
define('SITE_URL', rtrim(ayar($ayar, 'SITE_URL', 'http://localhost/kokten-agrotech-portfolio'), '/'));
