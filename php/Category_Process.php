<?php
session_start();
require_once '../includes/Connection.inc.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim(strip_tags($_POST['name']));
    $is_required = isset($_POST['is_required']) ? 1 : 0;

    $check_sql = "SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(:name)";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([':name' => $name]);
    $exists = $check_stmt->fetchColumn();

    if ($exists) {
        $_SESSION['message'] = "<p class='error-messages'>Category already exists!</p>";
    } else {
        $sql = "INSERT INTO categories (name, is_required, created_at, updated_at) VALUES (:name, :is_required, NOW(), NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':name' => $name, ':is_required' => $is_required]);
        $_SESSION['message'] = "<p class='success-message'>Category added successfully!</p>";
    }

    header("Location: ../index.php?page=includes/Manage_Categories.inc.php");
    exit();
}

if (isset($_POST['update_category'])) {
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $is_required = isset($_POST['is_required']) ? 1 : 0;

    $check_sql = "SELECT COUNT(*) FROM categories WHERE name = :name AND category_id != :category_id";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([':name' => $name, ':category_id' => $category_id]);
    $exists = $check_stmt->fetchColumn();

    if ($exists > 0) {
        $_SESSION['message'] = "<p class='error-messages'>This category name already exists.</p>";
    } else {
        $sql = "UPDATE categories SET name = :name, is_required = :is_required, updated_at = NOW() WHERE category_id = :category_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':name' => $name, ':is_required' => $is_required, ':category_id' => $category_id]);
        $_SESSION['message'] = "<p class='success-message'>Category updated successfully!</p>";
    }

    header("Location: ../index.php?page=includes/Manage_Categories.inc.php");
    exit();
}

if (isset($_GET['delete_category'])) {
    $category_id = intval($_GET['delete_category']);

    $sql = "DELETE FROM categories WHERE category_id = :category_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':category_id' => $category_id]);

    $_SESSION['message'] = "<p class='success-message'>Category deleted successfully!</p>";
    header("Location: ../index.php?page=includes/Manage_Categories.inc.php");
    exit();
}

?>
