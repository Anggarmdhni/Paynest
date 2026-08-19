<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);

if ($id) {
    // Cek apakah ada produk dalam kategori ini
    $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($productCount);
    $stmt->fetch();
    $stmt->close();

    if ($productCount > 0) {
        // Tidak bisa hapus, karena masih ada produk dalam kategori ini
        header("Location: managementcategory.php?msg=error_has_products");
        exit();
    }

    // Ambil gambar kategori
    $res = $conn->query("SELECT image FROM categories WHERE id=$id");
    $row = $res->fetch_assoc();
    if ($row && $row['image'] && file_exists($row['image'])) {
        unlink($row['image']);
    }

    // Hapus kategori
    $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: managementcategory.php?msg=category_deleted");
    exit();
}
?>
