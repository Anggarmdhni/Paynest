<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Terima ID produk dari POST (bukan GET, karena tombol hapus pada card kini method="post")
$id = $_POST['id'] ?? '';
if (!$id) {
    header("Location: managementproduct.php");
    exit();
}

// Ambil path gambar produk dari DB
$stmt = $conn->prepare("SELECT image FROM products WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($imagePath);
$stmt->fetch();
$stmt->close();

// Hapus file gambar kalau ada dan bukan gambar default
if ($imagePath && $imagePath !== 'assets/default-product.jpg' && file_exists($imagePath)) {
    unlink($imagePath);
}

// Hapus produk di database
$stmt = $conn->prepare("DELETE FROM products WHERE id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

// Redirect dengan notifikasi
header("Location: managementproduct.php?msg=deleted");
exit();
?>