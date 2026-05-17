<?php
require_once 'config.php';

$favorites = isset($_COOKIE['favorites']) ? json_decode($_COOKIE['favorites'], true) : [];
if (!is_array($favorites)) {
    $favorites = [];
}

$cars = [];
if (!empty($favorites)) {
    // Sanitize input to just integers for safety
    $ids = implode(',', array_map('intval', $favorites));
    $stmt = $pdo->query("SELECT * FROM cars WHERE id IN ($ids) ORDER BY FIELD(id, $ids)");
    $cars = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seçilmişlər - XAN.az</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
    <!-- FontAwesome for icons -->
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
            <h2>Seçilmiş Elanlar</h2>
            <a href="index.php" class="btn btn-secondary">Geri Qayıt</a>
        </div>

        <div class="car-grid">
            <?php if (count($cars) > 0): ?>
                <?php foreach ($cars as $car): ?>
                    <div class="car-card">
                        <div class="favorite-btn active">
                            <a href="toggle_favorite.php?id=<?= $car['id'] ?>"><i class="fa-solid fa-heart"></i></a>
                        </div>
                        <a href="view.php?id=<?= $car['id'] ?>" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; height: 100%;">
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
                                <div class="car-info">
                                    <?= htmlspecialchars($car['year']) ?> il
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; width: 100%; grid-column: 1 / -1; padding: 4rem 0;">
                    <i class="fa-regular fa-heart" style="font-size: 4rem; color: var(--border-color); margin-bottom: 1rem;"></i>
                    <h3>Heç bir elan seçməmisiniz.</h3>
                    <p style="color: var(--text-secondary); margin-top: 1rem;">Bəyəndiyiniz maşınları yadda saxlamaq üçün ürək ikonuna klikləyin.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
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
