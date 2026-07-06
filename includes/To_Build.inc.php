<?php
require_once 'includes/Connection.inc.php';

$validStatuses = ['pending', 'assembling', 'assembled', 'shipped', 'delivered', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['build_id'], $_POST['new_status'])) {
    $buildId = intval($_POST['build_id']);
    $newStatus = $_POST['new_status'];

    if (in_array($newStatus, $validStatuses)) {
        $updateStmt = $pdo->prepare("UPDATE pc_builds SET status = ?, status_updated_at = NOW() WHERE build_id = ?");
        $updateStmt->execute([$newStatus, $buildId]);

        $updateOrdersStmt = $pdo->prepare("UPDATE orders SET status = ? WHERE build_id = ?");
        $updateOrdersStmt->execute([$newStatus, $buildId]);
    }

    header("Location: index.php?page=includes/To_Build.inc.php");
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT pb.build_id, pb.name, pb.user_id, pb.total_price, pb.status, u.first_name, u.last_name
        FROM pc_builds pb
        JOIN users u ON pb.user_id = u.user_id
        ORDER BY pb.build_id DESC
    ");
    $stmt->execute();
    $builds = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error fetching builds: " . $e->getMessage();
    exit;
}
?>

<h2>All Builds</h2>

<?php if (empty($builds)): ?>
    <p>No builds available.</p>
<?php else: ?>
    <?php foreach ($builds as $build): ?>
        <div class="build-box" style="border:1px solid #ccc; padding:15px; margin-bottom:20px;">
            <form method="POST" style="margin-bottom:15px;">
                <input type="hidden" name="build_id" value="<?= $build['build_id'] ?>">
                <label for="status_<?= $build['build_id'] ?>" style="font-weight:bold;">Current Status: </label>
                <select id="status_<?= $build['build_id'] ?>" name="new_status" required>
                    <?php foreach ($validStatuses as $statusOption): ?>
                        <option value="<?= $statusOption ?>" <?= $build['status'] === $statusOption ? 'selected' : '' ?>>
                            <?= ucfirst($statusOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" style="margin-left:10px;">Update Status</button>
            </form>

            <h3><?= htmlspecialchars($build['name']) ?> (Build #<?= $build['build_id'] ?>)</h3>
            <p>Client: <?= htmlspecialchars($build['first_name'] . ' ' . $build['last_name']) ?></p>
            <p>Total Price: €<?= number_format($build['total_price'], 2) ?></p>

            <h4>Components:</h4>
            <ul style="list-style:none; padding-left:0;">
                <?php
                $orderIdsStmt = $pdo->prepare("SELECT order_id FROM orders WHERE build_id = ?");
                $orderIdsStmt->execute([$build['build_id']]);
                $orderIds = $orderIdsStmt->fetchAll(PDO::FETCH_COLUMN);

                if (!$orderIds) {
                    echo '<li>No components found.</li>';
                } else {
                    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

                    $componentsStmt = $pdo->prepare("
                        SELECT c.name, c.brand, c.model, c.price, c.image_url, oi.quantity
                        FROM order_items oi
                        JOIN components c ON oi.component_id = c.component_id
                        WHERE oi.order_id IN ($placeholders)
                    ");
                    $componentsStmt->execute($orderIds);
                    $components = $componentsStmt->fetchAll(PDO::FETCH_ASSOC);

                    if (!$components) {
                        echo '<li>No components found.</li>';
                    } else {
                        foreach ($components as $comp): ?>
                            <li style="margin-bottom: 15px; display: flex; align-items: center;">
                                <?php if (!empty($comp['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($comp['image_url']) ?>" alt="<?= htmlspecialchars($comp['name']) ?>" style="width: 80px; height: 80px; object-fit: contain; border: 1px solid #ddd; margin-right: 15px; padding: 5px;">
                                <?php else: ?>
                                    <div style="width: 80px; height: 80px; background: #eee; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; color: #999; margin-right: 15px;">
                                        No Image
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <strong><?= htmlspecialchars("{$comp['brand']} {$comp['model']} ({$comp['name']})") ?></strong><br>
                                    Quantity: <?= (int)$comp['quantity'] ?><br>
                                    Price each: €<?= number_format($comp['price'], 2) ?><br>
                                </div>
                            </li>
                        <?php
                        endforeach;
                    }
                }
                ?>
            </ul>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
