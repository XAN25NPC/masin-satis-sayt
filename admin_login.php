<?php
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin_dashboard.php");
    exit;
}

$error = '';

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "İstifadəçi adı və ya şifrə səhvdir.";
    }
}
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Giriş - XAN.az</title>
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
        <div class="form-container" style="max-width: 400px; margin-top: 5rem;">
            <h2 style="text-align: center; margin-bottom: 2rem;">Admin Panel</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>İstifadəçi adı</label>
                    <input type="text" name="username" required autofocus>
                </div>
                <div class="form-group">
                    <label>Şifrə</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn" style="width: 100%;">Daxil ol</button>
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
