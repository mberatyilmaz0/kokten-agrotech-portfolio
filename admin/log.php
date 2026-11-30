<?php

function admin_log($mesaj) {

    // Log klasörü ve dosya
    $logDir = __DIR__ . '/logs';
    $dosya  = $logDir . '/admin.log';

    // Log klasörü yoksa oluştur
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // Zaman dilimi (tek sefer tanımlı)
    static $timezoneSet = false;
    if (!$timezoneSet) {
        date_default_timezone_set('Europe/Istanbul');
        $timezoneSet = true;
    }

    $zaman = date("Y-m-d H:i:s");
    $ip    = $_SERVER['REMOTE_ADDR'] ?? 'IP_YOK';
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'AGENT_YOK';

    // Log formatı
    $logSatiri = "[{$zaman}] {$mesaj} | IP: {$ip} | AGENT: {$agent}\n";

    // Dosyaya güvenli yazma
    file_put_contents(
        $dosya,
        $logSatiri,
        FILE_APPEND | LOCK_EX
    );
}
