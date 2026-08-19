<?php
require '../koneksi.php';
$error = '';
$success = false;

$email = $_GET['email'] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Link tidak valid.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    if (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else if ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hash, $email);
        if ($stmt->execute()) {
            $success = true;
        } else {
            $error = "Gagal reset password. Silakan coba lagi.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - PayNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
        font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
      }
      .reset-container {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 4px 32px rgba(63,91,234,0.08);
        max-width: 400px;
        margin: 60px auto;
        padding: 2.5rem 2rem 1.5rem 2rem;
      }
      .logo-container {
        text-align: center;
        margin-bottom: 25px;
      }
      .logo-container img {
        width: 60px;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      }
      .form-label {
        font-weight: 500;
        color: #3f5bea;
      }
      .form-control:focus {
        border-color: #3f5bea;
        box-shadow: 0 0 0 2px rgba(63,91,234,0.13);
      }
      .btn-primary {
        background: #3f5bea;
        border-color: #3f5bea;
        font-weight: bold;
        border-radius: 8px;
      }
      .btn-primary:hover {
        background: #3551b9;
        border-color: #3551b9;
      }
      .back-login {
        text-align: center;
        margin-top: 1.1rem;
      }
    </style>
</head>
<body>
<div class="reset-container">
    <div class="logo-container">
      <img src="../assets/paynest-logo.png" alt="PayNest Logo">
      <h2 class="mt-2 mb-0" style="color:#3f5bea;font-weight:700;letter-spacing:-1px;">PayNest</h2>
      <div class="mb-2" style="font-size:1rem;color:#8187a0;">Reset Password</div>
    </div>
    <?php if ($success): ?>
      <div class="alert alert-success">Password berhasil direset. <a href="login.php" style="color:#3f5bea;font-weight:500;">Login sekarang</a></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <?php if (!$success): ?>
    <form method="POST" autocomplete="off">
        <div class="mb-3">
            <label for="password" class="form-label">Password Baru</label>
            <input type="password" class="form-control" id="password" name="password" required minlength="6">
        </div>
        <div class="mb-3">
            <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
        </div>
        <button type="submit" class="btn btn-primary w-100">Reset Password</button>
    </form>
    <?php endif; ?>
    <div class="back-login">
        <a href="login.php" style="color:#3f5bea;font-weight:500;">Kembali ke Login</a>
    </div>
</div>
</body>
</html>