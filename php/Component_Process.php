<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../includes/Connection.inc.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: ../index.php");
    exit();
}

function uploadImage($fileInputName) {
    $targetDir = "../img/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0755, true);
        file_put_contents(__DIR__.'/debug_log.txt', "[uploadImage] Created directory $targetDir\n", FILE_APPEND);
    }

    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        file_put_contents(__DIR__.'/debug_log.txt', "[uploadImage] No file uploaded or upload error: " . print_r($_FILES[$fileInputName] ?? 'none', true) . "\n", FILE_APPEND);
        return null;
    }

    $fileName = basename($_FILES[$fileInputName]['name']);
    $imageFileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($imageFileType, $allowedTypes)) {
        file_put_contents(__DIR__.'/debug_log.txt', "[uploadImage] Invalid file type: $imageFileType\n", FILE_APPEND);
        return null;
    }

    $targetFilePath = $targetDir . uniqid() . "_" . $fileName;

    if (move_uploaded_file($_FILES[$fileInputName]["tmp_name"], $targetFilePath)) {
        file_put_contents(__DIR__.'/debug_log.txt', "[uploadImage] Upload successful: $targetFilePath\n", FILE_APPEND);
        return substr($targetFilePath, 3);
    }

    file_put_contents(__DIR__.'/debug_log.txt', "[uploadImage] Failed to move uploaded file\n", FILE_APPEND);
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_component'])) {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);

    $imagePath = uploadImage('image');

    $stmt = $pdo->prepare("INSERT INTO components (name, price, stock, brand, model, description, category_id, image_url, created_at, updated_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");

    $success = $stmt->execute([$name, $price, $stock, $brand, $model, $description, $category_id, $imagePath]);

    if ($success) {
        $_SESSION['message'] = "<p class='success-message'>Component added successfully!</p>";
    } else {
        $errorInfo = $stmt->errorInfo();
        $_SESSION['message'] = "<p class='error-message'>Failed to add component: " . htmlspecialchars($errorInfo[2]) . "</p>";
    }

    header("Location: ../index.php?page=includes/Manage_Components.inc.php");
    exit();
}

if (isset($_POST['update_component'])) {
    $component_id = intval($_POST['component_id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);

    if ($stock < 1) {
        $delStmt = $pdo->prepare("DELETE FROM components WHERE component_id = ?");
        $delStmt->execute([$component_id]);
        $_SESSION['message'] = "<p class='success-message'>Component deleted due to stock below 1.</p>";
        header("Location: ../index.php?page=includes/Manage_Components.inc.php");
        exit();
    }

    $image_url = null;
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_url = uploadImage('image');
    }

    $sql = "UPDATE components SET name=?, price=?, stock=?, brand=?, model=?, description=?, category_id=?, updated_at=NOW()";
    $params = [$name, $price, $stock, $brand, $model, $description, $category_id];

    if ($image_url) {
        $sql .= ", image_url=?";
        $params[] = $image_url;
    }

    $sql .= " WHERE component_id=?";
    $params[] = $component_id;

    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute($params);

    if ($success) {
        $_SESSION['message'] = "<p class='success-message'>Component updated successfully!</p>";
    } else {
        $errorInfo = $stmt->errorInfo();
        $_SESSION['message'] = "<p class='error-message'>Failed to update component: " . htmlspecialchars($errorInfo[2]) . "</p>";
    }

    header("Location: ../index.php?page=includes/Manage_Components.inc.php");
    exit();
}

if (isset($_GET['delete_component'])) {
    $component_id = intval($_GET['delete_component']);
    $stmt = $pdo->prepare("DELETE FROM components WHERE component_id = ?");
    $stmt->execute([$component_id]);

    $_SESSION['message'] = "<p class='success-message'>Component deleted successfully!</p>";
    header("Location: ../index.php?page=includes/Manage_Components.inc.php");
    exit();
}
