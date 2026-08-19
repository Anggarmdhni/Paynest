<?php
session_start();
require 'koneksi.php';

// Cek login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$isLogin = true;
$user = $_SESSION['user'];
$activePage = 'kategori';

// Path foto profil aman
$profileImg = "assets/default.jpg";
if ($isLogin && !empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
    $profileImg = $user['profile_photo'];
}

// Fetch kategori
$kategoriQ = $conn->query("SELECT * FROM categories ORDER BY id DESC");
$kategoriList = [];
while ($row = $kategoriQ->fetch_assoc()) $kategoriList[] = $row;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Manajemen Kategori - PayNest<?= $isLogin ? (" (" . htmlspecialchars($user['first_name']) . ")") : " (Guest)" ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
  <link href="css/styles.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(120deg, #edf2f7 0%, #f8fafc 100%);
      font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
    }
    .category-section-title {
      font-size: 2.1rem;
      font-weight: 700;
      color: #3f5bea;
      letter-spacing: 0.3px;
      margin-bottom: 0.8rem;
    }
    .category-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 2.2rem 1.5rem;
      margin-top: 0.5rem;
    }
    .category-card {
      background: #fff;
      border-radius: 20px;
      box-shadow: 0 4px 32px #3f5bea10;
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: box-shadow .19s, transform .13s;
      padding: 1.7rem 1.15rem 1.2rem 1.15rem;
      min-height: 320px;
      border: 1.5px solid #e3e9fc;
      overflow: hidden;
    }
    .category-card:hover {
      box-shadow: 0 12px 36px #3f5bea17, 0 2px 8px #b8bfff22;
      border: 1.5px solid #3f5bea77;
      transform: scale(1.032) translateY(-6px);
    }
    .category-img-circle {
      width: 110px;
      height: 110px;
      border-radius: 50%;
      border: 5px solid #f5faff;
      object-fit: cover;
      background: linear-gradient(120deg, #f4f7ff 80%, #e8eaf9 100%);
      box-shadow: 0 2px 18px #3f5bea1c;
      margin-bottom: 1rem;
      transition: box-shadow .14s;
    }
    .category-name {
      font-size: 1.12rem;
      font-weight: 700;
      color: #3f5bea;
      text-align: center;
      margin-bottom: 8px;
      margin-top: 2px;
      letter-spacing: .09px;
    }
    .category-desc {
      font-size: 1.025rem;
      color: #5b5e77;
      text-align: center;
      min-height: 40px;
      margin-bottom: 18px;
      margin-top: 3px;
    }
    .action-btns {
      display: flex;
      justify-content: center;
      gap: 11px;
      margin-top: 10px;
    }
    .add-btn {
      font-weight: 500;
      border-radius: 10px;
      box-shadow: 0 2px 8px #3f5bea11;
      padding: 6px 16px;
      font-size: 1.08rem;
      letter-spacing: .04rem;
    }
    .btn-action {
      border-radius: 9px;
      font-size: 18px;
      padding: 3px 18px;
      box-shadow: 0 2px 12px #3f5bea06;
      border: none;
    }
    .btn-action.btn-warning { background: #fcb900; color: #fff; }
    .btn-action.btn-warning:hover { background: #e7a200; }
    .btn-action.btn-danger { background: #d12e47; color: #fff; }
    .btn-action.btn-danger:hover { background: #b81d38; }
    .file-input-preview {
      width: 85px;
      height: 85px;
      object-fit: cover;
      border-radius: 50%;
      border: 3px solid #d4d7ed;
      margin-bottom: 12px;
      background: #f5f8fc;
      display: block;
      margin-left: auto;
      margin-right: auto;
    }
    @media (max-width: 991px) {
      .category-grid { gap: 1.5rem 1rem; }
      .category-card { min-height: 240px; padding: 1.2rem 0.7rem 1rem 0.7rem; }
      .category-img-circle { width: 80px; height: 80px; }
      .file-input-preview { width: 60px; height: 60px; }
    }
    /* Sidebar/Menu style sama seperti dashboard */
    .sb-sidenav {
      background: linear-gradient(135deg, #23272b 80%, #3a3f47 100%);
    }
    .sb-sidenav .nav-link.disabled {
      opacity: 0.6;
      cursor: not-allowed;
      background: rgba(255,255,255,0.02);
      border-radius: 6px;
      margin: 2px 0;
      font-weight: 500;
    }
    .sb-sidenav .nav-link.active {
      background: #3f5bea !important;
      color: #fff !important;
      font-weight: 600;
      box-shadow: 0 2px 8px rgba(63,91,234,0.08);
    }
    .sb-sidenav-menu-heading {
      color: #b0b8c1 !important;
      margin-top: 18px;
      font-size: 1rem;
      font-weight: 600;
    }
    .navbar-brand-logo {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .navbar-brand-logo img {
      height: 38px;
      width: 38px;
      object-fit: contain;
      border-radius: 8px;
      background: #fff;
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
      padding: 2px;
    }
    .navbar-profile-img {
      width: 36px;
      height: 36px;
      object-fit: cover;
      border-radius: 50%;
      background: #eee;
      margin-right: 10px;
      border: 2px solid #3f5bea44;
    }
    .btn-custom {
      border-radius: 8px;
      font-weight: 500;
      margin-left: 8px;
      min-width: 90px;
      transition: background 0.18s;
    }
    .btn-custom.btn-outline-light {
      color: #fff;
      border-color: #fff;
    }
    .btn-custom.btn-outline-light:hover, .btn-custom.btn-outline-light:focus {
      background: #fff;
      color: #3f5bea;
      border-color: #fff;
    }
    .btn-custom.btn-outline-primary {
      color: #3f5bea;
      border-color: #3f5bea;
    }
    .btn-custom.btn-outline-primary:hover, .btn-custom.btn-outline-primary:focus {
      background: #3f5bea;
      color: #fff;
      border-color: #3f5bea;
    }
  </style>
</head>
<body class="sb-nav-fixed">

  <!-- Navbar -->
  <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark shadow-sm">
    <a class="navbar-brand ps-3 navbar-brand-logo" href="fiturunggulan.php">
      <img src="assets/paynest-logo.png" alt="PayNest Logo" id="paynestLogo" />
      PayNest
    </a>
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle">
      <i class="fas fa-bars"></i>
    </button>
    <ul class="navbar-nav ms-auto me-3 me-lg-4">
      <?php if(!$isLogin): ?>
      <li class="nav-item d-flex align-items-center">
        <a class="btn btn-custom btn-outline-light me-2" href="login.php">Login</a>
        <a class="btn btn-custom btn-outline-primary" href="register.php">Register</a>
      </li>
      <?php else: ?>
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
          <img src="<?= htmlspecialchars($profileImg) ?>" alt="Foto Profil" class="navbar-profile-img" />
          <span><?= htmlspecialchars($user['first_name']) . ' ' . htmlspecialchars($user['last_name']) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
          <li><a class="dropdown-item" href="profileedit/profile-edit.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="logout/logout.php" style="display:inline;">
              <button type="submit" class="dropdown-item"><i class="fas fa-sign-out-alt me-2"></i>Logout</button>
            </form>
          </li>
        </ul>
      </li>
      <?php endif; ?>
    </ul>
  </nav>
        
  <div id="layoutSidenav">
    <!-- Sidebar -->
    <div id="layoutSidenav_nav">
      <nav class="sb-sidenav accordion sb-sidenav-dark shadow-sm" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
          <div class="nav">
            <a class="nav-link<?= $activePage=='dashboard' ? ' active' : '' ?><?=!$isLogin?' need-login disabled':''?>" href="dashboard.php">
              <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
              Dashboard
            </a>
            <div class="sb-sidenav-menu-heading">Fitur</div>
            <a class="nav-link<?= $activePage=='produk' ? ' active' : '' ?><?=!$isLogin?' need-login disabled':''?>" href="managementproduct.php">
              <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
              Manajemen Produk
            </a>
            <a class="nav-link<?= $activePage=='kategori' ? ' active' : '' ?><?=!$isLogin?' need-login disabled':''?>" href="managementcategory.php">
              <div class="sb-nav-link-icon"><i class="fas fa-tags"></i></div>
              Kategori Produk
            </a>
            <a class="nav-link<?= $activePage=='transaksi' ? ' active' : '' ?><?=!$isLogin?' need-login disabled':''?>" href="transactionpayment.php">
              <div class="sb-nav-link-icon"><i class="fas fa-credit-card"></i></div>
              Transaksi Pembayaran
            </a>
            <a class="nav-link<?= $activePage=='laporan' ? ' active' : '' ?><?=!$isLogin?' need-login disabled':''?>" href="report.php">
              <div class="sb-nav-link-icon"><i class="fas fa-chart-line"></i></div>
              Laporan Penjualan
            </a>
          </div>
        </div>
      </nav>
    </div>

    <!-- Content -->
    <div id="layoutSidenav_content">
      <main>
        <div class="container-fluid px-4 py-3">
          <div class="d-flex align-items-center mb-3">
            <span class="category-section-title me-auto">Kategori Produk</span>
            <button class="btn btn-primary add-btn" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
              <i class="fas fa-plus me-1"></i>Tambah Kategori
            </button>
          </div>
          <div class="category-grid">
            <?php foreach ($kategoriList as $kat): 
              $img = (!empty($kat['image']) && file_exists($kat['image'])) ? $kat['image'] : 'assets/default-category.jpeg';
            ?>
            <div class="category-card">
              <img src="<?=htmlspecialchars($img)?>" class="category-img-circle" alt="Gambar Kategori">
              <div class="category-name"><?=htmlspecialchars($kat['name'])?></div>
              <div class="category-desc"><?=htmlspecialchars($kat['description'])?></div>
              <div class="action-btns">
                <button class="btn btn-warning btn-action" data-bs-toggle="modal" data-bs-target="#modalEditKategori<?=$kat['id']?>" title="Edit"><i class="fas fa-edit"></i></button>
                <a href="deletecategory.php?id=<?=$kat['id']?>" class="btn btn-danger btn-action" onclick="return confirm('Hapus kategori ini?');" title="Hapus"><i class="fas fa-trash"></i></a>
              </div>
            </div>
            <!-- Modal Edit Kategori per kategori -->
            <div class="modal fade" id="modalEditKategori<?=$kat['id']?>" tabindex="-1" aria-labelledby="editKategoriLabel<?=$kat['id']?>" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post" action="editcategory.php" enctype="multipart/form-data">
                    <div class="modal-header">
                      <h5 class="modal-title" id="editKategoriLabel<?=$kat['id']?>">Edit Kategori</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="id" value="<?=$kat['id']?>">
                      <div class="mb-2 text-center">
                        <img src="<?=htmlspecialchars($img)?>" class="file-input-preview" id="editPreviewImg<?=$kat['id']?>">
                      </div>
                      <div class="mb-3">
                        <label class="form-label">Gambar Kategori</label>
                        <input type="file" class="form-control" name="image" accept="image/png,image/jpeg,image/jpg" onchange="previewEditImg(event, <?=$kat['id']?>)">
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" class="form-control" name="name" value="<?=htmlspecialchars($kat['name'])?>" required>
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description"><?=htmlspecialchars($kat['description'])?></textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </main>
      <!-- Modal Tambah Kategori -->
      <div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="tambahKategoriLabel" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <form method="post" action="addcategory.php" enctype="multipart/form-data">
              <div class="modal-header">
                <h5 class="modal-title" id="tambahKategoriLabel">Tambah Kategori Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
              </div>
              <div class="modal-body">
                <div class="mb-2 text-center">
                  <img src="assets/default-category.jpeg" class="file-input-preview" id="addPreviewImg">
                </div>
                <div class="mb-3">
                  <label class="form-label">Gambar Kategori</label>
                  <input type="file" class="form-control" name="image" accept="image/png,image/jpeg,image/jpg" onchange="previewAddImg(event)">
                </div>
                <div class="mb-2">
                  <label class="form-label">Nama Kategori</label>
                  <input type="text" class="form-control" name="name" required>
                </div>
                <div class="mb-2">
                  <label class="form-label">Deskripsi</label>
                  <textarea class="form-control" name="description"></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
              </div>
            </form>
          </div>
        </div>
      </div>
      <!-- Footer -->
      <footer class="py-4 mt-auto">
        <div class="container-fluid px-4">
          <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">&copy; 2025 PayNest</div>
          </div>  
        </div>
      </footer>
    </div>
  </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>
<script>
function previewAddImg(event) {
    const input = event.target;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('addPreviewImg').setAttribute('src', e.target.result);
        }
        reader.readAsDataURL(input.files[0]);
    }
}
function previewEditImg(event, id) {
    const input = event.target;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('editPreviewImg'+id).setAttribute('src', e.target.result);
        }
        reader.readAsDataURL(input.files[0]);
    }
}
window.addEventListener('load', () => {
  const url = new URL(window.location);
  const params = url.searchParams;
  const msg = params.get('msg');

  if (msg === 'error_has_products') {
    alert("Kategori tidak bisa dihapus karena masih memiliki produk.");
  } else if (msg === 'category_deleted') {
    alert("Kategori berhasil dihapus.");
  }

  if (msg) {
    // Hapus parameter 'msg' dari URL tanpa reload halaman
    params.delete('msg');
    const newUrl = url.origin + url.pathname + (params.toString() ? '?' + params.toString() : '') + url.hash;
    window.history.replaceState({}, '', newUrl);
  }
});

</script>
</body>
</html>