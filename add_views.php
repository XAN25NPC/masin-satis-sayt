<?php
require 'config.php';
try {
    $pdo->exec('ALTER TABLE cars ADD COLUMN views INT DEFAULT 0');
    echo 'Column views added successfully.';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
