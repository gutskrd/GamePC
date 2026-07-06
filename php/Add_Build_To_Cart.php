<?php
session_start();
require '../includes/Connection.inc.php';

if (!isset($pdo)) {
    die('Database connection not available.');
}

if (empty($_POST['build_data'])) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'No components selected.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}

$newBuildComponents = json_decode($_POST['build_data'], true);
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'You must be logged in to add builds to cart.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}

try {
    $componentIds = array_values($newBuildComponents);
    if (count($componentIds) === 0) {
        throw new Exception('No components selected.');
    }

    $buildsStmt = $pdo->prepare("SELECT DISTINCT build_id FROM cart_items WHERE user_id = ?");
    $buildsStmt->execute([$userId]);
    $userBuildIds = $buildsStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($userBuildIds as $existingBuildId) {
        $compStmt = $pdo->prepare("SELECT category_id, component_id FROM cart_items WHERE user_id = ? AND build_id = ?");
        $compStmt->execute([$userId, $existingBuildId]);
        $existingComponents = $compStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        if (count($existingComponents) === count($newBuildComponents)) {
            ksort($existingComponents);
            ksort($newBuildComponents);

            if ($existingComponents == $newBuildComponents) {
                throw new Exception('This build is already in your cart.');
            }
        }
    }

    $placeholders = implode(',', array_fill(0, count($componentIds), '?'));
    $priceStmt = $pdo->prepare("SELECT SUM(price) as total_price FROM components WHERE component_id IN ($placeholders)");
    $priceStmt->execute($componentIds);
    $totalPrice = $priceStmt->fetchColumn() ?? 0;

    $pdo->beginTransaction();

    $buildName = "Custom Build " . date('Y-m-d H:i:s');
    $insertBuildStmt = $pdo->prepare("
        INSERT INTO pc_builds (user_id, name, total_price, created_at, status, status_updated_at)
        VALUES (?, ?, ?, NOW(), 'pending', NOW())
    ");
    $insertBuildStmt->execute([$userId, $buildName, $totalPrice]);
    $newBuildId = $pdo->lastInsertId();

    if (!$newBuildId) {
        throw new Exception('Failed to retrieve new build ID.');
    }

    $insertCartItemStmt = $pdo->prepare("
        INSERT INTO cart_items (user_id, build_id, category_id, component_id, quantity)
        VALUES (?, ?, ?, ?, 1)
    ");
    foreach ($newBuildComponents as $categoryId => $componentId) {
        $insertCartItemStmt->execute([$userId, $newBuildId, $categoryId, $componentId]);
    }

    $pdo->commit();

    $_SESSION['builder_message'] = ['type' => 'success', 'text' => 'Build added to cart successfully.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Error: ' . $e->getMessage()];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}
