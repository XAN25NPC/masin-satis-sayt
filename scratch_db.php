<?php
require_once __DIR__ . '/config.php';

function addCol($pdo, $col, $def) {
    try {
        $pdo->exec("ALTER TABLE cars ADD COLUMN $col $def");
        echo "Added $col\n";
    } catch (Exception $e) {
        // Ignore if exists
    }
}

addCol($pdo, 'engine', "VARCHAR(50) DEFAULT ''");
addCol($pdo, 'fuel_type', "VARCHAR(50) DEFAULT ''");
addCol($pdo, 'gearbox', "VARCHAR(50) DEFAULT ''");
addCol($pdo, 'mileage', "INT DEFAULT 0");
addCol($pdo, 'seller_phone', "VARCHAR(50) DEFAULT ''");
addCol($pdo, 'views', "INT DEFAULT 0");

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS car_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        car_id INT NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
    )");
    echo "Created car_images\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
