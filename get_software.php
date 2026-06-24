<?php
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

// Перевіряє, чи передала БД ID категорії
if (isset($_GET['category_id']) && is_numeric($_GET['category_id'])) {
    $category_id = (int) $_GET['category_id'];

    // Готує безпечний SQL-запит (захист від SQL-ін'єкцій)
    $stmt = $pdo->prepare("SELECT id, name, logo_url FROM software WHERE category_id = :category_id ORDER BY name ASC");
    $stmt->execute(['category_id' => $category_id]);
    
    // Отримує всі знайдені програми
    $software = $stmt->fetchAll();

    // Віддає результат у форматі JSON
    echo json_encode($software);
} else {
    // Якщо ID не передали або він некоректний, повертаємо порожній масив
    echo json_encode([]);
}
?>