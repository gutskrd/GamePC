<?php
require_once 'Connection.inc.php';

$orders = [];
$orderIds = [];

if (isset($_SESSION['user_id'])) {
    // === LOGGED-IN USER ===
    $userId = $_SESSION['user_id'];

    $sqlOrders = "
        SELECT 
            o.order_id,
            o.order_date,
            o.status,
            o.total_price,
            pb.name AS build_name,
            u.first_name,
            u.middle_name,
            u.last_name,
            u.email
        FROM orders o
        JOIN pc_builds pb ON o.build_id = pb.build_id
        JOIN users u ON pb.user_id = u.user_id
        WHERE pb.user_id = ?
        ORDER BY o.order_date DESC, o.order_id;
    ";

    $stmtOrders = $pdo->prepare($sqlOrders);
    $stmtOrders->execute([$userId]);
    $results = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        $orderId = $row['order_id'];
        $fullName = trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']);

        $orders[$orderId] = [
            'user' => [
                'name' => $fullName,
                'email' => $row['email']
            ],
            'build_name' => $row['build_name'],
            'order_date' => $row['order_date'],
            'status' => $row['status'],
            'total_price' => $row['total_price'],
            'components' => []
        ];

        $orderIds[] = $orderId;
    }

    // Fetch all components for these orders
    if (!empty($orderIds)) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $sqlComponents = "
            SELECT 
                oi.order_id,
                oi.quantity,
                c.component_id,
                c.name AS component_name,
                c.image_url,
                c.price
            FROM order_items oi
            JOIN components c ON oi.component_id = c.component_id
            WHERE oi.order_id IN ($placeholders)
            ORDER BY oi.order_id, c.name;
        ";

        $stmtComponents = $pdo->prepare($sqlComponents);
        $stmtComponents->execute($orderIds);
        $componentResults = $stmtComponents->fetchAll(PDO::FETCH_ASSOC);

        foreach ($componentResults as $comp) {
            $orders[$comp['order_id']]['components'][] = [
                'component_id' => $comp['component_id'],
                'name' => $comp['component_name'],
                'image_url' => $comp['image_url'],
                'quantity' => $comp['quantity'],
                'price' => $comp['price']
            ];
        }
    }

} elseif (isset($_SESSION['guest_orders']) && is_array($_SESSION['guest_orders'])) {
    // === GUEST USER ===
    foreach ($_SESSION['guest_orders'] as $guestOrderId => $orderData) {
        $orders[$guestOrderId] = [
            'user' => [
                'name' => 'Guest',
                'email' => 'Not registered'
            ],
            'build_name' => $orderData['build_name'] ?? 'Custom Build',
            'order_date' => $orderData['order_date'] ?? date('Y-m-d'),
            'status' => $orderData['status'] ?? 'Pending',
            'total_price' => $orderData['total_price'] ?? 0,
            'components' => $orderData['components'] ?? []
        ];
    }
}
?>

<h2>My Order History</h2>
<div class="orders-container">
    <?php if (empty($orders)): ?>
        <p>No orders found.</p>
    <?php else: ?>
        <?php foreach ($orders as $orderId => $order): ?>
            <div class="order-card" style="border: 1px solid #ccc; margin-bottom: 20px; padding: 10px;">
                <h3>Order #<?= htmlspecialchars($orderId) ?> | <?= htmlspecialchars(ucfirst($order['status'])) ?></h3>
                <p><strong>Customer:</strong> <?= htmlspecialchars($order['user']['name']) ?> (<?= htmlspecialchars($order['user']['email']) ?>)</p>
                <p><strong>Build:</strong> <?= htmlspecialchars($order['build_name']) ?></p>
                <p><strong>Order Date:</strong> <?= htmlspecialchars($order['order_date']) ?></p>
                <p><strong>Total Price:</strong> €<?= number_format($order['total_price'], 2) ?></p>

                <h4>Components:</h4>
                <?php if (empty($order['components'])): ?>
                    <p>No components found for this order.</p>
                <?php else: ?>
                    <ul style="list-style: none; padding-left: 0;">
                        <?php foreach ($order['components'] as $comp): ?>
                            <li style="margin-bottom: 10px; display: flex; align-items: center;">
                                <?php if (!empty($comp['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($comp['image_url']) ?>" alt="<?= htmlspecialchars($comp['name']) ?>" style="width: 80px; height: 80px; object-fit: contain; margin-right: 15px; border: 1px solid #ddd; padding: 5px;">
                                <?php else: ?>
                                    <div style="width: 80px; height: 80px; background: #eee; display: inline-block; margin-right: 15px; text-align:center; line-height:80px; color:#999;">No Image</div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= htmlspecialchars($comp['name']) ?></strong><br>
                                    Quantity: <?= (int)$comp['quantity'] ?><br>
                                    Price each: €<?= number_format($comp['price'], 2) ?><br>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
