<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Delete main image
    $stmt = $pdo->prepare("SELECT image FROM cars WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $car = $stmt->fetch();
    
    if ($car && !empty($car['image']) && $car['image'] !== 'default.png' && !filter_var($car['image'], FILTER_VALIDATE_URL)) {
        $imgPath = __DIR__ . '/uploads/' . $car['image'];
        if (file_exists($imgPath)) {
            unlink($imgPath);
        }
    }

    // Delete gallery images
    $stmtImg = $pdo->prepare("SELECT image_path FROM car_images WHERE car_id = :id");
    $stmtImg->execute([':id' => $id]);
    $images = $stmtImg->fetchAll();

    foreach ($images as $img) {
        if (!empty($img['image_path']) && !filter_var($img['image_path'], FILTER_VALIDATE_URL)) {
            $imgPath = __DIR__ . '/uploads/' . $img['image_path'];
            if (file_exists($imgPath)) {
                unlink($imgPath);
            }
        }
    }

    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = :id");
    $stmt->execute([':id' => $id]);
}

header("Location: admin_dashboard.php?msg=deleted");
exit;
?>
