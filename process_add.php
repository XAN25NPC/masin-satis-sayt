<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = (int)($_POST['year'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    // Yeni sütunlar
    $engine = trim($_POST['engine'] ?? '');
    $fuel_type = trim($_POST['fuel_type'] ?? '');
    $gearbox = trim($_POST['gearbox'] ?? '');
    $mileage = (int)($_POST['mileage'] ?? 0);
    $seller_phone = trim($_POST['seller_phone'] ?? '');

    if (empty($brand) || empty($model) || $year <= 0 || $price < 0) {
        header("Location: add_car.php?error=" . urlencode("Zəhmət olmasa bütün vacib sahələri düzgün doldurun."));
        exit;
    }

    // Əsas şəkil üçün dəyişən
    $mainImageName = '';
    $uploadedImages = [];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $uploadFileDir = __DIR__ . '/uploads/';

    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $fileCount = count($_FILES['images']['name']);
        
        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['images']['tmp_name'][$i];
                $fileName = $_FILES['images']['name'][$i];
                
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));
                
                if (in_array($fileExtension, $allowedExts)) {
                    $newFileName = md5(time() . rand(1000, 9999) . $fileName) . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;
                    
                    if(move_uploaded_file($fileTmpPath, $dest_path)) {
                        $uploadedImages[] = $newFileName;
                    }
                }
            }
        }
    }

    if (count($uploadedImages) > 0) {
        $mainImageName = $uploadedImages[0];
    }

    try {
        $pdo->beginTransaction();
        
        // Insert to cars
        $sql = "INSERT INTO cars (brand, model, year, price, description, image, engine, fuel_type, gearbox, mileage, seller_phone) 
                VALUES (:brand, :model, :year, :price, :description, :image, :engine, :fuel_type, :gearbox, :mileage, :seller_phone)";
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([
            ':brand' => $brand,
            ':model' => $model,
            ':year' => $year,
            ':price' => $price,
            ':description' => $description,
            ':image' => $mainImageName,
            ':engine' => $engine,
            ':fuel_type' => $fuel_type,
            ':gearbox' => $gearbox,
            ':mileage' => $mileage,
            ':seller_phone' => $seller_phone
        ]);
        
        $carId = $pdo->lastInsertId();

        // Qalan şəkilləri car_images cədvəlinə əlavə edirik
        if (count($uploadedImages) > 1) {
            $imgSql = "INSERT INTO car_images (car_id, image_path) VALUES (:car_id, :image_path)";
            $imgStmt = $pdo->prepare($imgSql);
            for ($i = 1; $i < count($uploadedImages); $i++) {
                $imgStmt->execute([
                    ':car_id' => $carId,
                    ':image_path' => $uploadedImages[$i]
                ]);
            }
        }

        $pdo->commit();
        header("Location: admin_dashboard.php?msg=added");
        exit;
    } catch (\PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: add_car.php?error=" . urlencode("Verilənlər bazası xətası: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>
