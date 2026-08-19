<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

$user = $_SESSION['user'];
$user_id = $user['id'];

$errors = [];
$success = false;

// Ambil data user terbaru dari database (untuk menghindari data session kadaluarsa)
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$dbUser = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');

    // Validasi
    if ($first_name === '') $errors[] = "Nama depan wajib diisi.";
    if ($last_name === '') $errors[] = "Nama belakang wajib diisi.";

    // Cek upload foto baru
    $photo_path = $dbUser['profile_photo'];

    // Hapus foto profil jika user klik tombol hapus
    if (isset($_POST['delete_photo']) && $_POST['delete_photo'] == '1') {
        if (!empty($dbUser['profile_photo']) && file_exists("../" . $dbUser['profile_photo']) && $dbUser['profile_photo'] !== "assets/default.jpg") {
            unlink("../" . $dbUser['profile_photo']);
        }
        $photo_path = ""; // kosongkan path (akan fallback ke default)
    }

    // Jika upload foto baru
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['profile_photo']['type'], $allowed_types)) {
            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $target_dir = "../uploads/profiles/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $photo_path_new = 'uploads/profiles/' . uniqid('photo_') . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], "../" . $photo_path_new)) {
                // Hapus foto lama jika ada dan bukan default
                if (!empty($dbUser['profile_photo']) && file_exists("../" . $dbUser['profile_photo']) && $dbUser['profile_photo'] !== "assets/default.jpg") {
                    unlink("../" . $dbUser['profile_photo']);
                }
                $photo_path = $photo_path_new;
            } else {
                $errors[] = "Gagal upload foto baru.";
            }
        } else {
            $errors[] = "Foto profil harus berupa JPG atau PNG.";
        }
    }

    // Update ke database jika tidak ada error
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, profile_photo=? WHERE id=?");
        $stmt->bind_param("sssi", $first_name, $last_name, $photo_path, $user_id);
        if ($stmt->execute()) {
            // Update session user
            $stmt->close();
            $getUser = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $getUser->bind_param("i", $user_id);
            $getUser->execute();
            $result = $getUser->get_result();
            $userRow = $result->fetch_assoc();
            unset($userRow['password']);
            $_SESSION['user'] = $userRow;
            $getUser->close();
            $success = true;
            // Perbarui variabel $user dan $dbUser
            $user = $userRow;
            $dbUser = $userRow;
        } else {
            $errors[] = "Gagal update profil.";
        }
    }
}

// Path foto untuk preview (fallback ke default jika kosong atau file tidak ada)
$profileImg = (!empty($dbUser['profile_photo']) && file_exists("../" . $dbUser['profile_photo']))
    ? "../" . $dbUser['profile_photo']
    : "../assets/default.jpg";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Profil - PayNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
        font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
      }
      .edit-container {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 4px 32px rgba(63,91,234,0.08);
        max-width: 440px;
        margin: 50px auto;
        padding: 2.5rem 2rem 2rem 2rem;
      }
      .logo-container {
        text-align: center;
        margin-bottom: 24px;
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
      .btn-danger {
        border-radius: 8px;
        font-weight: bold;
      }
      .profile-photo-preview {
        display: block;
        margin: 0 auto 14px auto;
        width: 74px;
        height: 74px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid #3f5bea44;
        background: #f6f7fa;
      }
      .back-link {
        text-align: center;
        margin-top: 1.1rem;
      }
      .btn-delete-photo {
        display: inline-block;
        margin-top: 8px;
        margin-bottom: 8px;
      }
    </style>
</head>
<body>
<div class="edit-container">
    <div class="logo-container">
      <img src="../assets/paynest-logo.png" alt="PayNest Logo">
      <h2 class="mt-2 mb-0" style="color:#3f5bea;font-weight:700;letter-spacing:-1px;">PayNest</h2>
      <div class="mb-2" style="font-size:1rem;color:#8187a0;">Edit Profil</div>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">Profil berhasil diperbarui.</div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $err) echo "<div>$err</div>"; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off" id="editProfileForm">
        <div class="mb-3 text-center">
            <img src="<?= htmlspecialchars($profileImg) ?>" alt="Foto Profil" class="profile-photo-preview" id="previewImg">
        </div>
        <div class="mb-3 text-center">
        <?php if (!empty($dbUser['profile_photo']) && file_exists("../" . $dbUser['profile_photo'])): ?>
            <button type="button" class="btn btn-danger btn-delete-photo btn-sm" data-bs-toggle="modal" data-bs-target="#deletePhotoModal">Hapus Foto Profil</button>
        <?php endif; ?>
        </div>
        <input type="hidden" name="delete_photo" id="delete_photo" value="0">
        <div class="mb-3">
            <label for="profile_photo" class="form-label">Foto Profil (jpg/png, opsional)</label>
            <input class="form-control" type="file" id="profile_photo" name="profile_photo" accept="image/png, image/jpeg, image/jpg" onchange="previewPhoto(event)">
        </div>
        <div class="mb-3">
            <label for="first_name" class="form-label">Nama Depan</label>
            <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($dbUser['first_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="last_name" class="form-label">Nama Belakang</label>
            <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($dbUser['last_name']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 mb-2">Simpan Perubahan</button>
    </form>
    <div class="back-link">
        <a href="../dashboard.php" style="color:#3f5bea;font-weight:500;">Kembali ke Dashboard</a>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Foto -->
<div class="modal fade" id="deletePhotoModal" tabindex="-1" aria-labelledby="deletePhotoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deletePhotoModalLabel">Konfirmasi Hapus Foto Profil</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-center">
        <p>Yakin ingin menghapus foto profil? Foto profil akan diganti gambar default.</p>
        <img src="<?= htmlspecialchars($profileImg) ?>" alt="Foto Profil" class="profile-photo-preview mb-2">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeletePhotoBtn">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function previewPhoto(event) {
    const input = event.target;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').setAttribute('src', e.target.result);
        }
        reader.readAsDataURL(input.files[0]);
    }
}

document.getElementById('confirmDeletePhotoBtn')?.addEventListener('click', function() {
    document.getElementById('delete_photo').value = '1';
    document.getElementById('editProfileForm').submit();
});
</script>
</body>
</html>