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

    $stmt = $pdo->prepare("SELECT component_id, quantity FROM cart_items WHERE user_id = ? AND build_id = ?");
    $stmt->execute([$userId, $buildId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$cartItems) {
        $pdo->rollBack();
        $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Build not found in cart.'];
        header('Location: ../index.php?page=includes/Cart.inc.php');
        exit;
    }

    $totalPrice = 0;
    $compStmt = $pdo->prepare("SELECT price, stock FROM components WHERE component_id = ?");

    foreach ($cartItems as $item) {
        $compStmt->execute([$item['component_id']]);
        $component = $compStmt->fetch(PDO::FETCH_ASSOC);

        if (!$component) {
            $pdo->rollBack();
            $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Component not found in database.'];
            header('Location: ../index.php?page=includes/Cart.inc.php');
            exit;
        }

        if ($component['stock'] < $item['quantity']) {
            $pdo->rollBack();
            $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Component out of stock or insufficient quantity.'];
            header('Location: ../index.php?page=includes/Cart.inc.php');
            exit;
        }

        $totalPrice += $component['price'] * $item['quantity'];
    }

    $insertOrder = $pdo->prepare("INSERT INTO orders (user_id, build_id, order_date, total_price, status) VALUES (?, ?, NOW(), ?, 'pending')");
    $insertOrder->execute([$userId, $buildId, $totalPrice]);
    $orderId = $pdo->lastInsertId();

    if (!$orderId) {
        throw new Exception("Failed to insert order.");
    }

    $insertOrderItem = $pdo->prepare("INSERT INTO order_items (order_id, component_id, quantity) VALUES (?, ?, ?)");
    $updateStock = $pdo->prepare("UPDATE components SET stock = stock - ? WHERE component_id = ?");

    foreach ($cartItems as $item) {
        $insertOrderItem->execute([$orderId, $item['component_id'], $item['quantity']]);
        $updateStock->execute([$item['quantity'], $item['component_id']]);
    }

    $deleteCart = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND build_id = ?");
    $deleteCart->execute([$userId, $buildId]);

    $pdo->commit();

    error_log("Build purchased successfully: user_id=$userId, build_id=$buildId");
    $_SESSION['builder_message'] = ['type' => 'success', 'text' => 'Build purchased successfully.'];
    header('Location: ../index.php?page=includes/Cart.inc.php&success=buildbought');
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Buy Build Error: " . $e->getMessage());
    $_SESSION['builder_message'] = ['type' => 'error', 'text' => 'Error: ' . $e->getMessage()];
    header('Location: ../index.php?page=includes/Cart.inc.php');
    exit;
}
