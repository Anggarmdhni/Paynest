<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }

$id = intval($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$image_path = '';

if ($id && $name) {
    // Ambil path gambar lama
    $res = $conn->query("SELECT image FROM categories WHERE id=$id");
    $old = $res->fetch_assoc();
    $old_img = $old['image'] ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['image']['type'], $allowed_types)) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $dir = 'uploads/categories/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $image_path = $dir . uniqid('cat_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
            if ($old_img && file_exists($old_img)) unlink($old_img);
        }
    } else {
        $image_path = $old_img;
    }

    $stmt = $conn->prepare("UPDATE categories SET name=?, description=?, image=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $description, $image_path, $id);
    $stmt->execute();
    $stmt->close();
}
header("Location: managementcategory.php");
exit();
?>