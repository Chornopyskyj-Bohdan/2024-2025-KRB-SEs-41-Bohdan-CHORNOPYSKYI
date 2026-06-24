<?php
//  БЕЗПЕЧНА ОБРОБКА ЛОГІНУ АДМІНІСТРАТОРА

session_start();

define('MAX_LOGIN_ATTEMPTS', 3);
define('LOCKOUT_TIME', 300); // 5 хвилин
define('USE_PLAIN_PASSWORD', true);

// Захист від брутфорсу
function checkLoginAttempts() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $attempt_key = 'login_attempts_' . md5($ip);
    $lockout_key = 'lockout_' . md5($ip);
    
    if (isset($_SESSION[$lockout_key]) && time() < $_SESSION[$lockout_key]) {
        return false;
    }
    
    $attempts = isset($_SESSION[$attempt_key]) ? $_SESSION[$attempt_key] : 0;
    return $attempts < MAX_LOGIN_ATTEMPTS;
}

function incrementLoginAttempts() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $attempt_key = 'login_attempts_' . md5($ip);
    $lockout_key = 'lockout_' . md5($ip);
    
    $_SESSION[$attempt_key] = (isset($_SESSION[$attempt_key]) ? $_SESSION[$attempt_key] : 0) + 1;
    
    if ($_SESSION[$attempt_key] >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION[$lockout_key] = time() + LOCKOUT_TIME;
        logSecurityEvent('BRUTE_FORCE_ATTEMPT', $_SERVER['REMOTE_ADDR']);
    }
}

function resetLoginAttempts() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $attempt_key = 'login_attempts_' . md5($ip);
    $lockout_key = 'lockout_' . md5($ip);
    
    unset($_SESSION[$attempt_key]);
    unset($_SESSION[$lockout_key]);
}

function logSecurityEvent($event, $ip) {
    $log_file = __DIR__ . '/logs/security.log';
    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0700, true);
    }
    
    $message = date('[Y-m-d H:i:s]') . " [$event] IP: $ip" . PHP_EOL;
    file_put_contents($log_file, $message, FILE_APPEND);
}

// Перевірка CSRF токену
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        http_response_code(403);
        logSecurityEvent('CSRF_ATTACK_ATTEMPT', $_SERVER['REMOTE_ADDR']);
        exit('Невалідний запит');
    }
    
    if (!checkLoginAttempts()) {
        $remaining_time = ceil(($_SESSION['lockout_' . md5($_SERVER['REMOTE_ADDR'])] - time()) / 60);
        http_response_code(429);
        logSecurityEvent('LOCKOUT_ATTEMPT', $_SERVER['REMOTE_ADDR']);
        $_SESSION['login_error'] = "Занадто багато невдалих спроб. Спробуйте через $remaining_time хвилин.";
        header('Location: admin_login.php?error=locked');
        exit;
    }
    
    $password = $_POST['password'] ?? '';
    
    // Налаштування паролей
    $plain_password = 'admin123';
    $hashed_password = '$2y$10$V5dxnEKRKKgZ.YdG8qQc5O9WVTc8Zqf.lR8ZZXLY0QZVJ8Yf6zrZK';
    
    // Перевіряємо пароль
    if (USE_PLAIN_PASSWORD) {
        $password_correct = ($password === $plain_password);
    } else {
        $password_correct = password_verify($password, $hashed_password);
    }
    
    if ($password_correct) {
        resetLoginAttempts();
        session_regenerate_id(true);
        
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_time'] = time();
        $_SESSION['admin_ip'] = $_SERVER['REMOTE_ADDR'];
        $_SESSION['admin_user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        logSecurityEvent('ADMIN_LOGIN_SUCCESS', $_SERVER['REMOTE_ADDR']);
        
        header('Location: admin.php');
        exit;
    } else {
        incrementLoginAttempts();
        logSecurityEvent('FAILED_LOGIN_ATTEMPT', $_SERVER['REMOTE_ADDR']);
        
        $_SESSION['login_error'] = 'Невірний пароль';
        header('Location: admin_login.php?error=invalid');
        exit;
    }
}

header('Location: admin_login.php');
exit;
?>