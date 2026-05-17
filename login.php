<?php
session_start();
require_once 'config.php';

// Əgər artıq daxil olubsa, əsas səhifəyə yönləndir
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Email və şifrəni daxil edin.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: user_dashboard.php");
            exit;
        } else {
            $error = "Email və ya şifrə yanlışdır.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - XAN.az</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container { max-width: 400px; margin: 4rem auto; background: var(--surface-color); padding: 2rem; border-radius: 12px; border: 1px solid var(--border-color); }
        .auth-container h2 { text-align: center; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--text-secondary); }
        .form-group input { width: 100%; padding: 0.8rem; border: 1px solid var(--border-color); border-radius: 8px; background: var(--bg-color); color: var(--text-primary); }
        .btn-auth { width: 100%; padding: 1rem; font-size: 1.1rem; }
        .auth-links { text-align: center; margin-top: 1.5rem; }
        .auth-links a { color: var(--primary-color); text-decoration: none; }
        .auth-links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="index.php">XAN.az</a></h1>
            <nav style="display: flex; gap: 1rem; align-items: center;">
                <button type="button" class="theme-toggle-btn" title="Gündüz/Gecə rejimi"><i class="fa-solid fa-moon"></i></button>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="auth-container">
            <h2>Giriş (İstifadəçi)</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" style="background: rgba(229,9,20,0.1); color: var(--primary-color); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="E-poçt ünvanı">
                </div>
                <div class="form-group">
                    <label>Şifrə</label>
                    <input type="password" name="password" required placeholder="Şifrə">
                </div>
                <button type="submit" class="btn btn-auth">Daxil Ol</button>
            </form>

            <div class="auth-links">
                Hesabınız yoxdur? <a href="register.php">Qeydiyyatdan Keç</a><br><br>
                <a href="admin_login.php" style="color: var(--text-secondary); font-size: 0.9rem;">Admin Girişi</a>
            </div>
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
