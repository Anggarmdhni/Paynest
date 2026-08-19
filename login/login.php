<?php
session_start();
require '../koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['user'])) {
    header("Location: ../dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Query user
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $userRow = $result->fetch_assoc();

    if ($userRow && password_verify($password, $userRow['password'])) {
        // Simpan data user ke session (tanpa password)
        unset($userRow['password']);
        $_SESSION['user'] = $userRow;
        header("Location: ../dashboard.php");
        exit();
    } else {
        $error = "Email atau password salah.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PayNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
        font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
      }
      .login-container {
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
      .extra-link {
        text-align: center;
        margin-top: 1.1rem;
      }
      .btn-back {
        border-radius: 8px;
        font-weight: 500;
        min-width: 90px;
        margin-bottom: 1.1rem;
      }
    </style>
</head>
<body>
  <div class="login-container">
    <div class="logo-container">
      <img src="../assets/paynest-logo.png" alt="PayNest Logo">
      <h2 class="mt-2 mb-0" style="color:#3f5bea;font-weight:700;letter-spacing:-1px;">PayNest</h2>
      <div class="mb-2" style="font-size:1rem;color:#8187a0;">Masuk ke akun Anda</div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" required autofocus value="<?=htmlspecialchars($_POST['email'] ?? '')?>">
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100 mb-2">Login</button>
      <a href="../index.php" class="btn btn-secondary btn-back w-100">Kembali ke Beranda</a>
    </form>
    <div class="extra-link">
      <div>
        <a href="forget_password.php" style="color:#3f5bea;font-weight:500;">Lupa Password?</a>
      </div>
      Belum punya akun? <a href="../register/register.php" style="color:#3f5bea;font-weight:500;">Daftar</a>
    </div>
  </div>
</body>
</html>