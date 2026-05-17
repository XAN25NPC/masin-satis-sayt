<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Elan Əlavə Et - XAN.az</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="admin_dashboard.php">XAN.az <span>Admin</span></a></h1>
            <div style="display: flex; gap: 1rem; align-items: center;">
                <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
                <a href="admin_logout.php" class="btn btn-secondary">Çıxış et</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="top-bar">
            <h2>Yeni Maşın Elanı</h2>
            <a href="admin_dashboard.php" class="btn btn-secondary">Geri Qayıt</a>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form action="process_add.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="brand">Marka *</label>
                    <input type="text" id="brand" name="brand" required placeholder="Məs: BMW">
                </div>

                <div class="form-group">
                    <label for="model">Model *</label>
                    <input type="text" id="model" name="model" required placeholder="Məs: X5">
                </div>

                <div class="form-group">
                    <label for="year">İl *</label>
                    <input type="number" id="year" name="year" required min="1900" max="<?= date('Y') ?>" placeholder="Məs: 2018">
                </div>

                <div class="form-group">
                    <label for="price">Qiymət (AZN) *</label>
                    <input type="number" id="price" name="price" required min="0" step="0.01" placeholder="Məs: 45000">
                </div>

                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label for="engine">Mühərrik</label>
                        <input type="text" id="engine" name="engine" placeholder="Məs: 2.0 L">
                    </div>
                    <div>
                        <label for="fuel_type">Yanacaq Növü</label>
                        <select id="fuel_type" name="fuel_type" style="width: 100%; padding: 1rem; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                            <option value="">Seçin</option>
                            <option value="Benzin">Benzin</option>
                            <option value="Dizel">Dizel</option>
                            <option value="Hibrid">Hibrid</option>
                            <option value="Elektro">Elektro</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label for="gearbox">Sürətlər Qutusu</label>
                        <select id="gearbox" name="gearbox" style="width: 100%; padding: 1rem; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                            <option value="">Seçin</option>
                            <option value="Avtomat">Avtomat</option>
                            <option value="Mexanika">Mexanika</option>
                            <option value="Robot">Robot</option>
                        </select>
                    </div>
                    <div>
                        <label for="mileage">Yürüş (km)</label>
                        <input type="number" id="mileage" name="mileage" min="0" placeholder="Məs: 150000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="seller_phone">Əlaqə nömrəsi</label>
                    <input type="text" id="seller_phone" name="seller_phone" placeholder="Məs: 050 123 45 67">
                </div>

                <div class="form-group">
                    <label for="description">Əlavə Məlumat</label>
                    <textarea id="description" name="description" placeholder="Maşın haqqında məlumat yazın..."></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Şəkil Seçin</label>
                    <input type="file" id="images" name="images[]" multiple accept="image/jpeg, image/png, image/webp">
                </div>

                <button type="submit" class="btn" style="width: 100%;">Elanı Yerləşdir</button>
            </form>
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
