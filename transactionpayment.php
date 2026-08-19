<?php
session_start();
require 'koneksi.php';

// Set timezone to Indonesian time (WIB - Western Indonesian Time)
date_default_timezone_set('Asia/Jakarta');

// Also set MySQL timezone to Indonesian time
$conn->query("SET time_zone = '+07:00'");


// Cek login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$isLogin = true;
$user = $_SESSION['user'];
$activePage = 'transaksi';

// Path foto profil
$profileImg = "assets/default.jpg";
if ($isLogin && !empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
    $profileImg = $user['profile_photo'];
}

// Fetch kategori untuk filter
$kategoriQ = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$kategoriList = [];
while ($row = $kategoriQ->fetch_assoc()) $kategoriList[] = $row;

// Filter kategori produk
$filterKategori = $_GET['kategori'] ?? '';
$whereKategori = $filterKategori ? "AND p.category_id = '".intval($filterKategori)."'" : "";

// Fetch produk (gambar produk, bukan kategori)
$produkQ = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.stock > 0 $whereKategori ORDER BY p.name ASC");
$produkList = [];
while ($row = $produkQ->fetch_assoc()) $produkList[] = $row;

// Transaksi & struk
$successMsg = $errorMsg = '';
$showReceipt = false;
$receiptData = null;

// Proses transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = $_POST['cart'] ?? [];
    $pay_method = $_POST['pay_method'] ?? '';
    $customer_pay = intval(str_replace('.', '', $_POST['customer_pay'] ?? 0));

    $selectedCount = 0;
    $total = 0;
    $itemList = [];
    foreach($cart as $id => $qty) {
        if($qty > 0) {
            $selectedCount++;
            $prodQ = $conn->query("SELECT * FROM products WHERE id=$id");
            $prod = $prodQ->fetch_assoc();
            if ($prod) {
                $img = (!empty($prod['image']) && file_exists($prod['image'])) ? $prod['image'] : 'assets/default-product.jpg';
                $total += $prod['price'] * $qty;
                $itemList[] = [
                    'id' => $id,
                    'name' => $prod['name'],
                    'image' => $img,
                    'quantity' => $qty,
                    'price' => $prod['price'],
                    'subtotal' => $prod['price'] * $qty,
                ];
            }
        }
    }
    if (!$selectedCount || !$pay_method) {
        $errorMsg = "Pilih minimal satu produk dan metode pembayaran.";
    } elseif ($pay_method == 'tunai' && $customer_pay < $total) {
        $errorMsg = "Uang pelanggan kurang!";
    } else {
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, total, pay_method, customer_pay, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iisi", $user['id'], $total, $pay_method, $customer_pay);
        $stmt->execute();
        $trx_id = $conn->insert_id;
        $stmt->close();
        foreach ($itemList as $item) {
            $stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiii", $trx_id, $item['id'], $item['quantity'], $item['price']);
            $stmt->execute();
            $stmt->close();
            $conn->query("UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['id']}");
        }
        $receiptData = [
            'trx_id' => $trx_id,
            'kasir' => $user['first_name'] . ' ' . $user['last_name'],
            'tanggal' => date('d-m-Y'),
            'waktu' => date('H:i'),
            'metode' => strtoupper($pay_method),
            'total' => $total,
            'items' => $itemList,
            'kembalian' => $pay_method == 'tunai' ? $customer_pay - $total : null
        ];
        $showReceipt = true;
        $_POST = [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Transaksi Pembayaran - PayNest<?= $isLogin ? (" (" . htmlspecialchars($user['first_name']) . ")") : " (Guest)" ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="css/styles.css" rel="stylesheet" />
  <style>
    body { background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%); font-family: 'Segoe UI', 'Roboto', Arial, sans-serif; }
    .navbar-brand-logo { display: flex; align-items: center; gap: 10px; }
    .navbar-brand-logo img { height: 38px; width: 38px; object-fit: contain; border-radius: 8px; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.04); padding: 2px; }
    .navbar-profile-img { width: 36px; height: 36px; object-fit: cover; border-radius: 50%; background: #eee; margin-right: 10px; border: 2px solid #3f5bea44; }
    .sb-sidenav { background: linear-gradient(135deg, #23272b 80%, #3a3f47 100%); }
    .sb-sidenav .nav-link.disabled { opacity: 0.6; cursor: not-allowed; background: rgba(255,255,255,0.02); border-radius: 6px; margin: 2px 0; font-weight: 500; }
    .sb-sidenav .nav-link.active { background: #3f5bea !important; color: #fff !important; font-weight: 600; box-shadow: 0 2px 8px rgba(63,91,234,0.08); }
    .sb-sidenav-menu-heading { color: #b0b8c1 !important; margin-top: 18px; font-size: 1rem; font-weight: 600; }
    .ecom-product-list { display: flex; flex-wrap: wrap; gap: 1.5rem; margin-bottom: 2.2rem; }
    .ecom-card { background: #fff; border-radius: 18px; box-shadow: 0 2px 16px #3f5bea13; border: 2.5px solid #e3e8f3; padding: 1.2rem 1.1rem 1rem 1.1rem; width: 220px; display: flex; flex-direction: column; align-items: center; transition: box-shadow .16s, transform .12s, border .15s; position:relative; cursor:pointer;}
    .ecom-card:hover, .ecom-card.selected { box-shadow: 0 10px 22px #3f5bea18; transform:translateY(-4px) scale(1.025); border:2.5px solid #3f5bea; }
    .ecom-img { width: 88px; height: 88px; object-fit: cover; border-radius: 16px; border: 3px solid #b6c4fa; background: #f7f7fb; margin-bottom: 0.7rem; box-shadow:0 2px 8px #3f5bea0a; }
    .ecom-title { font-weight: 700; color: #3951ce; font-size: 1.04rem; text-align:center; letter-spacing:.07px;}
    .ecom-cat { color: #6c7ae0; font-size: 13.5px; background:#f3f5fd; border-radius: 7px; padding: 2px 12px; margin-bottom: 4px;}
    .ecom-price { color:#222; font-size:1.11rem; font-weight:700; margin-bottom:3px;}
    .ecom-stok { color:#777; font-size:13.5px;}
    .cart-box { background: #fff; border-radius: 13px; box-shadow: 0 2px 18px #3f5bea13; padding: 1.3rem 1.3rem 1rem 1.3rem; margin-bottom: 2rem; margin-top: 0.5rem;}
    .cart-title { font-size:1.18rem; font-weight:700; color:#3f5bea; margin-bottom:10px;}
    .cart-table th, .cart-table td { font-size:15.5px; vertical-align:middle;}
    .cart-table th { background:#f4f7ff; }
    .cart-summary { font-size:1.13rem; font-weight:700; color:#3f5bea;}
    .cart-remove { color:#e74c3c; font-size:1.2rem; cursor:pointer;}
    .pay-grid {display:flex;gap:22px;margin-bottom: 1.2rem;flex-wrap:wrap;}
    .pay-grid .pay-method-card { flex:1 1 150px; min-width:140px;}
    .pay-method-card { cursor:pointer;border-radius:14px;border:2px solid #e4e7ed;transition:border-color 0.13s,box-shadow 0.13s;padding:18px 14px 14px 14px;text-align:center;background:#fff;min-height:120px;position:relative;margin-top:8px;box-shadow:0 2px 10px #b8bfff13;}
    .pay-method-card.selected, .pay-method-card:focus { border-color:#3f5bea; box-shadow: 0 2px 20px rgba(63,91,234,0.13);}
    .pay-method-card i { font-size:2.1rem;margin-bottom:7px;color:#3f5bea;display:block;}
    .pay-method-card label {margin:0;font-weight:500;font-size:1.09rem;color:#444;letter-spacing:0.5px;}
    .summary-total { font-size:1.3rem; font-weight:700; color:#3f5bea; }
    .alert { border-left:4px solid #3f5bea;background:#f4f8ff;color:#2d3d5a;}
    .alert-success {border-left-color:#1abc9c;background:#e8fff5;color:#167b5e;}
    .alert-danger {border-left-color:#e74c3c;background:#fff2f0;color:#a93226;}
    .receipt-box {max-width: 430px;margin: 32px auto;padding: 28px 22px 18px 22px;background: #fff;border-radius: 13px;box-shadow: 0 4px 24px #3f5bea13;font-family: 'Segoe UI', Arial, sans-serif;}
    .receipt-header {text-align:center;margin-bottom:18px;}
    .receipt-header h2 {font-weight:700;font-size:1.4rem;color:#3f5bea;}
    .receipt-info {font-size:14px;color:#444;margin-bottom:10px;}
    .receipt-table th, .receipt-table td {font-size:15px;}
    .receipt-table th {background:#f4f7ff;}
    .receipt-total {font-size:1.15rem;font-weight:600;color:#3f5bea;}
    .btn-wrap {margin-top:32px;text-align:center;}
    .btn-print, .btn-pdf {font-size:16px;font-weight:600;border-radius:8px;margin:0 6px;}
    .category-filter {margin-bottom:18px;}
    .category-chip { display:inline-flex; align-items:center; background:#f5f6fa; color:#3f5bea; border-radius:20px; padding:2.5px 15px; margin-right:7px; font-size:14px; font-weight:500; border:1px solid #e5e9f6; gap:7px; margin-bottom: 3px; }
    /* Hilangkan spinner di semua browser */
    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
      -webkit-appearance: none !important;
      margin: 0 !important;
    }
    input[type=number] {
      -moz-appearance: textfield !important; /* Firefox */
      appearance: textfield !important;
}
    @media (max-width: 900px) { .ecom-product-list { flex-direction:column; gap:1.3rem; } .ecom-card{width:100%;} .cart-box{padding:1rem .4rem;} .pay-grid { flex-direction:column; gap:13px;}}
  </style>
  <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">
<!-- Navbar -->
<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark shadow-sm">
    <a class="navbar-brand ps-3 navbar-brand-logo" href="dashboard.php">
        <img src="assets/paynest-logo.png" alt="PayNest Logo" id="paynestLogo" />
        PayNest
    </a>
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle"><i class="fas fa-bars"></i></button>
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
    <div id="layoutSidenav_content">
      <main>
        <div class="container-fluid px-4 py-3">
          <h2 class="mb-3" style="color:#3f5bea;font-weight:700">Transaksi Pembayaran</h2>
          <?php if($errorMsg): ?>
            <div class="alert alert-danger"><?= $errorMsg ?></div>
          <?php endif; ?>
          <?php if($showReceipt && $receiptData): ?>
            <div class="alert alert-success"><strong>Pembayaran berhasil!</strong><br>Total: <span style='color:#3f5bea'>Rp <?= number_format($receiptData['total'],0,',','.') ?></span></div>
            <div class="receipt-box" id="receiptBox">
                <div class="receipt-header">
                    <h2>PAYNEST</h2>
                    <div class="receipt-info">
                        <?= $receiptData['tanggal'] ?> <?= $receiptData['waktu'] ?> WIB <br>
                        Kasir: <?= htmlspecialchars($receiptData['kasir']) ?><br>
                        Metode: <?= htmlspecialchars($receiptData['metode']) ?>
                    </div>
                </div>
                <table class="table receipt-table mb-3">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Harga</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($receiptData['items'] as $item): ?>
                        <tr>
                            <td>
                              
                              <?= htmlspecialchars($item['name']) ?>
                            </td>
                            <td class="text-end"><?= $item['quantity'] ?></td>
                            <td class="text-end">Rp <?= number_format($item['price'],0,',','.') ?></td>
                            <td class="text-end">Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end receipt-total">Total</td>
                            <td class="text-end receipt-total">Rp <?= number_format($receiptData['total'],0,',','.') ?></td>
                        </tr>
                        <?php if($receiptData['kembalian'] !== null): ?>
                        <tr>
                            <td colspan="3" class="text-end receipt-total">Kembali</td>
                            <td class="text-end receipt-total">Rp <?= number_format($receiptData['kembalian'],0,',','.') ?></td>
                        </tr>
                        <?php endif; ?>
                    </tfoot>
                </table>
                <div class="text-center" style="font-size:14px;color:#555;margin-bottom:10px">
                    Terima kasih telah berbelanja!<br>PayNest &copy; <?= date('Y') ?>
                </div>
                <div class="btn-wrap">
                    <button onclick="window.print()" class="btn btn-primary btn-print"><i class="fas fa-print"></i> Cetak Struk</button>
                    <a href="transactionpayment.php" class="btn btn-outline-secondary">Transaksi Baru</a>
                </div>
            </div>
          <?php else: ?>
          <!-- Filter kategori -->
          <form method="get" class="category-filter mb-3">
            <div class="d-flex align-items-center gap-2">
              <span style="font-weight:600;color:#3951ce;">Kategori:</span>
              <select name="kategori" class="form-select form-select-sm" style="width:170px;" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                  <option value="<?= $kat['id'] ?>" <?= $filterKategori==$kat['id']?'selected':'' ?>><?= htmlspecialchars($kat['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if($filterKategori): ?>
                <a href="transactionpayment.php" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
              <?php endif; ?>
            </div>
            <div class="mt-2">
                <?php foreach ($kategoriList as $kat):
                    if ($filterKategori && $kat['id'] != $filterKategori) continue;
                    $img = (!empty($kat['image']) && file_exists($kat['image'])) ? $kat['image'] : 'assets/default-category.png';
                ?>
                  <span class="category-chip">
                    <img src="<?=htmlspecialchars($img)?>" alt="kategori" style="width:22px;height:22px;object-fit:cover;border-radius:50%;border:1.5px solid #dfdfdf;">
                    <?= htmlspecialchars($kat['name']) ?>
                  </span>
                <?php endforeach; ?>
            </div>
          </form>

          <!-- Produk grid -->
          <div class="ecom-product-list" id="ecomProductList">
            <?php foreach ($produkList as $p):
              $img = (!empty($p['image']) && file_exists($p['image'])) ? $p['image'] : 'assets/default-product.jpg';
              $cat = $p['category_name'] ?? '';
            ?>
            <div class="ecom-card" tabindex="0"
                data-id="<?= $p['id'] ?>"
                data-name="<?= htmlspecialchars($p['name']) ?>"
                data-img="<?= htmlspecialchars($img) ?>"
                data-price="<?= $p['price'] ?>"
                data-stock="<?= $p['stock'] ?>"
                onclick="addToCart(<?= $p['id'] ?>)">
              <img src="<?= htmlspecialchars($img) ?>" class="ecom-img" alt="Gambar Produk">
              <div class="ecom-title"><?= htmlspecialchars($p['name']) ?></div>
              <div class="ecom-cat mb-1"><?= htmlspecialchars($cat) ?></div>
              <div class="ecom-price mb-1">Rp <?= number_format($p['price'],0,',','.') ?></div>
              <div class="ecom-stok mb-2">Stok: <?= $p['stock'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Keranjang di dalam content -->
          <form method="post" id="trxForm" autocomplete="off">
          <div class="cart-box" id="cartBox" style="display:none;">
            <div class="cart-title"><i class="bi bi-cart4 me-1"></i>Keranjang Belanja</div>
            <div class="table-responsive">
              <table class="table cart-table mb-2">
                <thead>
                  <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="cartTableBody"></tbody>
              </table>
              <div class="cart-summary" id="cartTotal">Total: Rp 0</div>
            </div>
            <div class="mb-2" id="paySection" style="display:none;">
              <div class="pay-grid">
                <div class="pay-method-card" tabindex="0" onclick="selectPayMethod('tunai')" id="pay-tunai">
                  <input type="radio" name="pay_method" id="payMethodTunai" value="tunai" style="display:none">
                  <i class="fas fa-money-bill-wave"></i>
                  <label for="payMethodTunai">Tunai</label>
                </div>
                <div class="pay-method-card" tabindex="0" onclick="selectPayMethod('qris')" id="pay-qris">
                  <input type="radio" name="pay_method" id="payMethodQris" value="qris" style="display:none">
                  <i class="fas fa-qrcode"></i>
                  <label for="payMethodQris">QRIS</label>
                </div>
              </div>
              <div class="mb-2" id="tunaiSection" style="display:none;">
                <input type="text" class="form-control" name="customer_pay" id="customerPay"
                  placeholder="Uang Pelanggan"
                  onkeyup="formatRupiah(this); cartUpdate()">
                <small class="text-muted">Masukkan nominal uang tunai yang diberikan pelanggan.</small>
              </div>
                        <div class="mb-3 text-center" id="qrisSection" style="display:none;">
              <div class="card shadow-sm p-3">
                  <h5 class="mb-3">
                      <i class="fas fa-qrcode"></i>
                      Scan QRIS
                  </h5>

                  <img src="assets/QRIS.jpg"
                      alt="QRIS"
                      class="img-fluid"
                      style="max-width:280px; margin:auto;">

                  <p class="mt-3 text-muted">
                      Silakan scan QRIS menggunakan
                      <br>
                      Mobile Banking, DANA, OVO, GoPay, ShopeePay, dll.
                  </p>
                        <button type="submit"
                    class="btn btn-success mt-3 w-100">
                Pembayaran Sudah Diterima
            </button>
              </div>
          </div>
              <div class="mb-2">
                <div class="summary-total" id="cartChangeInfo" style="color:#16a085;display:none;"></div>
              </div>
            </div>
            <button type="submit" id="checkoutBtn" class="btn btn-primary cart-checkout-btn mt-2" disabled>Bayar Sekarang</button>
          </div>
          </form>
          <?php endif; ?>
        </div>
      </main>
    </div>
</div>
<script>
let cart = {};
let payMethod = "";
function addToCart(pid) {
  const pCard = document.querySelector(".ecom-card[data-id='"+pid+"']");
  if (!pCard) return;
  const stock = parseInt(pCard.getAttribute('data-stock'));
  if (!cart[pid]) {
    cart[pid] = 1;
  } else if(cart[pid] < stock) {
    cart[pid] += 1;
  }
  renderCart();
}
function cartQty(pid, delta) {
  // qty input & max
  const max = parseInt(document.querySelector(".cart-row[data-id='"+pid+"'] .cart-qtyval").max);
  cart[pid] = (cart[pid] || 0) + delta;
  if (cart[pid] < 1) cart[pid] = 1;
  if (cart[pid] > max) cart[pid] = max;
  renderCart();
}
function cartQtyInput(pid, input) {
  const max = parseInt(input.max);
  cart[pid] = parseInt(input.value) || 1;
  if (cart[pid] < 1) cart[pid] = 1;
  if (cart[pid] > max) cart[pid] = max;
  renderCart();
}
function cartRemove(pid) {
  delete cart[pid];
  renderCart();
}
function renderCart() {
  let html = "";
  let total = 0;
  let isCartEmpty = true;
  <?php foreach ($produkList as $p): ?>
    var pid = <?= $p['id'] ?>;
    var img = "<?= htmlspecialchars((!empty($p['image']) && file_exists($p['image'])) ? $p['image'] : 'assets/default-product.jpg') ?>";
    var name = "<?= htmlspecialchars($p['name']) ?>";
    var price = <?= $p['price'] ?>;
    var stock = <?= $p['stock'] ?>;
    var qty = cart[pid] || 0;
    if (qty > stock) qty = cart[pid] = stock;
    if (qty > 0) {
      isCartEmpty = false;
      html += `<tr class="cart-row" data-id="${pid}">
        <td>
          <img src="${img}" style="width:36px;height:36px;object-fit:cover;border-radius:8px;border:2px solid #b6c4fa;margin-right:6px;">
          <span style="font-weight:600;color:#3951ce;">${name}</span>
        </td>
        <td>
  <button type="button" class="btn btn-outline-primary btn-sm" onclick="cartQty(${pid}, -1)">
    <i class="fas fa-minus"></i>
  </button>

  <input type="number" class="cart-qtyval" min="1" max="${stock}" value="${qty}" 
    onchange="cartQtyInput(${pid}, this)" 
    style="width:50px;text-align:center;">

  <button type="button" class="btn btn-outline-primary btn-sm" onclick="cartQty(${pid}, 1)">
    <i class="fas fa-plus"></i>
  </button>
</td>
        <td>Rp ${(qty*price).toLocaleString('id-ID')}</td>
       <td>
  <button type="button" class="btn btn-outline-danger btn-sm"
    onclick="cartRemove(${pid})">
    <i class="fas fa-trash"></i>
  </button>
</td>
      </tr>`;
      total += qty * price;
    }
  <?php endforeach; ?>
  document.getElementById("cartTableBody").innerHTML = html || `<tr><td colspan="4" class="text-center text-muted">Keranjang kosong</td></tr>`;
  document.getElementById("cartTotal").textContent = "Total: Rp " + total.toLocaleString('id-ID');
  document.getElementById("cartBox").style.display = isCartEmpty ? "none" : "block";
  document.getElementById("paySection").style.display = isCartEmpty ? "none" : "block";
  document.getElementById("checkoutBtn").disabled = isCartEmpty;
  document.getElementById("checkoutBtn").style.opacity = isCartEmpty ? ".7" : "1";
  updateCartHiddenInputs();
  cartUpdate();
}
function updateCartHiddenInputs() {
  let form = document.getElementById("trxForm");
  document.querySelectorAll('input[name^="cart["]').forEach(e=>e.remove());
  for(let pid in cart){
    if(parseInt(cart[pid])>0)
    {
      let input = document.createElement('input');
      input.type = 'hidden';
      input.name = "cart["+pid+"]";
      input.value = cart[pid];
      form.appendChild(input);
    }
  }
}
function selectPayMethod(val) {
    ['tunai','qris'].forEach(function(m){
        document.getElementById('pay-'+m).classList.remove('selected');
        document.getElementById('payMethod'+capitalizeFirst(m)).checked = false;
    });

    document.getElementById('pay-'+val).classList.add('selected');
    document.getElementById('payMethod'+capitalizeFirst(val)).checked = true;

    payMethod = val;

    document.getElementById('tunaiSection').style.display =
        (val === 'tunai') ? 'block' : 'none';

    document.getElementById('qrisSection').style.display =
        (val === 'qris') ? 'block' : 'none';

    // tombol utama
    const btn = document.getElementById("checkoutBtn");

    if(val === "tunai"){
        btn.style.display = "block";
        btn.innerHTML = '<i class="fas fa-money-bill-wave me-2"></i>Bayar Tunai';
    }else{
        btn.style.display = "none";
    }

    cartUpdate();
}
function cartUpdate() {
  let total = 0;
  <?php foreach ($produkList as $p): ?>
    if(cart[<?= $p['id'] ?>]) total += cart[<?= $p['id'] ?>] * <?= $p['price'] ?>;
  <?php endforeach; ?>
  let changeInfo = document.getElementById('cartChangeInfo');
  if(payMethod === 'tunai') {
    let raw = document.getElementById('customerPay').value.replace(/\./g, '');
    let uang = parseInt(raw) || 0;
    if(uang>0){
      changeInfo.style.display = 'block';
      changeInfo.textContent = 'Kembali: Rp ' + (uang-total).toLocaleString('id-ID');
    }else{
      changeInfo.style.display = 'none';
    }
  }else{
    changeInfo.style.display = 'none';
  }
}
function capitalizeFirst(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
document.addEventListener("DOMContentLoaded", function(){
  renderCart();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>
<script>
function formatRupiah(input) {
  let angka = input.value.replace(/[^,\d]/g, '').toString();
  let split = angka.split(',');
  let sisa = split[0].length % 3;
  let rupiah = split[0].substr(0, sisa);
  let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

  if (ribuan) {
    let separator = sisa ? '.' : '';
    rupiah += separator + ribuan.join('.');
  }

  input.value = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
}
</script>
</body>
</html>