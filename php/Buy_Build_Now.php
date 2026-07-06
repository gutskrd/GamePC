<?php
session_start();
require '../includes/Connection.inc.php';

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'You must be logged in to purchase a build.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}

$selectedComponentsJson = $_POST['build_data'] ?? null;
if (!$selectedComponentsJson) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'No components selected or invalid data.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}

$selectedComponents = json_decode($selectedComponentsJson, true);
if (empty($selectedComponents) || !is_array($selectedComponents)) {
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'No components selected or invalid data.'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}


try {
    $placeholders = implode(',', array_fill(0, count($selectedComponents), '?'));
    $componentIds = array_values($selectedComponents);

    $checkStockStmt = $pdo->prepare("SELECT component_id, stock FROM components WHERE component_id IN ($placeholders)");
    $checkStockStmt->execute($componentIds);
    $stockData = $checkStockStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($stockData as $component) {
        if ($component['stock'] <= 0) {
            $_SESSION['builder_message'] = [
                'type' => 'error',
                'text' => 'Component ID ' . $component['component_id'] . ' is out of stock.'
            ];
            header('Location: ../index.php?page=includes/PC_Builder.inc.php');
            exit;
        }
    }

    $priceStmt = $pdo->prepare("SELECT SUM(price) as total_price FROM components WHERE component_id IN ($placeholders)");
    $priceStmt->execute($componentIds);
    $totalPrice = $priceStmt->fetchColumn();

    $pdo->beginTransaction();

    $buildId = time();
    $buildName = 'Custom Build ' . date('Y-m-d H:i:s');
    $insertBuild = $pdo->prepare("INSERT INTO pc_builds (build_id, user_id, name, total_price, created_at) VALUES (?, ?, ?, ?, NOW())");
    $insertBuild->execute([$buildId, $userId, $buildName, $totalPrice]);

    $insertOrder = $pdo->prepare("INSERT INTO orders (user_id, build_id, total_price, status) VALUES (?, ?, ?, 'pending')");
    $insertOrder->execute([$userId, $buildId, $totalPrice]);
    $orderId = $pdo->lastInsertId();

    $insertItem = $pdo->prepare("INSERT INTO order_items (order_id, component_id) VALUES (?, ?)");
    $decreaseStock = $pdo->prepare("UPDATE components SET stock = stock - 1 WHERE component_id = ?");

    foreach ($componentIds as $componentId) {
        $insertItem->execute([$orderId, $componentId]);
        $decreaseStock->execute([$componentId]);
    }

    $pdo->commit();

    $_SESSION['builder_message'] = ['type' => 'success', 'text' => 'Build purchased successfully!'];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Database error: ' . $e->getMessage()];
    header('Location: ../index.php?page=includes/PC_Builder.inc.php');
    exit;
}
