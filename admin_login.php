<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вхід — Адміністратор</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<header>
    <div class="container">
        <h1>Панель адміністратора</h1>
        <p>Система керування каталогом програмного забезпечення</p>
    </div>
</header>

<main class="container">
    <div class="login-wrapper">
        <div class="selection-panel login-panel">

            <div class="login-icon-wrap">🔐</div>
            <h2 class="login-title">Вхід адміністратора</h2>
            <p class="login-subtitle">Доступ до редагування каталогу</p>

            <?php 
            session_start();
            
            // Генеруємо CSRF токен
            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            
            // Перевіряємо чи не заблоковано IP
            $ip = $_SERVER['REMOTE_ADDR'];
            $lockout_key = 'lockout_' . md5($ip);
            $is_locked = isset($_SESSION[$lockout_key]) && time() < $_SESSION[$lockout_key];
            ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid'): ?>
                <div class="admin-message admin-message--error">
                    Невірний пароль. Спробуйте ще раз.
                </div>
            <?php endif; ?>

            <?php if ($is_locked): ?>
                <div class="admin-message admin-message--error" style="background: rgba(239, 68, 68, 0.15);">
                    ❌  Занадто багато невдалих спроб.<br>
                    <small>Спробуйте увійти через 15 хвилин.</small>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'timeout'): ?>
                <div class="admin-message admin-message--error">
                    Сесія закінчилася. Будь ласка, введіть пароль заново.
                </div>
            <?php endif; ?>

            <form method="POST" action="admin_auth.php" class="login-form" <?= $is_locked ? 'disabled' : '' ?>>
                <div class="form-group">
                    <label for="password">Пароль адміністратора</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password"
                               class="admin-input" placeholder="Введіть пароль..." 
                               required autofocus <?= $is_locked ? 'disabled' : '' ?>>
                        <button type="button" class="toggle-pass" onclick="togglePass()" 
                                title="Показати/приховати" <?= $is_locked ? 'disabled' : '' ?>>
                            <span id="eyeIcon">👁</span>
                        </button>
                    </div>
                </div>
                
                <!-- CSRF Токен -->
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <button type="submit" class="btn-submit" <?= $is_locked ? 'disabled' : '' ?>>
                    Увійти до панелі
                </button>
            </form>

            <a href="index.php" class="login-back-link">← Повернутись на головну сторінку</a>
        </div>
    </div>
</main>

<footer>
    <div class="container">
        <p style="color:#fff;">&copy; 2026 Розробка автоматизованої системи порівняльного аналізу ПЗ. Кваліфікаційна робота.</p>
    </div>
</footer>

<script>
function togglePass() {
    const inp = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.textContent = '👁';
    } else {
        inp.type = 'password';
        icon.textContent = '👁';
    }
}
</script>
</body>
</html>