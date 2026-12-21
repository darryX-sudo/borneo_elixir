<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== 1. TABLES IN DATABASE ===\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);

echo "\n=== 2. COLUMNS IN PRODUCTS TABLE ===\n";
$productTable = in_array('products', $tables) ? 'products' : (in_array('product', $tables) ? 'product' : null);
if ($productTable) {
    echo "Found table: {$productTable}\n";
    $cols = $pdo->query("DESCRIBE {$productTable}")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo "- {$col['Field']} ({$col['Type']}) {$col['Key']}\n";
    }

    echo "\n=== 3. SAMPLE PRODUCT ROWS ===\n";
    $rows = $pdo->query("SELECT * FROM {$productTable} LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
} else {
    echo "No products/product table found.\n";
}

echo "\n=== 4. IMAGE FOLDERS IN ECOMMERCE ===\n";
foreach (['images', 'img', 'uploads', 'assets'] as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "Folder '{$dir}/' contains:\n";
        $files = array_values(array_diff(scandir(__DIR__ . '/' . $dir), ['.', '..']));
        print_r(array_slice($files, 0, 15));
    }
}

echo "\n=== 5. CURRENT SESSION KEYS ===\n";
print_r($_SESSION);
?>