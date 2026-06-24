<?php
// Підключаємо файл бази даних
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');

// Перевіряємо, чи отримали ми ID обох програм
if (isset($_GET['id1']) && isset($_GET['id2'])) {
    $id1 = (int)$_GET['id1'];
    $id2 = (int)$_GET['id2'];

    // Робимо запит до БД: шукаємо програми, де ID дорівнює id1 або id2
    $stmt = $pdo->prepare("SELECT * FROM software WHERE id IN (?, ?)");
    $stmt->execute([$id1, $id2]);
    $results = $stmt->fetchAll();

    $data = [];
    // Розподіляємо результати, щоб знати, де перша програма, а де друга
    foreach ($results as $row) {
        if ($row['id'] == $id1) {
            $data['software1'] = $row;
        } elseif ($row['id'] == $id2) {
            $data['software2'] = $row;
        }
    }

    // Повертаємо дані для JS
    echo json_encode($data);
} else {
    // Якщо щось пішло не так
    echo json_encode(['error' => 'Не передано ID програм для порівняння']);
}
?>