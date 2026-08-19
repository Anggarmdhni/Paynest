<?php
require '../koneksi.php';
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email tidak valid.";
    } else {
        // Cek email
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 0) {
            $error = "Email tidak ditemukan!";
        } else {
            // Email ditemukan, redirect untuk reset password
            header("Location: reset_password.php?email=" . urlencode($email));
            exit();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lupa Password - PayNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
        font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
      }
      .forget-container {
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
<div class="forget-container">
    <div class="logo-container">
      <img src="../assets/paynest-logo.png" alt="PayNest Logo">
      <h2 class="mt-2 mb-0" style="color:#3f5bea;font-weight:700;letter-spacing:-1px;">PayNest</h2>
      <div class="mb-2" style="font-size:1rem;color:#8187a0;">Lupa Password</div>
    </div>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>
    <form method="POST" autocomplete="off">
        <div class="mb-3">
            <label for="email" class="form-label">Masukkan Email Anda</label>
            <input type="email" class="form-control" id="email" name="email" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">Lanjutkan</button>
    </form>
    <div class="back-login">
        <a href="login.php" style="color:#3f5bea;font-weight:500;">Kembali ke Login</a>
    </div>
</div>
</body>
</html>