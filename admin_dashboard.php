<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM cars ORDER BY created_at DESC");
$cars = $stmt->fetchAll();

$totalCars = count($cars);
$stmtViews = $pdo->query("SELECT SUM(views) FROM cars");
$totalViews = $stmtViews->fetchColumn() ?: 0;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_admin') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Bütün sahələri doldurun.";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = :username");
        $stmt->execute([':username' => $username]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Bu istifadəçi adı artıq mövcuddur.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (:username, :password)");
            if ($stmt->execute([':username' => $username, ':password' => $hashed])) {
                $success = "Yeni admin hesabı uğurla yaradıldı!";
            } else {
                $error = "Səhv baş verdi, təkrar yoxlayın.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - XAN.az</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="index.php">XAN.az <span>Admin</span></a></h1>
            <div style="display: flex; gap: 1rem; align-items: center;">
                <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
                <a href="admin_logout.php" class="btn btn-secondary">Çıxış et</a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="top-bar">
            <h2>Bütün Elanlar</h2>
            <div>
                <a href="add_car.php" class="btn">+ Yeni Elan</a>
                <a href="#add-admin" class="btn btn-secondary" style="margin-left: 10px;">+ Yeni Admin Hesabı</a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
            <div style="background: var(--surface-color); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); text-align: center;">
                <h3 style="color: var(--text-secondary); font-size: 1rem; margin-bottom: 0.5rem;">Cəmi Elan</h3>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--primary-color);"><?= $totalCars ?></div>
            </div>
            <div style="background: var(--surface-color); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--border-color); text-align: center;">
                <h3 style="color: var(--text-secondary); font-size: 1rem; margin-bottom: 0.5rem;">Ümumi Baxış</h3>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--primary-color);"><?= $totalViews ?></div>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success">Elan uğurla silindi.</div>
            <?php elseif ($_GET['msg'] === 'added'): ?>
                <div class="alert alert-success">Yeni elan uğurla əlavə edildi.</div>
            <?php endif; ?>
        <?php endif; ?>

        <div style="background: var(--surface-color); border-radius: 16px; border: 1px solid var(--border-color); overflow: auto;">
            <table class="detail-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="padding: 1rem;">ID</th>
                        <th>Marka / Model</th>
                        <th>İl</th>
                        <th>Qiymət</th>
                        <th>Tarix</th>
                        <th style="text-align: right; padding-right: 1rem;">Əməliyyat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cars as $car): ?>
                        <tr>
                            <td style="padding: 1rem;"><?= $car['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></strong>
                            </td>
                            <td><?= $car['year'] ?></td>
                            <td style="color: var(--primary-color); font-weight: bold;">
                                <?= number_format($car['price'], 0, ',', ' ') ?> AZN
                            </td>
                            <td><?= date('d.m.Y', strtotime($car['created_at'])) ?></td>
                            <td style="text-align: right; padding-right: 1rem;">
                                <a href="view.php?id=<?= $car['id'] ?>" target="_blank" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.9rem; margin-right: 0.5rem;">Bax</a>
                                <a href="admin_delete.php?id=<?= $car['id'] ?>" onclick="return confirm('Bu elanı silmək istədiyinizə əminsiniz?');" class="btn" style="padding: 0.4rem 0.8rem; font-size: 0.9rem; background: #dc3545;">Sil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="add-admin" class="form-container" style="margin-top: 4rem; max-width: 500px; margin-left: 0;">
            <h3 style="margin-bottom: 1.5rem;">Yeni Admin Hesabı Yarat</h3>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="admin_dashboard.php#add-admin">
                <input type="hidden" name="action" value="add_admin">
                <div class="form-group">
                    <label>Yeni İstifadəçi adı</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Şifrə</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn" style="width: 100%;">Hesab Yarat</button>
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
