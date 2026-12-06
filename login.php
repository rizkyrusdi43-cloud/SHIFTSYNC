<?php
session_start();

if (!empty($_SESSION['shiftsync_logged_in'])) {
    header('Location: index.php');
    exit;
}

// Akun pengelola (password default: admin123)
$adminUser = 'admin';
$adminPasswordHash = password_hash('admin123', PASSWORD_DEFAULT);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif ($username === $adminUser && password_verify($password, $adminPasswordHash)) {
        session_regenerate_id(true);
        $_SESSION['shiftsync_logged_in'] = true;
        $_SESSION['shiftsync_user'] = $username;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password tidak sesuai.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - ShiftSync</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .login-wrapper {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }
    .login-card {
      width: 100%;
      max-width: 400px;
      background: #fff;
      padding: 28px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    .login-title {
      margin: 0 0 6px;
      font-size: 22px;
      color: #1e3a8a;
    }
    .login-btn {
      width: 100%;
      text-align: center;
      margin-top: 6px;
    }
  </style>
</head>
<body>
  <div class="login-wrapper">
    <div class="login-card">
      <h1 class="login-title">ShiftSync</h1>
      <p class="muted" style="margin-top:0; margin-bottom:18px;">Silakan login untuk mengelola jadwal & data shift.</p>

      <?php if ($error !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg login-btn">Masuk</button>
      </form>
    </div>
  </div>
</body>
</html>