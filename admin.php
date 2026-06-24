<?php
session_start();

// Перевіряє авторизацію
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

// Верифікуємо сесію
$current_ip = $_SERVER['REMOTE_ADDR'];
$current_user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Перевіряємо IP 
if (isset($_SESSION['admin_ip']) && $_SESSION['admin_ip'] !== $current_ip) {
    session_destroy();
    header('Location: admin_login.php?error=session_hijack');
    exit;
}

if (isset($_SESSION['admin_user_agent']) && $_SESSION['admin_user_agent'] !== $current_user_agent) {
    session_destroy();
    header('Location: admin_login.php?error=session_hijack');
    exit;
}

if (isset($_SESSION['admin_time']) && (time() - $_SESSION['admin_time']) > 7200) {
    session_destroy();
    header('Location: admin_login.php?error=timeout');
    exit;
}

$_SESSION['admin_time'] = time();

// Логування дій адміна
function logAdminAction($action, $details = '') {
    $log_file = __DIR__ . '/logs/admin_actions.log';
    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0700, true);
    }
    
    $message = date('[Y-m-d H:i:s]') . " [$action] $details" . PHP_EOL;
    file_put_contents($log_file, $message, FILE_APPEND);
}

// Логуємо вхід в панель
if (!isset($_SESSION['action_logged'])) {
    logAdminAction('PANEL_ACCESS', "IP: {$_SERVER['REMOTE_ADDR']}");
    $_SESSION['action_logged'] = true;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель адміністратора — Каталог ПЗ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<header>
    <div class="container header-admin-flex">
        <div>
            <h1>Панель адміністратора</h1>
            <p>Керування каталогом програмного забезпечення</p>
        </div>
        <div class="header-admin-actions">
            <a href="index.php" class="btn-back">← Головна</a>
            <a href="admin_logout.php" class="btn-logout">Вийти</a>
        </div>
    </div>
</header>

<main class="container">

<?php
require_once 'db.php';

$message     = '';
$messageType = '';

$DB_FIELDS = [
    'category_id', 'name', 'logo_url', 'website_url', 'min_cpu',
    'min_ram_gb', 'storage_gb', 'supported_os', 'data_formats',
    'price_model', 'price_base', 'price_business',
    'trial_available', 'trial_days', 'learning_time_h', 'user_rating'
];

// ВИДАЛЕННЯ
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    try {
        $pdo->prepare("DELETE FROM software WHERE id = ?")->execute([$id]);
        $message     = 'Програму успішно видалено з каталогу.';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message     = 'Помилка видалення: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// ДОДАВАННЯ
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $values = collectFormValues($DB_FIELDS);
    try {
        $cols = implode(', ', $DB_FIELDS);
        $placeholders = implode(', ', array_map(fn($f) => ":$f", $DB_FIELDS));
        $pdo->prepare("INSERT INTO software ($cols) VALUES ($placeholders)")->execute($values);
        $message     = "Програму «{$values['name']}» успішно додано до каталогу.";
        $messageType = 'success';
    } catch (PDOException $e) {
        $message     = 'Помилка додавання: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// РЕДАГУВАННЯ
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id     = (int)$_POST['id'];
    $values = collectFormValues($DB_FIELDS);
    $values['id'] = $id;
    try {
        $sets = implode(', ', array_map(fn($f) => "$f = :$f", $DB_FIELDS));
        $pdo->prepare("UPDATE software SET $sets WHERE id = :id")->execute($values);
        $message     = 'Дані програми успішно оновлено.';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message     = 'Помилка оновлення: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Збирає значення полів з POST
function collectFormValues(array $fields): array {
    $v = [];
    foreach ($fields as $f) {
        $v[$f] = isset($_POST[$f]) && $_POST[$f] !== '' ? trim($_POST[$f]) : null;
    }
    $v['trial_available'] = !empty($_POST['trial_available']) ? 1 : 0;
    return $v;
}

if ($message): ?>
    <div class="admin-message admin-message--<?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif;

$allSoftware = $pdo->query("SELECT * FROM software ORDER BY category_id, name ASC")->fetchAll();

$categoryNames = [
    1 => 'Офісне ПЗ',
    2 => 'Інструменти розробки',
    3 => 'Бухгалтерські системи',
    4 => 'Графічні редактори',
    5 => 'CAD / Інженерне ПЗ',
];
?>

<!-- ФОРМА ДОДАВАННЯ -->
<section class="selection-panel admin-section">
    <div class="admin-section-header" onclick="toggleSection('addForm')">
        <h2>➕ Додати нову програму</h2>
        <span class="toggle-icon rotated" id="addForm-icon">▼</span>
    </div>
    <div id="addForm" class="admin-section-body collapsed">
        <form method="POST" action="admin.php">
            <input type="hidden" name="action" value="add">
            <?php renderSoftwareForm('', $categoryNames); ?>
            <button type="submit" class="btn-submit" style="margin-top:10px;">✅ Додати програму</button>
        </form>
    </div>
</section>

<!-- КАТАЛОГ -->
<section class="selection-panel admin-section">
    <div class="admin-section-header" style="cursor:default;">
        <h2>📋 Каталог програм
            <span class="catalog-count"><?= count($allSoftware) ?> записів</span>
        </h2>
        <select id="filterCategory" onchange="filterTable()" class="admin-filter-select">
            <option value="">Усі категорії</option>
            <?php foreach ($categoryNames as $id => $name): ?>
                <option value="<?= $id ?>"><?= $name ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="table-responsive">
        <table class="compare-table admin-catalog-table" id="catalogTable">
            <thead>
                <tr>
                    <th>Лого</th>
                    <th>Назва</th>
                    <th>Категорія</th>
                    <th>Мін. CPU</th>
                    <th>ОЗП / Диск</th>
                    <th>Ціна (база)</th>
                    <th>Рейтинг</th>
                    <th>Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allSoftware as $sw): ?>
                <tr data-category="<?= $sw['category_id'] ?>">
                    <td>
                        <?php if (!empty($sw['logo_url'])): ?>
                            <img src="<?= htmlspecialchars($sw['logo_url']) ?>" alt="logo" class="table-logo">
                        <?php else: ?>
                            <span class="no-logo">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($sw['name']) ?></strong>
                        <?php if (!empty($sw['website_url'])): ?>
                            <br><a href="<?= htmlspecialchars($sw['website_url']) ?>" target="_blank" class="table-link">🌐 сайт</a>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($categoryNames[$sw['category_id']] ?? '—') ?></td>
                    <td><?= htmlspecialchars($sw['min_cpu'] ?? '—') ?></td>
                    <td>
                        <span class="hw-badge"><?= $sw['min_ram_gb'] ?? '?' ?> ГБ ОЗП</span><br>
                        <span class="hw-badge"><?= $sw['storage_gb'] ?? '?' ?> ГБ</span>
                    </td>
                    <td>
                        <?php if ($sw['price_model'] === 'free'): ?>
                            <span class="badge-free">Безкоштовно</span>
                        <?php else: ?>
                            $<?= htmlspecialchars($sw['price_base'] ?? '0') ?>
                            <br><small style="color:var(--text-muted)"><?= htmlspecialchars($sw['price_model']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($sw['user_rating']) && $sw['user_rating'] > 0): ?>
                            <span class="rating-badge">⭐ <?= htmlspecialchars($sw['user_rating']) ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <button class="btn-action btn-edit"
                            onclick='openEditModal(<?= json_encode($sw, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            ✏️ Редагувати
                        </button>
                        <form method="POST" action="admin.php" style="display:inline;"
                            onsubmit="return confirm('Видалити «<?= htmlspecialchars($sw['name'], ENT_QUOTES) ?>»?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $sw['id'] ?>">
                            <button type="submit" class="btn-action btn-delete">🗑️ Видалити</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

</main>

<!-- МОДАЛЬНЕ ВІКНО РЕДАГУВАННЯ -->
<div id="editModal" class="modal-overlay hidden">
    <div class="modal-window">
        <div class="modal-header">
            <h2>✏️ Редагування програми</h2>
            <button class="modal-close" onclick="closeEditModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="admin.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <?php renderSoftwareForm('edit_', $categoryNames); ?>
                <div class="modal-footer">
                    <button type="button" class="btn-action btn-cancel" onclick="closeEditModal()">Скасувати</button>
                    <button type="submit" class="btn-submit" style="width:auto;padding:12px 30px;">💾 Зберегти зміни</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p style="color:#fff;">&copy; 2026 Розробка автоматизованої системи порівняльного аналізу ПЗ. Кваліфікаційна робота.</p>
    </div>
</footer>

<script src="admin.js"></script>
</body>
</html>

<?php
// Функція рендерингу полів форми 
function renderSoftwareForm(string $prefix, array $categoryNames): void { ?>
<div class="form-grid-2">

    <div class="form-group">
        <label>Назва програми *</label>
        <input type="text" name="name" id="<?= $prefix ?>name" class="admin-input" required placeholder="Напр. Microsoft Word">
    </div>

    <div class="form-group">
        <label>Категорія *</label>
        <select name="category_id" id="<?= $prefix ?>category_id" class="admin-input" required>
            <option value="" disabled selected>-- Оберіть --</option>
            <?php foreach ($categoryNames as $id => $catName): ?>
                <option value="<?= $id ?>"><?= $catName ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>URL логотипу</label>
        <input type="url" name="logo_url" id="<?= $prefix ?>logo_url" class="admin-input" placeholder="https://...">
    </div>

    <div class="form-group">
        <label>Сайт програми</label>
        <input type="url" name="website_url" id="<?= $prefix ?>website_url" class="admin-input" placeholder="https://...">
    </div>

    <div class="form-group">
        <label>Мінімальний CPU</label>
        <input type="text" name="min_cpu" id="<?= $prefix ?>min_cpu" class="admin-input" placeholder="Напр. Intel Core i3">
    </div>

    <div class="form-group">
        <label>Підтримувані ОС</label>
        <input type="text" name="supported_os" id="<?= $prefix ?>supported_os" class="admin-input" placeholder="Windows, macOS, Linux">
    </div>

    <div class="form-group">
        <label>Мін. ОЗП (ГБ)</label>
        <input type="number" name="min_ram_gb" id="<?= $prefix ?>min_ram_gb" class="admin-input" step="1" min="0" placeholder="4">
    </div>

    <div class="form-group">
        <label>Місце на диску (ГБ)</label>
        <input type="number" name="storage_gb" id="<?= $prefix ?>storage_gb" class="admin-input" step="0.1" min="0" placeholder="2">
    </div>

    <div class="form-group">
        <label>Модель ціноутворення *</label>
        <select name="price_model" id="<?= $prefix ?>price_model" class="admin-input" required>
            <option value="" disabled selected>-- Оберіть --</option>
            <option value="free">Безкоштовно (free)</option>
            <option value="paid">Разова покупка (paid)</option>
            <option value="subscription">Підписка (subscription)</option>
        </select>
    </div>

    <div class="form-group">
        <label>Рейтинг користувачів (0–5)</label>
        <input type="number" name="user_rating" id="<?= $prefix ?>user_rating" class="admin-input" step="0.1" min="0" max="5" placeholder="4.5">
    </div>

    <div class="form-group">
        <label>Базова ціна ($)</label>
        <input type="number" name="price_base" id="<?= $prefix ?>price_base" class="admin-input" step="0.01" min="0" placeholder="0.00">
    </div>

    <div class="form-group">
        <label>Бізнес-ліцензія ($)</label>
        <input type="number" name="price_business" id="<?= $prefix ?>price_business" class="admin-input" step="0.01" min="0" placeholder="0.00">
    </div>

    <div class="form-group">
        <label>Час на освоєння (год.)</label>
        <input type="number" name="learning_time_h" id="<?= $prefix ?>learning_time_h" class="admin-input" step="1" min="0" placeholder="20">
    </div>

    <div class="form-group">
        <label>Формати даних</label>
        <input type="text" name="data_formats" id="<?= $prefix ?>data_formats" class="admin-input" placeholder="docx, pdf, odt">
    </div>

    <div class="form-group" style="grid-column: span 2">
        <label>Пробний період</label>
        <div class="trial-row">
            <label class="admin-checkbox-label">
                <input type="checkbox" name="trial_available" id="<?= $prefix ?>trial_available" value="1">
                Є пробний період
            </label>
            <div class="trial-days-wrap">
                <input type="number" name="trial_days" id="<?= $prefix ?>trial_days"
                       class="admin-input trial-days-input" min="0" placeholder="30">
                <span class="trial-days-label">днів</span>
            </div>
        </div>
    </div>

</div>
<?php }
?>