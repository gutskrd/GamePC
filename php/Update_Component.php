<?php
require_once '../includes/Connection.inc.php';
session_start();

$userId = $_SESSION['user_id'] ?? null;
$buildId = $_POST['build_id'] ?? null;
$categoryId = $_POST['category_id'] ?? null;
$componentId = $_POST['component_id'] ?? null;

if (!$userId || !$buildId || !$categoryId || !$componentId) {
    die("Missing required input.");
}

$checkStmt = $pdo->prepare("
    SELECT COUNT(*) FROM cart
    WHERE user_id = ? AND build_id = ? AND category_id = ?
");
$checkStmt->execute([$userId, $buildId, $categoryId]);
$exists = $checkStmt->fetchColumn();

if ($exists) {
    $updateStmt = $pdo->prepare("
        UPDATE cart
        SET component_id = ?
        WHERE user_id = ? AND build_id = ? AND category_id = ?
    ");
    $updateStmt->execute([$componentId, $userId, $buildId, $categoryId]);
} else {
    $insertStmt = $pdo->prepare("
        INSERT INTO cart (user_id, build_id, category_id, component_id)
        VALUES (?, ?, ?, ?)
    ");
    $insertStmt->execute([$userId, $buildId, $categoryId, $componentId]);
}

header("Location: ../index.php?page=includes/Cart.inc.php");
exit;
