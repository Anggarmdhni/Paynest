<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Dashboard - PayNest (Guest)</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="css/styles.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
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
    .sb-sidenav-menu-heading {
      color: #b0b8c1 !important;
      margin-top: 18px;
      font-size: 1rem;
      font-weight: 600;
    }
    .card.bg-secondary {
      background: linear-gradient(120deg, #7a98fe 0%, #3f5bea 100%) !important;
      box-shadow: 0 2px 16px rgba(63,91,234,0.08);
      border: none;
      border-radius: 18px;
    }
    main .alert {
      border-left: 5px solid #f7b731;
      background: #fffbea;
      color: #8f6900;
    }
    footer {
      background: #f9fafb !important;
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
    @media (max-width: 991px) {
      .navbar-brand-logo img {
        height: 32px;
        width: 32px;
      }
      .card.bg-secondary .card-body {
        flex-direction: column;
        align-items: flex-start !important;
      }  
    }

  </style>
  <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">

  <!-- Navbar -->
  <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark shadow-sm">
    <a class="navbar-brand ps-3 navbar-brand-logo" href="index.php">
      <img src="assets/paynest-logo.png" alt="PayNest Logo" id="paynestLogo" />
      PayNest
    </a>
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle">
      <i class="fas fa-bars"></i>
    </button>
    <ul class="navbar-nav ms-auto me-3 me-lg-4">
      <li class="nav-item d-flex align-items-center">
        <a class="btn btn-custom btn-outline-light me-2" href="login/login.php">Login</a>
        <a class="btn btn-custom btn-outline-primary" href="register/register.php">Register</a>
      </li>
    </ul>
  </nav>

  <div id="layoutSidenav">
    <!-- Sidebar -->
     <div id="layoutSidenav_nav">
  <nav class="sb-sidenav accordion sb-sidenav-dark shadow-sm" id="sidenavAccordion">
    <div class="sb-sidenav-menu">
      <div class="nav">
        <a class="nav-link need-login" href="#">
          <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
          Dashboard
        </a>
        <div class="sb-sidenav-menu-heading">Fitur</div>
        <a class="nav-link need-login" href="#">
          <div class="sb-nav-link-icon"><i class="fas fa-box"></i></div>
          Manajemen Produk
        </a>
        <a class="nav-link need-login" href="#">
          <div class="sb-nav-link-icon"><i class="fas fa-tags"></i></div>
          Kategori Produk
        </a>
        <a class="nav-link need-login" href="#">
          <div class="sb-nav-link-icon"><i class="fas fa-credit-card"></i></div>
          Transaksi Pembayaran
        </a>
        <a class="nav-link need-login" href="#">
          <div class="sb-nav-link-icon"><i class="fas fa-chart-line"></i></div>
          Laporan Penjualan
        </a>
      </div>
    </div>
  </nav>
</div>

<!-- Modal Bootstrap untuk notifikasi login -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="loginModalLabel"><i class="fas fa-exclamation-triangle text-warning"></i> Login Diperlukan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        Anda harus login terlebih dahulu untuk mengakses fitur ini.
      </div>
      <div class="modal-footer">
        <a href="login/login.php" class="btn btn-primary">Login</a>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>


    <!-- Content -->
    <div id="layoutSidenav_content">
      <main>
        <div class="container-fluid px-4">
          <div class="d-flex align-items-center mt-4 mb-3">
            <img src="assets/paynest-logo.png" alt="PayNest Logo" style="height:54px;width:54px;object-fit:contain;border-radius:10px;background:#fff;padding:4px;box-shadow:0 2px 6px rgba(0,0,0,0.04);margin-right:18px;">
            <h1 class="mb-0">Selamat Datang di <span style="color:#3f5bea;">PayNest</span></h1>
          </div>
          <section class="container-fluid px-4 my-5">

    <!-- SECTION: Fitur Unggulan PayNest - Layout Modern & Menarik -->
<section class="container-fluid px-4 py-5 bg-light feature-highlight" style="min-height: 100vh;">
  <div class="text-center mb-5">
    <h1 class="fw-bold" style="color: #3f5bea; letter-spacing: -1px; font-size: 2.4rem;">
      <i class="fas fa-gem me-2"></i>Fitur Unggulan PayNest
    </h1>
    <p class="lead text-secondary mb-0" style="max-width: 700px; margin: 0 auto;">
      Solusi kasir modern untuk mengelola bisnis Anda lebih mudah, efisien, dan terintegrasi.
    </p>
  </div>

  <div class="row g-5 align-items-center">
    <!-- Dashboard & Laporan Penjualan -->
    <div class="col-lg-6">
      <div class="feature-card p-4 h-100 shadow-sm rounded-4 bg-white d-flex flex-column flex-md-row align-items-center gap-4">
        <div class="flex-shrink-0 text-center">
          <img src="assets/dashboard.png" alt="Dashboard & Laporan" class="feature-img mb-3 mb-md-0" style="width: 120px;"/>
        </div>
        <div>
          <h3 class="fw-semibold" style="color:#3f5bea;">
            <i class="fas fa-chart-line me-2"></i>Dashboard & Laporan Penjualan
          </h3>
          <ul class="feature-list mb-0">
            <li>Kelola transaksi & pantau penjualan cabang secara real-time.</li>
            <li>Analisis histori transaksi untuk mengetahui produk terlaris.</li>
            <li>Laporan harian, mingguan, bulanan: data untuk keputusan bisnis lebih tepat.</li>
          </ul>
        </div>
      </div>
    </div>
    <!-- Manajemen Produk & Stok Otomatis -->
    <div class="col-lg-6">
      <div class="feature-card p-4 h-100 shadow-sm rounded-4 bg-white d-flex flex-column flex-md-row align-items-center gap-4">
        <div class="flex-shrink-0 text-center">
          <img src="assets/management.png" alt="Manajemen Produk & Stok" class="feature-img mb-3 mb-md-0" style="width: 120px;"/>
        </div>
        <div>
          <h3 class="fw-semibold" style="color:#3f5bea;">
            <i class="fas fa-box-open me-2"></i>Manajemen Produk & Stok Otomatis
          </h3>
          <ul class="feature-list mb-0">
            <li>Kelola produk & kategori secara mudah dalam satu sistem.</li>
            <li>Stok otomatis berkurang setiap transaksi, dapat notifikasi saat stok menipis.</li>
            <li>Tambah/edit produk dan monitoring stok real-time.</li>
          </ul>
        </div>
      </div>
    </div>
    <!-- Transaksi Cepat & Aman -->
    <div class="col-lg-4">
      <div class="feature-card p-4 mt-5 shadow-sm rounded-4 bg-white d-flex flex-column align-items-center text-center h-100">
        <img src="assets/transaction.png" alt="Transaksi Cepat & Aman" class="feature-img mb-3" style="width: 90px;"/>
        <h4 class="fw-semibold mb-2" style="color:#3f5bea;">
          <i class="fas fa-credit-card me-2"></i>Transaksi Cepat & Aman
        </h4>
        <ul class="feature-list-sm mb-0">
          <li>Dukung pembayaran tunai, kartu debit/kredit, QRIS.</li>
          <li>Input harga & diskon otomatis, meminimalisir kesalahan hitung.</li>
        </ul>
      </div>
    </div>
    <!-- Cetak Struk Instan -->
    <div class="col-lg-4">
      <div class="feature-card p-4 mt-5 shadow-sm rounded-4 bg-white d-flex flex-column align-items-center text-center h-100">
        <img src="assets/receipt.png" alt="Cetak Struk Instan" class="feature-img mb-3" style="width: 90px;"/>
        <h4 class="fw-semibold mb-2" style="color:#3f5bea;">
          <i class="fas fa-receipt me-2"></i>Cetak Struk Instan
        </h4>
        <ul class="feature-list-sm mb-0">
          <li>Struk digital & fisik langsung untuk pelanggan.</li>
          <li>Informasi pembelian detail, tingkatkan profesionalisme toko.</li>
        </ul>
      </div>
    </div>
    <!-- Analisis & Wawasan Bisnis -->
    <div class="col-lg-4">
      <div class="feature-card p-4 mt-5 shadow-sm rounded-4 bg-white d-flex flex-column align-items-center text-center h-100">
        <img src="assets/analysis.png" alt="Analisis & Wawasan Bisnis" class="feature-img mb-3" style="width: 90px;"/>
        <h4 class="fw-semibold mb-2" style="color:#3f5bea;">
          <i class="fas fa-chart-pie me-2"></i>Analisis & Wawasan Bisnis
        </h4>
        <ul class="feature-list-sm mb-0">
          <li>Insight bisnis instan: pantau pertumbuhan & tren penjualan.</li>
          <li>Laporan visual harian, mingguan, bulanan.</li>
        </ul>
      </div>
    </div>
  </div>

  <!-- CTA -->
  <div class="text-center mt-5">
    <a href="register/register.php" class="btn btn-primary btn-lg px-5 py-3 shadow" style="border-radius: 2rem; font-weight: 600; font-size: 1.15rem;">
      <i class="fas fa-user-plus me-2"></i>Coba Gratis Sekarang
    </a>
  </div>
</section>

<style>
.feature-highlight {
  background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
}
.feature-card {
  transition: transform .16s, box-shadow .16s;
  border: 1px solid #e8eaff;
}
.feature-card:hover {
  box-shadow: 0 8px 32px 0 rgba(63,91,234,0.12);
  transform: translateY(-4px) scale(1.012);
  border-color: #adc3ff;
  background: #fafdff;
}
.feature-img {
  background: #f3f6ff;
  border-radius: 20px;
  box-shadow: 0 2px 16px 0 rgba(63,91,234,0.09);
  padding: 15px;
}
.feature-list, .feature-list-sm {
  list-style: none;
  padding: 0;
}
.feature-list li {
  margin-bottom: .7rem;
  padding-left: 1.5em;
  position: relative;
  color: #444;
  font-size: 1.07rem;
}
.feature-list li::before {
  content: "✔";
  color: #3f5bea;
  position: absolute;
  left: 0;
  font-size: 1.1em;
  top: 2px;
}
.feature-list-sm li {
  margin-bottom: .4rem;
  padding-left: 1.2em;
  position: relative;
  color: #444;
  font-size: .99rem;
}
.feature-list-sm li::before {
  content: "•";
  color: #3f5bea;
  position: absolute;
  left: 0;
  font-size: 1.3em;
  top: -2px;
}
@media (max-width: 991px) {
  .feature-img {
    width: 75px !important;
    padding: 10px;
  }
  .feature-card {
    flex-direction: column!important;
    text-align: center;
    gap: 1.2rem!important;
  }
}
@media (max-width: 767px) {
  .feature-highlight {
    padding-left: .5rem!important;
    padding-right: .5rem!important;
  }
  .feature-card {
    padding: 1.5rem 1rem;
  }
  .feature-img {
    width: 60px !important;
    padding: 7px;
  }
}
</style>
 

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

  <!-- Scripts -->
   
   <script>
  document.querySelectorAll('.need-login').forEach(function(link) {
    link.addEventListener('click', function(e) {
      e.preventDefault();
      var loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
      loginModal.show();
    });
  });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="js/scripts.js"></script>
</body>
</html>
