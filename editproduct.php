<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$id = $_POST['id'] ?? '';
$name = $_POST['name'] ?? '';
$category_id = $_POST['category_id'] ?? '';
$price = $_POST['price'] ?? '';
$stock = $_POST['stock'] ?? '';
$old_image = $_POST['old_image'] ?? 'assets/default-product.png';
$imagePath = $old_image;

// Jika ada file baru diupload
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && $_FILES['image']['size'] > 0) {
    $uploadDir = 'uploads/products/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($ext, $allowed)) {
        $newName = uniqid('prod_', true) . '.' . $ext;
        $target = $uploadDir . $newName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            // Hapus gambar lama jika bukan default
            if ($old_image && $old_image !== 'assets/default-product.png' && file_exists($old_image)) {
                unlink($old_image);
            }
            $imagePath = $target;
        }
    }
}

$stmt = $conn->prepare("UPDATE products SET name=?, category_id=?, price=?, stock=?, image=? WHERE id=?");
$stmt->bind_param('siissi', $name, $category_id, $price, $stock, $imagePath, $id);
$stmt->execute();
$stmt->close();

header("Location: managementproduct.php?msg=edited");
exit();
?>