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
$activePage = 'laporan';

// Foto profil
$profileImg = "assets/default.jpg";
if (!empty($user['profile_photo']) && file_exists($user['profile_photo'])) {
    $profileImg = $user['profile_photo'];
}

// Filter rentang waktu
$periode = $_GET['periode'] ?? 'harian';

// Inisialisasi nilai default
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-d');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
$bulan = $_GET['bulan'] ?? date('Y-m');

// Buat query filter dan label berdasarkan periode
if ($periode === 'harian') {

    $tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-d');
    $filterSql = "DATE(t.created_at)='".date('Y-m-d',strtotime($tgl_awal))."'";
    $labelPeriode = date('d M Y',strtotime($tgl_awal));
}
elseif ($periode === 'mingguan') {

    $tgl_awal=$_GET['tgl_awal_mingguan'] ?? date('Y-m-01');
    $tgl_akhir=$_GET['tgl_akhir_mingguan'] ?? date('Y-m-d');

    $filterSql="DATE(t.created_at) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
    $labelPeriode=date('d M',strtotime($tgl_awal))." - ".date('d M Y',strtotime($tgl_akhir));
}
elseif ($periode === 'bulanan') {

    $bulan=$_GET['bulan'] ?? date('Y-m');

    $filterSql="DATE_FORMAT(t.created_at,'%Y-%m')='$bulan'";
    $labelPeriode=date('F Y',strtotime($bulan.'-01'));
}
else { // tahunan

    $tahun=$_GET['tahun'] ?? date('Y');

    $filterSql="YEAR(t.created_at)='$tahun'";
    $labelPeriode=$tahun;
}

// Query total penjualan & transaksi
$trxQ = $conn->query("SELECT COUNT(*) as jumlah, SUM(total) as total FROM transactions t WHERE $filterSql");
$trxData = $trxQ->fetch_assoc();
$totalPenjualan = intval($trxData['total']);
$jumlahTransaksi = intval($trxData['jumlah']);

// Produk terlaris
$topProdukQ = $conn->query(
    "SELECT p.name, SUM(ti.quantity) as qty
     FROM transaction_items ti
     JOIN products p ON p.id = ti.product_id
     JOIN transactions t ON t.id = ti.transaction_id
     WHERE $filterSql
     GROUP BY ti.product_id
     ORDER BY qty DESC LIMIT 5"
);
$topProduk = [];
while ($row = $topProdukQ->fetch_assoc()) $topProduk[] = $row;

// Metode pembayaran terpopuler
$payQ = $conn->query(
    "SELECT pay_method, COUNT(*) as jml
     FROM transactions t WHERE $filterSql
     GROUP BY pay_method
     ORDER BY jml DESC"
);
$payMethod = [];
while ($row = $payQ->fetch_assoc()) $payMethod[] = $row;

// Data penjualan per hari/bulan untuk grafik
$chartLabels = [];
$chartData = [];
if ($periode === 'bulanan') {

    // Grafik harian satu bulan
    $start = strtotime($bulan . '-01');
    $end = strtotime(date('Y-m-t', $start));

    for ($d = $start; $d <= $end; $d += 86400) {
        $label = date('j', $d);
        $chartLabels[] = $label;

        $tgl = date('Y-m-d', $d);

        $res = $conn->query("
            SELECT SUM(total) as total
            FROM transactions t
            WHERE DATE(t.created_at) = '$tgl'
        ");

        $row = $res->fetch_assoc();
        $chartData[] = intval($row['total']);
    }

} elseif ($periode === 'tahunan') {

    for ($m = 1; $m <= 12; $m++) {

        $chartLabels[] = date('M', mktime(0,0,0,$m,1));

        $bln = sprintf('%02d', $m);

        $res = $conn->query("
            SELECT SUM(total) AS total
            FROM transactions t
            WHERE YEAR(t.created_at) = '$tahun'
            AND MONTH(t.created_at) = '$bln'
        ");

        $row = $res->fetch_assoc();
        $chartData[] = intval($row['total']);
    }

} elseif ($periode === 'mingguan') {

    $start = strtotime($tgl_awal);
    $end   = strtotime($tgl_akhir);

    for ($d = $start; $d <= $end; $d += 86400) {

        $label = date('D', $d);
        $chartLabels[] = $label;

        $tgl = date('Y-m-d', $d);

        $res = $conn->query("
            SELECT SUM(total) AS total
            FROM transactions t
            WHERE DATE(t.created_at) = '$tgl'
        ");

        $row = $res->fetch_assoc();
        $chartData[] = intval($row['total']);
    }

} else {

    // Grafik harian (per jam)

    for ($h = 0; $h < 24; $h++) {

        $label = str_pad($h,2,"0",STR_PAD_LEFT).":00";
        $chartLabels[] = $label;

        $res = $conn->query("
            SELECT SUM(total) AS total
            FROM transactions t
            WHERE $filterSql
            AND HOUR(t.created_at) = $h
        ");

        $row = $res->fetch_assoc();
        $chartData[] = intval($row['total']);
    }
}

// List transaksi
$listTrxQ = $conn->query("
    SELECT t.*, u.first_name, u.last_name
    FROM transactions t
    LEFT JOIN users u ON u.id = t.user_id
    WHERE $filterSql
    ORDER BY t.created_at DESC
    LIMIT 100
");
$listTrx = [];
while ($row = $listTrxQ->fetch_assoc()) $listTrx[] = $row;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Laporan Penjualan - PayNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%); }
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
                <h2 class="mb-3" style="color:#3f5bea;font-weight:700">Laporan Penjualan</h2>
                <form method="get" action="report.php" class="mb-4">
                    <div class="row align-items-end g-2">
                        <div class="col-auto">
                            <label class="form-label" style="font-weight:500;">Periode</label>
                            <select name="periode" class="form-select" id="periodeSelect" onchange="periodeChange()">
                                <option value="harian" <?= $periode=='harian'?'selected':'' ?>>Harian</option>
                                <option value="mingguan" <?= $periode=='mingguan'?'selected':'' ?>>Mingguan</option>
                                <option value="bulanan" <?= $periode=='bulanan'?'selected':'' ?>>Bulanan</option>
                                <option value="tahunan" <?= $periode=='tahunan'?'selected':'' ?>>Tahunan</option>
                            </select>
                        </div>
                        <div class="col-auto" id="input-harian" style="<?= $periode!='harian'?'display:none;':'' ?>">
                            <label class="form-label">Tanggal</label>
                            <input type="date" class="form-control" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>">
                        </div>
                       <!-- Bagian MINGGUAN -->
                        <div class="col-auto" id="input-mingguan" style="<?= $periode!='mingguan'?'display:none;':'' ?>">
                            <label class="form-label">Minggu</label>
                            <input type="date" class="form-control" name="tgl_awal_mingguan" value="<?= htmlspecialchars($tgl_awal) ?>">
                            <label class="form-label mt-1">s/d</label>
                            <input type="date" class="form-control" name="tgl_akhir_mingguan" value="<?= htmlspecialchars($tgl_akhir) ?>">
                        </div>

                        <div class="col-auto" id="input-bulanan" style="<?= $periode!='bulanan'?'display:none;':'' ?>">
                            <label class="form-label">Bulan</label>
                            <input type="month" class="form-control" name="bulan" value="<?= isset($_GET['bulan']) ? htmlspecialchars($_GET['bulan']) : date('Y-m') ?>">
                        </div>
                        <div class="col-auto" id="input-tahunan" style="<?= $periode!='tahunan'?'display:none;':'' ?>">
                            <label class="form-label">Tahun</label>
                            <input type="number"
                                class="form-control"
                                name="tahun"
                                min="2020"
                                max="<?= date('Y') ?>"
                                value="<?= $_GET['tahun'] ?? date('Y') ?>">
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Tampilkan</button>
                        </div>
                    </div>
                </form>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Total Penjualan</h4>
                            <p class="mb-0" style="color:#10b981;">Rp <?= number_format($totalPenjualan,0,',','.') ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Jumlah Transaksi</h4>
                            <p class="mb-0" style="color:#6366f1;"><?= $jumlahTransaksi ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card">
                            <h4>Metode Pembayaran Populer</h4>
                            <p class="mb-0">
                                <?php
                                if (count($payMethod)) {
                                    $pm = $payMethod[0]['pay_method'];
                                    $label = '';
                                    if ($pm === 'tunai') $label = '<span class="badge badge-pay badge-tunai">Tunai</span>';
                                    elseif ($pm === 'qris') $label = '<span class="badge badge-pay badge-qris">QRIS</span>';
                                    else $label = '<span class="badge badge-pay badge-lain">'.htmlspecialchars(strtoupper($pm)).'</span>';
                                    echo $label . " <span style='font-size:14px;'>(".$payMethod[0]['jml']." trx)</span>";
                                } else {
                                    echo "-";
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-lg-8">
                        <div class="chart-box mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-weight:600;color:#3f5bea;font-size:1.08rem">Grafik Penjualan (<?= $labelPeriode ?>)</span>
                            </div>
                            <canvas id="salesChart" style="max-height:340px"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="summary-card" style="min-height:unset">
                            <h4 class="mb-3">Top Produk Terlaris</h4>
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
                <div class="card mb-5">
                    <div class="card-header" style="background:#f4f7ff;font-weight:600;font-size:1.09rem;">Daftar Transaksi (<?= $labelPeriode ?>)</div>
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
                                <?php if(count($listTrx)): $i=1; foreach($listTrx as $row): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></td>
                                    <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
                                    <td>
                                        <?php
                                        if ($row['pay_method'] === 'tunai') echo '<span class="badge badge-pay badge-tunai">Tunai</span>';
                                        elseif ($row['pay_method'] === 'qris') echo '<span class="badge badge-pay badge-qris">QRIS</span>';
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
function periodeChange(){

    const p=document.getElementById("periodeSelect").value;

    document.getElementById("input-harian").style.display =
        p=="harian"?"block":"none";

    document.getElementById("input-mingguan").style.display =
        p=="mingguan"?"block":"none";

    document.getElementById("input-bulanan").style.display =
        p=="bulanan"?"block":"none";

    document.getElementById("input-tahunan").style.display =
        p=="tahunan"?"block":"none";

}

// Chart.js grafik
document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById('salesChart').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Penjualan',
                data: <?= json_encode($chartData) ?>,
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
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/scripts.js"></script>
</body>
</html> 