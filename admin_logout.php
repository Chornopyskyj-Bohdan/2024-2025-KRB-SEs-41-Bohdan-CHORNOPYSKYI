<?php
session_start();

// Логує вихід
$log_file = __DIR__ . '/logs/security.log';
if (!is_dir(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0700, true);
}

$ip = $_SERVER['REMOTE_ADDR'];
$message = date('[Y-m-d H:i:s]') . " [ADMIN_LOGOUT] IP: $ip" . PHP_EOL;
file_put_contents($log_file, $message, FILE_APPEND);

// Знищує сесію
session_destroy();

header('Location: index.php?logout=true');
exit;
?>