<?php
session_start();
require '../koneksi.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data form
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi dasar
    if ($first_name === '') $errors[] = "Nama depan wajib diisi.";
    if ($last_name === '') $errors[] = "Nama belakang wajib diisi.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email tidak valid.";
    if (!preg_match('/^[0-9]{8,15}$/', $phone)) $errors[] = "Nomor telepon harus 8-15 digit angka.";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter.";
    if ($password !== $confirm_password) $errors[] = "Konfirmasi password tidak sama.";

    // Cek email sudah terdaftar
    if (empty($errors)) {
        $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $cek->bind_param("s", $email);
        $cek->execute();
        $cek->store_result();
        if ($cek->num_rows > 0) {
            $errors[] = "Email sudah terdaftar.";
        }
        $cek->close();
    }

    // Validasi foto profil (opsional)
    $photo_path = '';
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['profile_photo']['type'], $allowed_types)) {
            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $target_dir = "../uploads/profiles/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $photo_path = $target_dir . uniqid('photo_') . '.' . $ext;
            move_uploaded_file($_FILES['profile_photo']['tmp_name'], $photo_path);
        } else {
            $errors[] = "Foto profil harus berupa JPG atau PNG.";
        }
    }

    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, password, profile_photo) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $hash, $photo_path);
        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = "Registrasi gagal. Silakan coba lagi.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - PayNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
        font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
      }
      .register-container {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 4px 32px rgba(63,91,234,0.08);
        max-width: 480px;
        margin: 40px auto;
        padding: 2.5rem 2rem 1.5rem 2rem;
      }
      .logo-container {
        text-align: center;
        margin-bottom: 22px;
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
      .already-account {
        text-align: center;
        margin-top: 1.1rem;
      }
      .btn-back {
        border-radius: 8px;
        font-weight: 500;
        min-width: 90px;
      }
    </style>
</head>
<body>
  <div class="register-container">
    <div class="logo-container">
      <img src="../assets/paynest-logo.png" alt="PayNest Logo">
      <h2 class="mt-2 mb-0" style="color:#3f5bea;font-weight:700;letter-spacing:-1px;">PayNest</h2>
      <div class="mb-2" style="font-size:1rem;color:#8187a0;">Daftar akun baru</div>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">Pendaftaran berhasil! Silakan <a href="../login/login.php">login</a>.</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $err) echo "<div>$err</div>"; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off" novalidate>
      <div class="row mb-3 g-2">
        <div class="col">
          <label for="first_name" class="form-label">Nama Depan</label>
          <input type="text" class="form-control" id="first_name" name="first_name" value="<?=htmlspecialchars($_POST['first_name'] ?? '')?>" required>
        </div>
        <div class="col">
          <label for="last_name" class="form-label">Nama Belakang</label>
          <input type="text" class="form-control" id="last_name" name="last_name" value="<?=htmlspecialchars($_POST['last_name'] ?? '')?>" required>
        </div>
      </div>
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?=htmlspecialchars($_POST['email'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="phone" class="form-label">Nomor Telepon</label>
        <input type="text" class="form-control" id="phone" name="phone" value="<?=htmlspecialchars($_POST['phone'] ?? '')?>" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required minlength="6">
      </div>
      <div class="mb-3">
        <label for="confirm_password" class="form-label">Konfirmasi Password</label>
        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
      </div>
      <div class="mb-3">
        <label for="profile_photo" class="form-label">Foto Profil <small class="text-secondary">(jpg/png, opsional)</small></label>
        <input class="form-control" type="file" id="profile_photo" name="profile_photo" accept="image/png, image/jpeg, image/jpg">
      </div>
      <button type="submit" class="btn btn-primary w-100 mb-2">Daftar</button>
      <a href="../index.php" class="btn btn-secondary btn-back w-100 mb-2">Kembali ke Beranda</a>
    </form>
    <div class="already-account">
      Sudah punya akun? <a href="../login/login.php" style="color:#3f5bea;font-weight:500;">Login</a>
    </div>
  </div>
</body>
</html>