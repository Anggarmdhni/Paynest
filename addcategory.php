<?php
session_start();
require 'koneksi.php';
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }

$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$image_path = '';

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    if (in_array($_FILES['image']['type'], $allowed_types)) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $dir = 'uploads/categories/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $image_path = $dir . uniqid('cat_') . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
    }
}

if ($name) {
    $stmt = $conn->prepare("INSERT INTO categories (name, description, image) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $description, $image_path);
    $stmt->execute();
    $stmt->close();
}
header("Location: managementcategory.php");
exit();
?>