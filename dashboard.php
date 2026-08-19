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
$activePage = 'dashboard';

// Path foto profil
$profileImg = "assets/default.jpg";
if ($isLogin && !empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
    $profileImg = $user['profile_photo'];
}

// Statistik singkat
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');

$hariQ = $conn->query("SELECT SUM(total) as total, COUNT(*) as trx FROM transactions WHERE DATE(created_at)='$today'");
$hari = $hariQ->fetch_assoc();
$mingguQ = $conn->query("SELECT SUM(total) as total, COUNT(*) as trx FROM transactions WHERE DATE(created_at) BETWEEN '$weekStart' AND '$weekEnd'");
$minggu = $mingguQ->fetch_assoc();
$bulanQ = $conn->query("SELECT SUM(total) as total, COUNT(*) as trx FROM transactions WHERE DATE(created_at) BETWEEN '$monthStart' AND '$monthEnd'");
$bulan = $bulanQ->fetch_assoc();

// Produk terlaris bulan ini
$topQ = $conn->query("SELECT p.name, SUM(ti.quantity) as qty
    FROM transaction_items ti
    JOIN products p ON ti.product_id=p.id
    JOIN transactions t ON t.id = ti.transaction_id
    WHERE DATE(t.created_at) BETWEEN '$monthStart' AND '$monthEnd'
    GROUP BY ti.product_id
    ORDER BY qty DESC LIMIT 5");
$topProduk = [];
while ($row = $topQ->fetch_assoc()) $topProduk[] = $row;

// 10 transaksi terakhir
$trxQ = $conn->query("SELECT t.*, u.first_name, u.last_name FROM transactions t
    LEFT JOIN users u ON u.id=t.user_id
    ORDER BY t.created_at DESC LIMIT 10");
$trxList = [];
while ($row = $trxQ->fetch_assoc()) $trxList[] = $row;

// Penjualan harian bulan ini untuk chart
$labels = [];
$data = [];
$start = strtotime($monthStart);
$end = strtotime($monthEnd);
for ($d = $start; $d <= $end; $d += 86400) {
    $tgl = date('Y-m-d', $d);
    $labels[] = date('j', $d);
    $q = $conn->query("SELECT SUM(total) as total FROM transactions WHERE DATE(created_at)='$tgl'");
    $row = $q->fetch_assoc();
    $data[] = intval($row['total']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Dashboard - PayNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);}
        .navbar-brand-logo { display: flex; align-items: center; gap: 10px; }
        .navbar-brand-logo img { height: 38px; width: 38px; object-fit: contain; border-radius: 8px; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.04); padding: 2px; }
        .navbar-profile-img { width: 36px; height: 36px; object-fit: cover; border-radius: 50%; background: #eee; margin-right: 10px; border: 2px solid #3f5bea44; }
        .sb-sidenav { background: linear-gradient(135deg, #23272b 80%, #3a3f47 100%);}
        .sb-sidenav .nav-link.disabled { opacity: 0.6; cursor: not-allowed; background: rgba(255,255,255,0.02); border-radius: 6px; margin: 2px 0; font-weight: 500; }
        .sb-sidenav .nav-link.active { background: #3f5bea !important; color: #fff !important; font-weight: 600; box-shadow: 0 2px 8px rgba(63,91,234,0.08);}
        .sb-sidenav-menu-heading { color: #b0b8c1 !important; margin-top: 18px; font-size: 1rem; font-weight: 600;}
        .summary-card { border-radius:13px; background:#fff; box-shadow:0 2px 16px #3f5bea0f; padding:18px 24px; min-height:110px;}
        .summary-card h4 { font-size:1.3rem; color:#3f5bea; font-weight:700;}
        .summary-card p { font-size:1.25rem; font-weight:700; margin:0;}
        .table th { background:#f4f7ff; }
        .chart-box { background:#fff; border-radius:13px; box-shadow:0 2px 16px #3f5bea0c; padding:18px 18px 8px 18px; }
        .badge-pay {font-size: 13px; padding: 6px 12px; border-radius: 7px;}
        .badge-tunai { background: #e7fff7; color: #169b6b; border: 1px solid #18b18b; }
        .badge-qris { background: #f9f5ff; color: #7048e8; border: 1px solid #a987e1; }
        .badge-kartu { background: #f4f9ff; color: #2b55b0; border: 1px solid #7ea9f8; }
        .badge-lain { background: #fdf3f2; color: #c0392b; border: 1px solid #f6b6ac; }
    </style>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">

<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark shadow-sm">
    <a class="navbar-brand ps-3 navbar-brand-logo" href="fiturunggulan.php">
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
                <h2 class="mb-3" style="color:#3f5bea;font-weight:700">Dashboard</h2>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Penjualan Hari Ini</h4>
                            <p style="color:#10b981;">Rp <?= number_format($hari['total']??0,0,',','.') ?> <span style="font-size:16px;font-weight:400;">(<?= $hari['trx']??0 ?> trx)</span></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Penjualan Minggu Ini</h4>
                            <p style="color:#6366f1;">Rp <?= number_format($minggu['total']??0,0,',','.') ?> <span style="font-size:16px;font-weight:400;">(<?= $minggu['trx']??0 ?> trx)</span></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Penjualan Bulan Ini</h4>
                            <p style="color:#f59e42;">Rp <?= number_format($bulan['total']??0,0,',','.') ?> <span style="font-size:16px;font-weight:400;">(<?= $bulan['trx']??0 ?> trx)</span></p>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-lg-8">
                        <div class="chart-box mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span style="font-weight:600;color:#3f5bea;font-size:1.08rem">Grafik Penjualan Bulan Ini (<?= date('F Y') ?>)</span>
                            </div>
                            <canvas id="salesChart" style="max-height:340px"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="summary-card" style="min-height:unset">
                            <h4 class="mb-3">Top 5 Produk Terlaris <span style="font-size:15px;font-weight:400;">(<?= date('F Y') ?>)</span></h4>
                            <?php if (count($topProduk)): ?>
                                <ul class="list-group">
                                    <?php foreach($topProduk as $i=>$row): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><?= htmlspecialchars($row['name']) ?></span>
                                            <span class="badge bg-primary rounded-pill"><?= $row['qty'] ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="text-muted">Belum ada data.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header" style="background:#f4f7ff;font-weight:600;font-size:1.09rem;">10 Transaksi Terakhir</div>
                            <div class="table-responsive">
                                <table class="table table-bordered mb-0">
                                    <thead>
                                        <tr>
                                            <th width="60">No</th>
                                            <th>Tanggal</th>
                                            <th>Kasir</th>
                                            <th>Total</th>
                                            <th>Metode</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($trxList)): $i=1; foreach($trxList as $row): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></td>
                                            <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
                                            <td>
                                                <?php
                                                if ($row['pay_method'] === 'tunai') echo '<span class="badge badge-pay badge-tunai">Tunai</span>';
                                                elseif ($row['pay_method'] === 'qris') echo '<span class="badge badge-pay badge-qris">QRIS</span>';
                                                elseif ($row['pay_method'] === 'kartu') echo '<span class="badge badge-pay badge-kartu">Kartu</span>';
                                                else echo '<span class="badge badge-pay badge-lain">'.htmlspecialchars(strtoupper($row['pay_method'])).'</span>';
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; else: ?>
                                        <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mb-4">
                    <div class="col">
                        <div class="alert alert-info" style="font-size:1.09rem;">
                            <ul class="mb-0" style="padding-left:18px;">
                                <li>Kelola transaksi & pantau penjualan cabang secara <b>real-time</b>.</li>
                                <li>Analisis histori transaksi untuk mengetahui <b>produk terlaris</b>.</li>
                                <li>Laporan harian, mingguan, bulanan: data untuk <b>keputusan bisnis lebih tepat</b>.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <footer class="py-4 mt-auto">
            <div class="container-fluid px-4">
                <div class="d-flex align-items-center justify-content-between small">
                    <div class="text-muted">&copy; <?= date('Y') ?> PayNest</div>
                </div>
            </div>
        </footer>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById('salesChart').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Penjualan',
                data: <?= json_encode($data) ?>,
                borderColor: "#6366f1",
                backgroundColor: "rgba(99,102,241,0.08)",
                tension: 0.3,
                pointBackgroundColor: "#6366f1",
                fill: true
            }]
        },
        options: {
            responsive:true, plugins: {legend:{display:false}},
            scales: { y: { beginAtZero: true, ticks: {callback:v=>'Rp '+v.toLocaleString('id-ID')}} }
        }
    });
    // sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function (e) {
            e.preventDefault();
            document.body.classList.toggle('sb-sidenav-toggled');
        });
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>