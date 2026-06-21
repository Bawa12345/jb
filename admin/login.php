<?php
session_start();
require_once '../includes/db.php';

if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$user]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($pass, $admin['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: index.php');
        exit;
    } else {
        $error = "Invalid credentials!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | Concrete Workshop</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f8f9fa; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-card { background: white; padding: 40px; border-radius: 20px; box-shadow: var(--shadow); width: 100%; max-width: 400px; }
    </style>
</head>
<body>
    <div class="login-card">
        <div style="text-align: center; margin-bottom: 30px;">
            <img src="../assets/images/logo.png" alt="Logo" style="height: 60px;">
            <h2 style="margin-top: 10px;">Admin Access</h2>
        </div>
        
        <?php if (isset($error)): ?>
            <div style="background: #fff5f5; color: #ff4757; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center;"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Username</label>
                <input type="text" name="username" required class="btn" style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
            </div>
            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 5px;">Password</label>
                <input type="password" name="password" required class="btn" style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
            </div>
            <button type="submit" name="login" class="btn btn-primary" style="width: 100%; padding: 12px;">Login to Dashboard</button>
        </form>
        <p style="text-align: center; margin-top: 20px; font-size: 0.8rem; color: #999;">Demo: admin / admin123</p>
    </div>
</body>
</html>
