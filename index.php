<?php
session_start();
require_once 'config.php';
$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? '';
if ($action === 'toggle_favorite') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $return_page = isset($_GET['return']) ? $_GET['return'] : 'home';
    if ($id > 0) {
        $favorites = isset($_COOKIE['favorites']) ? json_decode($_COOKIE['favorites'], true) : [];
        if (!is_array($favorites)) $favorites = [];
        if (in_array($id, $favorites)) {
            $favorites = array_diff($favorites, [$id]);
        } else {
            $favorites[] = $id;
        }
        $favorites = array_values($favorites);
        setcookie('favorites', json_encode($favorites), time() + (86400 * 30), "/");
    }
    $redirect = 'index.php';
    if ($return_page === 'view') {
        $redirect = 'index.php?page=view&id=' . $id;
    } elseif ($return_page === 'favorites') {
        $redirect = 'index.php?page=favorites';
    }
    header("Location: " . $redirect);
    exit;
}
if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            header("Location: index.php?page=admin_dashboard");
            exit;
        } else {
            header("Location: index.php?page=admin_login&error=1");
            exit;
        }
    }
}
if ($action === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}
if ($action === 'delete_car') {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: index.php?page=admin_login");
        exit;
    }
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT image FROM cars WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $car = $stmt->fetch();
        if ($car && !empty($car['image']) && $car['image'] !== 'default.png' && !filter_var($car['image'], FILTER_VALIDATE_URL)) {
            $imgPath = __DIR__ . '/uploads/' . $car['image'];
            if (file_exists($imgPath)) {
                unlink($imgPath);
            }
        }
        $stmt = $pdo->prepare("DELETE FROM cars WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }
    header("Location: index.php?page=admin_dashboard&msg=deleted");
    exit;
}
if ($action === 'add_admin') {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: index.php?page=admin_login");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($username) || empty($password)) {
            header("Location: index.php?page=admin_dashboard&error=empty#add-admin");
            exit;
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = :username");
            $stmt->execute([':username' => $username]);
            if ($stmt->fetchColumn() > 0) {
                header("Location: index.php?page=admin_dashboard&error=exists#add-admin");
                exit;
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (:username, :password)");
                $stmt->execute([':username' => $username, ':password' => $hashed]);
                header("Location: index.php?page=admin_dashboard&msg=admin_added#add-admin");
                exit;
            }
        }
    }
}
if ($action === 'add_car') {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: index.php?page=admin_login");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $year = (int)($_POST['year'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        if (empty($brand) || empty($model) || $year <= 0 || $price < 0) {
            header("Location: index.php?page=add_car&error=invalid");
            exit;
        }
        $imageName = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileName = $_FILES['image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($fileExtension, $allowedExts)) {
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $dest_path = __DIR__ . '/uploads/' . $newFileName;
                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    $imageName = $newFileName;
                }
            }
        }
        $sql = "INSERT INTO cars (brand, model, year, price, description, image) VALUES (:brand, :model, :year, :price, :description, :image)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':brand' => $brand,
            ':model' => $model,
            ':year' => $year,
            ':price' => $price,
            ':description' => $description,
            ':image' => $imageName
        ]);
        
        header("Location: index.php?page=admin_dashboard&msg=added");
        exit;
    }
}
$favorites = isset($_COOKIE['favorites']) ? json_decode($_COOKIE['favorites'], true) : [];
if (!is_array($favorites)) $favorites = [];
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XAN.az - Maşın Elanları</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && strpos($page, 'admin') !== false): ?>
                <h1><a href="index.php?page=admin_dashboard">XAN.az <span>Admin</span></a></h1>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
                    <a href="index.php?action=logout" class="btn btn-secondary">Çıxış et</a>
                </div>
            <?php else: ?>
                <h1><a href="index.php">XAN.az</a></h1>
                <nav style="display: flex; gap: 1rem; align-items: center;">
                    <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
                    <a href="index.php?page=favorites" style="font-size: 1.2rem; font-weight: bold; display: flex; align-items: center; gap: 5px;"><i class="fa-solid fa-heart" style="color: var(--primary-color);"></i> Seçilmişlər</a>
                    <a href="index.php?page=admin_login" style="font-size: 1.2rem; font-weight: bold;"><i class="fa-solid fa-lock"></i></a>
                </nav>
            <?php endif; ?>
        </div>
    </header>
<?php if ($page === 'home'): ?>
    <?php
    $where = [];
    $params = [];
    $brandFilter = $_GET['brand'] ?? '';
    if (!empty($brandFilter)) {
        $where[] = "(brand LIKE :brand OR model LIKE :brand)";
        $params[':brand'] = '%' . $brandFilter . '%';
    }
    $minPrice = $_GET['min_price'] ?? '';
    if (is_numeric($minPrice) && $minPrice > 0) {
        $where[] = "price >= :min_price";
        $params[':min_price'] = (float)$minPrice;
    }
    $maxPrice = $_GET['max_price'] ?? '';
    if (is_numeric($maxPrice) && $maxPrice > 0) {
        $where[] = "price <= :max_price";
        $params[':max_price'] = (float)$maxPrice;
    }
    $minYear = $_GET['min_year'] ?? '';
    if (is_numeric($minYear) && $minYear > 1900) {
        $where[] = "year >= :min_year";
        $params[':min_year'] = (int)$minYear;
    }
    $maxYear = $_GET['max_year'] ?? '';
    if (is_numeric($maxYear) && $maxYear > 1900) {
        $where[] = "year <= :max_year";
        $params[':max_year'] = (int)$maxYear;
    }
    $engineFilter = $_GET['engine'] ?? '';
    if (!empty($engineFilter)) {
        $where[] = "engine LIKE :engine";
        $params[':engine'] = '%' . $engineFilter . '%';
    }
    $maxMileage = $_GET['max_mileage'] ?? '';
    if (is_numeric($maxMileage) && $maxMileage >= 0) {
        $where[] = "mileage <= :max_mileage";
        $params[':max_mileage'] = (int)$maxMileage;
    }
    $fuelFilter = $_GET['fuel'] ?? '';
    if (!empty($fuelFilter)) {
        $where[] = "fuel_type = :fuel";
        $params[':fuel'] = $fuelFilter;
    }
    $gearFilter = $_GET['gearbox'] ?? '';
    if (!empty($gearFilter)) {
        $where[] = "gearbox = :gearbox";
        $params[':gearbox'] = $gearFilter;
    }

    $sort = $_GET['sort'] ?? 'newest';
    $orderSql = "ORDER BY created_at DESC";
    if ($sort === 'price_asc') $orderSql = "ORDER BY price ASC";
    if ($sort === 'price_desc') $orderSql = "ORDER BY price DESC";
    if ($sort === 'oldest') $orderSql = "ORDER BY created_at ASC";
    $limit = 12;
    $p = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $offset = ($p - 1) * $limit;
    $whereSql = count($where) > 0 ? " WHERE " . implode(" AND ", $where) : "";
    $countSql = "SELECT COUNT(*) FROM cars" . $whereSql;
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalCars = $stmtCount->fetchColumn();
    $totalPages = ceil($totalCars / $limit);
    $sql = "SELECT * FROM cars" . $whereSql . " " . $orderSql . " LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cars = $stmt->fetchAll();
    ?>
    <div class="hero-section">
        <div class="hero-bg-pattern"></div>
        <div class="container">
            <h1 class="hero-title">Sürəti və Lüksü Kəşf Edin</h1>
            <p class="hero-subtitle">Xəyallarınızdakı premium avtomobili tapmaq üçün XAN.az-ın eksklüziv kolleksiyasına nəzər salın.</p>
        </div>
    </div>
    <div class="container" style="position: relative; z-index: 10; margin-top: -60px;">
        <div class="filter-container">
            <form action="index.php" method="GET" class="filter-form">
                <input type="hidden" name="page" value="home">
                <div class="filter-group">
                    <label>Marka / Model</label>
                    <input type="text" name="brand" value="<?= htmlspecialchars($brandFilter) ?>" placeholder="Məs: BMW, X5">
                </div>
                <div class="filter-group">
                    <label>Qiymət (AZN)</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_price" value="<?= htmlspecialchars($minPrice) ?>" placeholder="Min">
                        <input type="number" name="max_price" value="<?= htmlspecialchars($maxPrice) ?>" placeholder="Max">
                    </div>
                </div>
                <div class="filter-group">
                    <label>Buraxılış ili</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_year" value="<?= htmlspecialchars($minYear) ?>" placeholder="Min">
                        <input type="number" name="max_year" value="<?= htmlspecialchars($maxYear) ?>" placeholder="Max">
                    </div>
                </div>
                <div class="filter-group">
                    <label>Mühərrik / Yürüş</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" name="engine" value="<?= htmlspecialchars($engineFilter) ?>" placeholder="Məs: 2.0">
                        <input type="number" name="max_mileage" value="<?= htmlspecialchars($maxMileage) ?>" placeholder="Max km">
                    </div>
                </div>
                <div class="filter-group">
                    <label>Yanacaq / Sürətlər Q.</label>
                    <div style="display: flex; gap: 10px;">
                        <select name="fuel" style="width: 100%; padding: 0.8rem; border-radius: 8px; border: 1px solid var(--border-color); background: var(--surface-color); color: var(--text-primary);">
                            <option value="">Yanacaq</option>
                            <option value="Benzin" <?= $fuelFilter == 'Benzin' ? 'selected' : '' ?>>Benzin</option>
                            <option value="Dizel" <?= $fuelFilter == 'Dizel' ? 'selected' : '' ?>>Dizel</option>
                            <option value="Hibrid" <?= $fuelFilter == 'Hibrid' ? 'selected' : '' ?>>Hibrid</option>
                            <option value="Elektro" <?= $fuelFilter == 'Elektro' ? 'selected' : '' ?>>Elektro</option>
                        </select>
                        <select name="gearbox" style="width: 100%; padding: 0.8rem; border-radius: 8px; border: 1px solid var(--border-color); background: var(--surface-color); color: var(--text-primary);">
                            <option value="">Sürətlər Q.</option>
                            <option value="Avtomat" <?= $gearFilter == 'Avtomat' ? 'selected' : '' ?>>Avtomat</option>
                            <option value="Mexanika" <?= $gearFilter == 'Mexanika' ? 'selected' : '' ?>>Mexanika</option>
                        </select>
                    </div>
                </div>
                <div class="filter-group" style="display: flex; align-items: flex-end; padding-bottom: 1px;">
                    <button type="submit" class="btn" style="height: 48px; flex: 1;"><i class="fa-solid fa-magnifying-glass"></i> Axtar</button>
                    <?php if(!empty($_GET['brand']) || !empty($_GET['min_price']) || !empty($_GET['max_price'])): ?>
                        <a href="index.php" class="btn btn-secondary" style="height: 48px; display: flex; align-items: center; justify-content: center; margin-left: 10px; padding: 0 1rem;" title="Təmizlə"><i class="fa-solid fa-xmark"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="top-bar">
            <h2>Son Elanlar</h2>
            <div>
                <form action="index.php" method="GET" style="display: inline-block;">
                    <?php 
                    foreach($_GET as $k => $v) {
                        if ($k != 'sort' && $k != 'page') {
                            echo '<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">';
                        }
                    }
                    ?>
                    <select name="sort" onchange="this.form.submit()" style="padding: 0.5rem; border-radius: 8px; background: var(--surface-color); color: var(--text-primary); border: 1px solid var(--border-color);">
                        <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Ən yenilər</option>
                        <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Ən köhnələr</option>
                        <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Ucuzdan bahaya</option>
                        <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Bahadan ucuza</option>
                    </select>
                </form>
            </div>
        </div>
        <div class="car-grid">
            <?php if (count($cars) > 0): ?>
                <?php $counter = 0; foreach ($cars as $car): $counter++; ?>
                    <div class="car-card">
                        <?php if($counter <= 2 && empty($_GET['brand']) && empty($_GET['min_price'])): ?>
                            <div class="badge-new">YENİ</div>
                        <?php endif; ?>
                        <?php $isFav = in_array($car['id'], $favorites); ?>
                        <div class="favorite-btn <?= $isFav ? 'active' : '' ?>">
                            <a href="index.php?action=toggle_favorite&id=<?= $car['id'] ?>&return=home">
                                <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            </a>
                        </div>
                        <a href="index.php?page=view&id=<?= $car['id'] ?>" style="text-decoration: none; color: inherit; display: block; height: 100%;">
                            <?php 
                            $img = $car['image'];
                            if (empty($img) || $img == 'default.png') {
                                $brand_clean = urlencode(strtolower(str_replace(' ', '', $car['brand'])));
                                $imagePath = "https://loremflickr.com/400/300/{$brand_clean},car/all";
                            } elseif (filter_var($img, FILTER_VALIDATE_URL)) {
                                $imagePath = $img;
                            } else {
                                $imagePath = 'uploads/' . htmlspecialchars($img);
                            }
                            ?>
                            <div class="car-image-wrapper">
                                <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>" class="car-image">
                                <div class="badge-year"><?= htmlspecialchars($car['year']) ?></div>
                            </div>
                            <div class="car-details">
                                <div class="car-price"><?= number_format($car['price'], 0, ',', ' ') ?> AZN</div>
                                <div class="car-title"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></div>
                                <div class="car-info" style="display: flex; justify-content: space-between; align-items: center;">
                                    <span><?= htmlspecialchars($car['year']) ?> il</span>
                                    <span style="color: var(--text-secondary); font-size: 0.9rem;"><i class="fa-regular fa-eye"></i> <?= $car['views'] ?? 0 ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; width: 100%; grid-column: 1 / -1; padding: 4rem 0;">
                    <i class="fa-solid fa-car" style="font-size: 4rem; color: var(--border-color); margin-bottom: 1rem;"></i>
                    <h3>Nəticə tapılmadı.</h3>
                    <p style="color: var(--text-secondary); margin-top: 1rem;">Axtarış meyarlarına uyğun maşın yoxdur.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <div style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 3rem;">
            <?php 
            $q = $_GET; 
            unset($q['p']);
            $base_url = "index.php?" . http_build_query($q);
            if (!empty($q)) $base_url .= "&";
            
            for ($i = 1; $i <= $totalPages; $i++): 
            ?>
                <a href="<?= $base_url . 'p=' . $i ?>" class="btn <?= $i === $p ? '' : 'btn-secondary' ?>" style="padding: 0.5rem 1rem;"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
<?php elseif ($page === 'view'): ?>
    <?php
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) { header("Location: index.php"); exit; }
    $pdo->exec("UPDATE cars SET views = views + 1 WHERE id = $id");
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $car = $stmt->fetch();
    if (!$car) { header("Location: index.php"); exit; }
    $isFav = in_array($car['id'], $favorites);
    $img = $car['image'];
    if (empty($img) || $img == 'default.png') {
        $brand_clean = urlencode(strtolower(str_replace(' ', '', $car['brand'])));
        $imagePath = "https://loremflickr.com/800/600/{$brand_clean},car/all";
    } elseif (filter_var($img, FILTER_VALIDATE_URL)) {
        $imagePath = $img;
    } else {
        $imagePath = 'uploads/' . htmlspecialchars($img);
    }
    ?>
    <div class="container">
        <div class="top-bar">
            <h2>Elan Detalları</h2>
            <a href="index.php" class="btn btn-secondary">Geri Qayıt</a>
        </div>
        <div class="car-detail-container" style="position: relative;">
            <div class="favorite-btn <?= $isFav ? 'active' : '' ?>" style="top: 20px; right: 20px; font-size: 2rem; width: 50px; height: 50px;">
                <a href="index.php?action=toggle_favorite&id=<?= $car['id'] ?>&return=view">
                    <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </a>
            </div>
            <div class="car-detail-image">
                <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>">
            </div>
            <div class="car-detail-info">
                <h1 class="detail-title"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h1>
                <div class="detail-price"><?= number_format($car['price'], 0, ',', ' ') ?> AZN</div>  
                <table class="detail-table">
                    <tr><th>Marka</th><td><?= htmlspecialchars($car['brand']) ?></td></tr>
                    <tr><th>Model</th><td><?= htmlspecialchars($car['model']) ?></td></tr>
                    <tr><th>Buraxılış ili</th><td><?= htmlspecialchars($car['year']) ?></td></tr>
                    <tr><th>Tarix</th><td><?= date('d.m.Y', strtotime($car['created_at'])) ?></td></tr>
                    <tr><th>Baxış</th><td><i class="fa-regular fa-eye"></i> <?= $car['views'] ?? 0 ?></td></tr>
                </table>
                <div class="detail-description">
                    <h3>Əlavə Məlumat</h3>
                    <p><?= nl2br(htmlspecialchars($car['description'] ?: 'Məlumat yoxdur.')) ?></p>
                </div>
            
                <div class="seller-info">
                    <h3>Satıcı ilə əlaqə</h3>
                    <p>Telefon: <a href="tel:+994500000000">050 000 00 00</a></p>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($page === 'favorites'): ?>
    <?php
    $cars = [];
    if (!empty($favorites)) {
        $ids = implode(',', array_map('intval', $favorites));
        $stmt = $pdo->query("SELECT * FROM cars WHERE id IN ($ids) ORDER BY FIELD(id, $ids)");
        $cars = $stmt->fetchAll();
    }
    ?>
    <div class="container">
        <div class="top-bar">
            <h2>Seçilmiş Elanlar</h2>
            <a href="index.php" class="btn btn-secondary">Geri Qayıt</a>
        </div>
        <div class="car-grid">
            <?php if (count($cars) > 0): ?>
                <?php foreach ($cars as $car): ?>
                    <div class="car-card">
                        <div class="favorite-btn active">
                            <a href="index.php?action=toggle_favorite&id=<?= $car['id'] ?>&return=favorites"><i class="fa-solid fa-heart"></i></a>
                        </div>
                        <a href="index.php?page=view&id=<?= $car['id'] ?>" style="text-decoration: none; color: inherit; display: block; height: 100%;">
                            <?php 
                            $img = $car['image'];
                            if (empty($img) || $img == 'default.png') {
                                $brand_clean = urlencode(strtolower(str_replace(' ', '', $car['brand'])));
                                $imagePath = "https://loremflickr.com/400/300/{$brand_clean},car/all";
                            } elseif (filter_var($img, FILTER_VALIDATE_URL)) {
                                $imagePath = $img;
                            } else {
                                $imagePath = 'uploads/' . htmlspecialchars($img);
                            }
                            ?>
                            <div class="car-image-wrapper">
                                <img src="<?= $imagePath ?>" alt="Car" class="car-image">
                                <div class="badge-year"><?= htmlspecialchars($car['year']) ?></div>
                            </div>
                            <div class="car-details">
                                <div class="car-price"><?= number_format($car['price'], 0, ',', ' ') ?> AZN</div>
                                <div class="car-title"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></div>
                                <div class="car-info"><?= htmlspecialchars($car['year']) ?> il</div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; width: 100%; grid-column: 1 / -1; padding: 4rem 0;">
                    <i class="fa-regular fa-heart" style="font-size: 4rem; color: var(--border-color); margin-bottom: 1rem;"></i>
                    <h3>Heç bir elan seçməmisiniz.</h3>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($page === 'admin_login'): ?>
    <?php
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        header("Location: index.php?page=admin_dashboard");
        exit;
    }
    $error = isset($_GET['error']) ? 'İstifadəçi adı və ya şifrə səhvdir.' : '';
    ?>
    <div class="container">
        <div class="form-container" style="max-width: 400px; margin-top: 5rem;">
            <h2 style="text-align: center; margin-bottom: 2rem;">Admin Panel</h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <form action="index.php?action=login" method="POST">
                <div class="form-group"><label>İstifadəçi adı</label><input type="text" name="username" required autofocus></div>
                <div class="form-group"><label>Şifrə</label><input type="password" name="password" required></div>
                <button type="submit" class="btn" style="width: 100%;">Daxil ol</button>
            </form>
        </div>
    </div>

<?php elseif ($page === 'admin_dashboard'): ?>
    <?php
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: index.php?page=admin_login");
        exit;
    }
    $stmt = $pdo->query("SELECT * FROM cars ORDER BY created_at DESC");
    $cars = $stmt->fetchAll();
    ?>
    <div class="container">
        <div class="top-bar">
            <h2>Bütün Elanlar</h2>
            <div>
                <a href="index.php?page=add_car" class="btn">+ Yeni Elan</a>
                <a href="#add-admin" class="btn btn-secondary" style="margin-left: 10px;">+ Yeni Admin Hesabı</a>
            </div>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'deleted'): ?><div class="alert alert-success">Elan uğurla silindi.</div>
            <?php elseif ($_GET['msg'] === 'added'): ?><div class="alert alert-success">Yeni elan uğurla əlavə edildi.</div>
            <?php elseif ($_GET['msg'] === 'admin_added'): ?><div class="alert alert-success">Yeni admin hesabı yaradıldı!</div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <?php if ($_GET['error'] === 'exists'): ?><div class="alert alert-danger">Bu istifadəçi adı artıq mövcuddur.</div>
            <?php elseif ($_GET['error'] === 'empty'): ?><div class="alert alert-danger">Bütün xanaları doldurun.</div>
            <?php endif; ?>
        <?php endif; ?>

        <div style="background: var(--surface-color); border-radius: 16px; border: 1px solid var(--border-color); overflow: auto;">
            <table class="detail-table" style="margin-bottom: 0;">
                <thead>
                    <tr><th style="padding: 1rem;">ID</th><th>Marka / Model</th><th>İl</th><th>Qiymət</th><th>Baxış</th><th>Tarix</th><th style="text-align: right; padding-right: 1rem;">Əməliyyat</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cars as $car): ?>
                        <tr>
                            <td style="padding: 1rem;"><?= $car['id'] ?></td>
                            <td><strong><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></strong></td>
                            <td><?= $car['year'] ?></td>
                            <td style="color: var(--primary-color); font-weight: bold;"><?= number_format($car['price'], 0, ',', ' ') ?> AZN</td>
                            <td><?= $car['views'] ?? 0 ?></td>
                            <td><?= date('d.m.Y', strtotime($car['created_at'])) ?></td>
                            <td style="text-align: right; padding-right: 1rem;">
                                <a href="index.php?page=view&id=<?= $car['id'] ?>" target="_blank" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.9rem;">Bax</a>
                                <a href="index.php?action=delete_car&id=<?= $car['id'] ?>" onclick="return confirm('Silmək istədiyinizə əminsiniz?');" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.9rem; background: #dc3545; margin-left: 5px;">Sil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="add-admin" class="form-container" style="margin-top: 4rem; max-width: 500px; margin-left: 0;">
            <h3 style="margin-bottom: 1.5rem;">Yeni Admin Hesabı Yarat</h3>
            <form method="POST" action="index.php?action=add_admin">
                <div class="form-group"><label>Yeni İstifadəçi adı</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Şifrə</label><input type="password" name="password" required></div>
                <button type="submit" class="btn" style="width: 100%;">Hesab Yarat</button>
            </form>
        </div>
    </div>

<?php elseif ($page === 'add_car'): ?>
    <?php
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: index.php?page=admin_login");
        exit;
    }
    ?>
    <div class="container">
        <div class="top-bar">
            <h2>Yeni Maşın Elanı</h2>
            <a href="index.php?page=admin_dashboard" class="btn btn-secondary">Geri Qayıt</a>
        </div>
        <?php if (isset($_GET['error'])): ?><div class="alert alert-danger">Xəta baş verdi. Bütün xanaları doldurun.</div><?php endif; ?>
        <div class="form-container">
            <form action="index.php?action=add_car" method="POST" enctype="multipart/form-data">
                <div class="form-group"><label>Marka *</label><input type="text" name="brand" required></div>
                <div class="form-group"><label>Model *</label><input type="text" name="model" required></div>
                <div class="form-group"><label>İl *</label><input type="number" name="year" required min="1900" max="<?= date('Y') ?>"></div>
                <div class="form-group"><label>Qiymət (AZN) *</label><input type="number" name="price" required min="0" step="0.01"></div>
                <div class="form-group"><label>Əlavə Məlumat</label><textarea name="description"></textarea></div>
                <div class="form-group"><label>Şəkil Seçin</label><input type="file" name="image" accept="image/jpeg, image/png, image/webp"></div>
                <button type="submit" class="btn" style="width: 100%;">Elanı Yerləşdir</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const themeToggleBtns = document.querySelectorAll('.theme-toggle-btn');
    const currentTheme = localStorage.getItem('theme');
    
    if (currentTheme === 'light') {
        document.body.classList.add('light-mode');
        themeToggleBtns.forEach(btn => btn.innerHTML = '<i class="fa-solid fa-sun"></i>');
    }

    themeToggleBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            document.body.classList.toggle('light-mode');
            let theme = 'dark';
            if (document.body.classList.contains('light-mode')) {
                theme = 'light';
                themeToggleBtns.forEach(b => b.innerHTML = '<i class="fa-solid fa-sun"></i>');
            } else {
                themeToggleBtns.forEach(b => b.innerHTML = '<i class="fa-solid fa-moon"></i>');
            }
            localStorage.setItem('theme', theme);
        });
    });
});
</script>
</body>
</html>
