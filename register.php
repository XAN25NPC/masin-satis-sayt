<?php
session_start();
require_once 'config.php';

// Əgər artıq daxil olubsa, əsas səhifəyə yönləndir
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "Zəhmət olmasa bütün sahələri doldurun.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Düzgün email ünvanı daxil edin.";
    } else {
        // Email-in mövcud olub-olmamasını yoxlayırıq
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $error = "Bu email ilə artıq qeydiyyatdan keçilib.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash) VALUES (:name, :email, :phone, :password_hash)");
            try {
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':password_hash' => $hash
                ]);
                $success = "Qeydiyyat uğurla tamamlandı! İndi daxil ola bilərsiniz.";
            } catch (Exception $e) {
                $error = "Xəta baş verdi: " . $e->getMessage();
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
    <title>Qeydiyyat - XAN.az</title>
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
            <h2>Qeydiyyat</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" style="background: rgba(229,9,20,0.1); color: var(--primary-color); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success" style="background: rgba(46,204,113,0.1); color: #2ecc71; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label>Ad və Soyad</label>
                    <input type="text" name="name" required placeholder="Adınız">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="E-poçt ünvanı">
                </div>
                <div class="form-group">
                    <label>Nömrə</label>
                    <input type="text" name="phone" required placeholder="050 000 00 00">
                </div>
                <div class="form-group">
                    <label>Şifrə</label>
                    <input type="password" name="password" required placeholder="Şifrə">
                </div>
                <button type="submit" class="btn btn-auth">Qeydiyyatdan Keç</button>
            </form>

            <div class="auth-links">
                Artıq hesabınız var? <a href="login.php">Daxil olun</a>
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
