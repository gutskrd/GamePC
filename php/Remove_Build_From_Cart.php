<?php
session_start();
require '../includes/Connection.inc.php';

$userId = $_SESSION['user_id'] ?? null;
$buildId = $_POST['build_id'] ?? null;

if (!$userId || !$buildId) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'User or Build ID missing.'];
    header('Location: ../index.php?page=includes/Cart.inc.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND build_id = ?");
    $stmt->execute([$userId, $buildId]);

    $stmt2 = $pdo->prepare("DELETE FROM pc_builds WHERE build_id = ? AND user_id = ?");
    $stmt2->execute([$buildId, $userId]);

    $pdo->commit();

    $_SESSION['builder_message'] = ['type' => 'success', 'text' => 'Build removed from cart successfully.'];
    header('Location: ../index.php?page=includes/Cart.inc.php');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Database error: ' . $e->getMessage()];
    header('Location: ../index.php?page=includes/Cart.inc.php');
    exit;
}
