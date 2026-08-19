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
$activePage = 'produk';

// Notifikasi hapus (pakai GET param)
$notif = '';
if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $notif = '<div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <i class="bi bi-check-circle me-2"></i>Produk berhasil dihapus.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>';
}

// Path foto profil aman
$profileImg = "assets/default.jpg";
if ($isLogin && !empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
    $profileImg = $user['profile_photo'];
}

// Fetch kategori
$kategoriQ = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$kategoriList = [];
while ($row = $kategoriQ->fetch_assoc()) $kategoriList[] = $row;

// Filter kategori
$filterKategori = $_GET['kategori'] ?? '';
$whereKategori = $filterKategori ? "WHERE p.category_id = '".intval($filterKategori)."'" : "";

// Fetch produk (join kategori); produk harus punya kolom image (string: path file)
$produkQ = $conn->query("
    SELECT p.*, c.name AS category_name 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereKategori
    ORDER BY p.id DESC
");
$produkList = [];
while ($row = $produkQ->fetch_assoc()) $produkList[] = $row;

// Path image default produk
$defaultProductImg = "assets/default-product.jpg";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Manajemen Produk - PayNest<?= $isLogin ? (" (" . htmlspecialchars($user['first_name']) . ")") : " (Guest)" ?></title>
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <!-- Font Awesome (for old icons if needed) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
  <link href="css/styles.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(120deg, #e0e7ef 0%, #f8fafc 100%);
      font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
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
    .produk-card {
      background: linear-gradient(120deg,#fff,#f4f6fb 110%);
      border-radius: 24px;
      box-shadow: 0 4px 24px rgba(99,102,241,0.08),0 1.5px 7px #3f5bea0c;
      border: none;
      margin-bottom: 28px;
      padding: 22px 18px 12px 18px;
      transition: box-shadow .21s, transform .16s;
      position: relative;
      overflow: hidden;
      min-height: 380px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .produk-card:hover { box-shadow: 0 12px 48px #3f5bea11, 0 2px 8px #b8bfff22; transform: translateY(-2px) scale(1.015);}
    .produk-img-wrap {
      width: 100%;
      text-align: center;
      margin-bottom: 10px;
    }
    .produk-img {
      width: 160px;
      height: 160px;
      object-fit: cover;
      border-radius: 18px;
      border: 1.5px solid #eaeaea;
      background: #f6f7fa;
      box-shadow: 0 1.5px 7px #3f5bea0a;
      margin: auto;
      transition: box-shadow 0.14s;
    }
    .produk-title { font-weight:700; font-size:1.12rem; color:#3f5bea; letter-spacing:0.15px;}
    .produk-stok { font-size:14px; font-weight:600; }
    .stok-tipis-badge { background:#ffb84d; color:#fff; padding:3px 13px; border-radius:12px; font-size:13px; }
    .stok-habis-badge { background:#a8a8a8; color:#fff; padding:3px 13px; border-radius:12px; font-size:13px;}
    .produk-kategori { font-size:13px; color:#6366f1; background:#f5f8ff; border-radius:8px; padding:2px 11px;}
    .produk-price { font-size:1.12rem;color:#222;font-weight:700;}
    .produk-action { margin-top:6px; }
    .produk-action .btn {margin-right:3px;}
    .produk-action .btn[disabled] {opacity:.7;}
    .produk-card.stok-tipis { border:2px solid #ffe3b0; }
    .produk-card.stok-habis { border:2px dashed #bdbdbd; opacity:.88; background:linear-gradient(120deg,#f8f9fa,#f2f2f2 110%);}
    .produk-card.stok-habis .produk-img {filter: grayscale(1) brightness(1.06);}
    @media (max-width: 991px) {
      .navbar-brand-logo img { height: 32px; width: 32px; }
      .produk-card {padding:14px 6px;}
      .produk-img { width:115px;height:115px;}
    }
  </style>
</head>
<body class="sb-nav-fixed">

  <!-- Navbar -->
  <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark shadow-sm">
    <a class="navbar-brand ps-3 navbar-brand-logo" href="dashboard.php">
      <img src="assets/paynest-logo.png" alt="PayNest Logo" id="paynestLogo" />
      PayNest
    </a>
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle">
      <i class="fas fa-bars"></i>
    </button>
    <ul class="navbar-nav ms-auto me-3 me-lg-4">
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
    </ul>
  </nav>

  <div id="layoutSidenav">
    <!-- Sidebar -->
    <div id="layoutSidenav_nav">
      <nav class="sb-sidenav accordion sb-sidenav-dark shadow-sm" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
          <div class="nav">
            <a class="nav-link<?= $activePage=='dashboard' ? ' active' : '' ?>" href="dashboard.php">
              <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
              Dashboard
            </a>
            <div class="sb-sidenav-menu-heading">Fitur</div>
            <a class="nav-link<?= $activePage=='produk' ? ' active' : '' ?>" href="managementproduct.php">
              <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
              Manajemen Produk
            </a>
            <a class="nav-link<?= $activePage=='kategori' ? ' active' : '' ?>" href="managementcategory.php">
              <div class="sb-nav-link-icon"><i class="fas fa-tags"></i></div>
              Kategori Produk
            </a>
            <a class="nav-link<?= $activePage=='transaksi' ? ' active' : '' ?>" href="transactionpayment.php">
              <div class="sb-nav-link-icon"><i class="fas fa-credit-card"></i></div>
              Transaksi Pembayaran
            </a>
            <a class="nav-link<?= $activePage=='laporan' ? ' active' : '' ?>" href="report.php">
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
          <?= $notif ?>
          <div class="d-flex align-items-center mb-2">
            <h2 class="mb-0 me-auto" style="color:#3f5bea;font-weight:700">Manajemen Produk</h2>
            <button class="btn btn-primary btn-sm shadow" data-bs-toggle="modal" data-bs-target="#modalTambahProduk">
              <i class="bi bi-plus-lg me-1"></i>Tambah Produk
            </button>
          </div>
          <div class="filter-wrap d-flex align-items-center gap-2 mb-3">
            <form method="get" class="d-flex align-items-center gap-2">
              <label for="kategori" class="form-label mb-0">Filter Kategori</label>
              <select name="kategori" id="kategori" class="form-select form-select-sm" style="width:170px;" onchange="this.form.submit()">
                <option value="">Semua</option>
                <?php foreach ($kategoriList as $kat): ?>
                  <option value="<?=$kat['id']?>" <?=($filterKategori==$kat['id']?'selected':'')?>><?=$kat['name']?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
          <!-- Grid Card Produk -->
          <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 mb-4">
          <?php foreach ($produkList as $p): 
            $stok_habis = $p['stock'] == 0;
            $stok_tipis = !$stok_habis && $p['stock'] <= 5;
            $img = (!empty($p['image']) && file_exists($p['image'])) ? $p['image'] : $defaultProductImg;
          ?>
            <div class="col">
              <div class="produk-card <?= $stok_habis ? 'stok-habis' : ($stok_tipis ? 'stok-tipis' : '') ?>">
                <div class="produk-img-wrap">
                  <img src="<?= htmlspecialchars($img) ?>" class="produk-img mb-2" alt="Gambar Produk">
                </div>
                <div class="d-flex align-items-center mb-2">
                  <div class="produk-title flex-grow-1"><?= htmlspecialchars($p['name']) ?></div>
                  <?php if($stok_habis): ?>
                    <span class="stok-habis-badge"><i class="bi bi-x-circle-fill me-1"></i>Stok Habis</span>
                  <?php elseif($stok_tipis): ?>
                    <span class="stok-tipis-badge"><i class="bi bi-exclamation-circle-fill me-1"></i>Stok Tipis</span>
                  <?php endif; ?>
                </div>
                <div class="mb-1 produk-kategori">
                  <?= $p['category_name'] ? htmlspecialchars($p['category_name']) : '<span class="text-muted">-</span>' ?>
                </div>
                <div class="produk-price mb-1">Rp <?= number_format($p['price'],0,',','.') ?></div>
                <div class="produk-stok text-muted mb-2">Stok: <?= $p['stock'] ?></div>
                <div class="produk-action text-end d-flex justify-content-end">
                  <button class="btn btn-warning btn-action btn-sm me-2" 
                    data-bs-toggle="modal" 
                    data-bs-target="#modalEditProduk<?=$p['id']?>" 
                    title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Tombol hapus POST -->
                  <form method="post" action="deleteproduct.php" style="display:inline-block;" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-action btn-sm" title="Hapus">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
            <!-- Modal Edit Produk (per produk) -->
            <div class="modal fade" id="modalEditProduk<?=$p['id']?>" tabindex="-1" aria-labelledby="editProdukLabel<?=$p['id']?>" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post" action="editproduct.php" enctype="multipart/form-data">
                    <div class="modal-header">
                      <h5 class="modal-title" id="editProdukLabel<?=$p['id']?>">Edit Produk</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="id" value="<?=$p['id']?>">
                      <div class="mb-2">
                        <label class="form-label">Nama Produk</label>
                        <input type="text" class="form-control" name="name" value="<?=htmlspecialchars($p['name'])?>" required>
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-select" required>
                          <option value="">-- Pilih Kategori --</option>
                          <?php foreach ($kategoriList as $kat): ?>
                            <option value="<?=$kat['id']?>" <?=($p['category_id'] == $kat['id'] ? 'selected':'')?>><?=$kat['name']?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Harga</label>
                        <input type="number" class="form-control" name="price" value="<?=$p['price']?>" required>
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Stok</label>
                        <input type="number" class="form-control" name="stock" value="<?=$p['stock']?>" required>
                      </div>
                      <div class="mb-2">
                        <label class="form-label">Gambar Produk</label>
                        <input type="file" class="form-control" name="image" accept="image/*">
                        <?php
                          $imgEdit = (!empty($p['image']) && file_exists($p['image'])) ? $p['image'] : $defaultProductImg;
                        ?>
                        <img src="<?= htmlspecialchars($imgEdit) ?>" alt="Current" style="width:75px;height:75px;object-fit:cover;border-radius:7px;margin-top:6px;">
                        <input type="hidden" name="old_image" value="<?= htmlspecialchars($p['image'] ?? '') ?>">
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

          <!-- Modal Tambah Produk -->
          <div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-labelledby="tambahProdukLabel" aria-hidden="true">
            <div class="modal-dialog">
              <div class="modal-content">
                <form method="post" action="addproduct.php" enctype="multipart/form-data">
                  <div class="modal-header">
                    <h5 class="modal-title" id="tambahProdukLabel">Tambah Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-2">
                      <label class="form-label">Nama Produk</label>
                      <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">Kategori</label>
                      <select name="category_id" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($kategoriList as $kat): ?>
                          <option value="<?=$kat['id']?>"><?=$kat['name']?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">Harga</label>
                      <input type="number" class="form-control" name="price" required>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">Stok</label>
                      <input type="number" class="form-control" name="stock" required>
                    </div>
                    <div class="mb-2">
                      <label class="form-label">Gambar Produk</label>
                      <input type="file" class="form-control" name="image" accept="image/*" required>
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

        </div>
      </main>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="js/scripts.js"></script>
</body>
</html>