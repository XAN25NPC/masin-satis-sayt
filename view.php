<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = :id");
$stmt->execute([':id' => $id]);
$car = $stmt->fetch();

if (!$car) {
    header("Location: index.php");
    exit;
}

// Qalereya şəkilləri
$stmtImg = $pdo->prepare("SELECT image_path FROM car_images WHERE car_id = :id");
$stmtImg->execute([':id' => $id]);
$gallery = $stmtImg->fetchAll();

$img = $car['image'];
if (empty($img) || $img == 'default.png') {
    $brand_clean = urlencode(strtolower(str_replace(' ', '', $car['brand'])));
    $mainImagePath = "https://loremflickr.com/800/600/{$brand_clean},car/all";
} elseif (filter_var($img, FILTER_VALIDATE_URL)) {
    $mainImagePath = $img;
} else {
    $mainImagePath = 'uploads/' . htmlspecialchars($img);
}

// Oxşar elanlar
$stmtSim = $pdo->prepare("SELECT * FROM cars WHERE brand = :brand AND id != :id ORDER BY created_at DESC LIMIT 4");
$stmtSim->execute([':brand' => $car['brand'], ':id' => $id]);
$similarCars = $stmtSim->fetchAll();

$favorites = isset($_COOKIE['favorites']) ? json_decode($_COOKIE['favorites'], true) : [];
if (!is_array($favorites)) $favorites = [];
$isFav = in_array($car['id'], $favorites);
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?> - XAN.az</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="index.php">XAN.az</a></h1>
            <nav style="display: flex; gap: 1rem; align-items: center;">
                <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
                <a href="favorites.php" style="font-size: 1.2rem; font-weight: bold; display: flex; align-items: center; gap: 5px;"><i class="fa-solid fa-heart" style="color: var(--primary-color);"></i> Seçilmişlər</a>
                <a href="admin_login.php" style="font-size: 1.2rem; font-weight: bold;"><i class="fa-solid fa-lock"></i></a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="top-bar">
            <h2>Elan Detalları</h2>
            <a href="index.php" class="btn btn-secondary">Geri Qayıt</a>
        </div>

        <div class="car-detail-container" style="position: relative;">
            <div class="favorite-btn <?= $isFav ? 'active' : '' ?>" style="top: 20px; right: 20px; font-size: 2rem; z-index: 10;">
                <a href="toggle_favorite.php?id=<?= $car['id'] ?>">
                    <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </a>
            </div>
            <div class="car-detail-image" style="display: flex; flex-direction: column; gap: 10px;">
                <img id="main-image" src="<?= $mainImagePath ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>">
                <?php if(count($gallery) > 0): ?>
                <div style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 5px;">
                    <img src="<?= $mainImagePath ?>" class="gallery-thumb" style="width: 80px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid var(--primary-color);" onclick="document.getElementById('main-image').src=this.src; document.querySelectorAll('.gallery-thumb').forEach(el=>el.style.borderColor='transparent'); this.style.borderColor='var(--primary-color)';">
                    <?php foreach($gallery as $g): ?>
                        <img src="uploads/<?= htmlspecialchars($g['image_path']) ?>" class="gallery-thumb" style="width: 80px; height: 60px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid transparent;" onclick="document.getElementById('main-image').src=this.src; document.querySelectorAll('.gallery-thumb').forEach(el=>el.style.borderColor='transparent'); this.style.borderColor='var(--primary-color)';">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="car-detail-info">
                <h1 class="detail-title"><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h1>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <div class="detail-price" id="display-price" data-azn="<?= $car['price'] ?>">
                        <?= number_format($car['price'], 0, ',', ' ') ?> AZN
                    </div>
                    <div style="display: flex; gap: 5px; background: var(--surface-color); padding: 5px; border-radius: 8px; border: 1px solid var(--border-color);">
                        <button onclick="convertCurrency('AZN')" style="padding: 5px 10px; border-radius: 4px; border: none; background: var(--primary-color); color: white; cursor: pointer; font-weight: bold;">AZN</button>
                        <button onclick="convertCurrency('USD')" style="padding: 5px 10px; border-radius: 4px; border: none; background: transparent; color: var(--text-primary); cursor: pointer; font-weight: bold;">USD</button>
                        <button onclick="convertCurrency('EUR')" style="padding: 5px 10px; border-radius: 4px; border: none; background: transparent; color: var(--text-primary); cursor: pointer; font-weight: bold;">EUR</button>
                    </div>
                </div>
                
                <table class="detail-table">
                    <tr><th>Marka</th><td><?= htmlspecialchars($car['brand']) ?></td></tr>
                    <tr><th>Model</th><td><?= htmlspecialchars($car['model']) ?></td></tr>
                    <tr><th>Buraxılış ili</th><td><?= htmlspecialchars($car['year']) ?></td></tr>
                    <?php if(!empty($car['engine'])): ?><tr><th>Mühərrik</th><td><?= htmlspecialchars($car['engine']) ?></td></tr><?php endif; ?>
                    <?php if(!empty($car['fuel_type'])): ?><tr><th>Yanacaq növü</th><td><?= htmlspecialchars($car['fuel_type']) ?></td></tr><?php endif; ?>
                    <?php if(!empty($car['gearbox'])): ?><tr><th>Sürətlər Qutusu</th><td><?= htmlspecialchars($car['gearbox']) ?></td></tr><?php endif; ?>
                    <?php if($car['mileage'] > 0): ?><tr><th>Yürüş</th><td><?= number_format($car['mileage'], 0, ',', ' ') ?> km</td></tr><?php endif; ?>
                    <tr><th>Tarix</th><td><?= date('d.m.Y H:i', strtotime($car['created_at'])) ?></td></tr>
                </table>

                <div class="detail-description">
                    <h3>Əlavə Məlumat</h3>
                    <p><?= nl2br(htmlspecialchars($car['description'] ?: 'Məlumat yoxdur.')) ?></p>
                </div>
                
                <div class="seller-info" style="background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71;">
                    <h3>Satıcı ilə əlaqə</h3>
                    <?php 
                    $phone = !empty($car['seller_phone']) ? htmlspecialchars($car['seller_phone']) : '050 000 00 00';
                    $whatsappLink = "https://wa.me/994" . preg_replace('/[^0-9]/', '', substr($phone, 1));
                    ?>
                    <p style="font-size: 1.5rem; font-weight: bold; margin-bottom: 1rem;"><?= $phone ?></p>
                    <a href="<?= $whatsappLink ?>" target="_blank" class="btn" style="background: #25D366; color: white; border: none; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px;">
                        <i class="fa-brands fa-whatsapp" style="font-size: 1.5rem;"></i> WhatsApp-la Yaz
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if(count($similarCars) > 0): ?>
    <div class="container" style="margin-top: 4rem;">
        <h2 style="margin-bottom: 2rem;">Buna oxşar elanlar</h2>
        <div class="car-grid">
            <?php foreach($similarCars as $simCar): ?>
                <div class="car-card">
                    <a href="view.php?id=<?= $simCar['id'] ?>" style="text-decoration: none; color: inherit; display: block; height: 100%;">
                        <?php 
                        $sImg = $simCar['image'];
                        if (empty($sImg) || $sImg == 'default.png') {
                            $brand_c = urlencode(strtolower(str_replace(' ', '', $simCar['brand'])));
                            $sImagePath = "https://loremflickr.com/400/300/{$brand_c},car/all";
                        } elseif (filter_var($sImg, FILTER_VALIDATE_URL)) {
                            $sImagePath = $sImg;
                        } else {
                            $sImagePath = 'uploads/' . htmlspecialchars($sImg);
                        }
                        ?>
                        <div class="car-image-wrapper">
                            <img src="<?= $sImagePath ?>" alt="<?= htmlspecialchars($simCar['brand'] . ' ' . $simCar['model']) ?>" class="car-image">
                            <div class="badge-year"><?= htmlspecialchars($simCar['year']) ?></div>
                        </div>
                        <div class="car-details">
                            <div class="car-price"><?= number_format($simCar['price'], 0, ',', ' ') ?> AZN</div>
                            <div class="car-title"><?= htmlspecialchars($simCar['brand'] . ' ' . $simCar['model']) ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

<script>
const rates = { AZN: 1, USD: 0.59, EUR: 0.54 };

function convertCurrency(currency) {
    const priceEl = document.getElementById('display-price');
    const basePrice = parseFloat(priceEl.getAttribute('data-azn'));
    let converted = basePrice * rates[currency];
    
    let symbol = 'AZN';
    if(currency === 'USD') symbol = '$';
    if(currency === 'EUR') symbol = '€';
    
    priceEl.innerText = new Intl.NumberFormat('az-AZ').format(Math.round(converted)) + ' ' + symbol;
    
    // Highlight active button
    const btns = priceEl.nextElementSibling.querySelectorAll('button');
    btns.forEach(b => {
        if(b.innerText === currency) {
            b.style.background = 'var(--primary-color)';
            b.style.color = 'white';
        } else {
            b.style.background = 'transparent';
            b.style.color = 'var(--text-primary)';
        }
    });
}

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
