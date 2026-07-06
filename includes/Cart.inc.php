<?php
require_once 'php/Cart_Functions.php';
require_once 'includes/Connection.inc.php';

$userId = $_SESSION['user_id'] ?? null;
$allBuilds = [];
$allBuildsTotalPrice = 0;

$sql = "SELECT DISTINCT c.category_id
        FROM categories c
        JOIN components comp ON c.category_id = comp.category_id
        WHERE c.is_required = 1 AND comp.stock > 0";
$stmt = $pdo->query($sql);
$requiredCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$requiredCategoryCount = count($requiredCategories);

if ($userId) {
    $builds = getUserCartBuilds($pdo, $userId);
    foreach ($builds as $row) {
        $buildId = $row['build_id'];
        if (!isset($allBuilds[$buildId])) {
            $allBuilds[$buildId] = [
                'components' => [],
                'total_price' => 0,
                'required_selected' => 0,
            ];
        }

        $component = [
            'category_id' => $row['category_id'],
            'category_name' => $row['category_name'],
            'is_required' => $row['is_required'],
            'component' => [
                'component_id' => $row['component_id'],
                'brand' => $row['brand'],
                'model' => $row['model'],
                'price' => $row['price'],
                'image_url' => $row['image_url'] ?? 'https://via.placeholder.com/60'
            ]
        ];

        $allBuilds[$buildId]['components'][] = $component;

        if (!empty($row['price'])) {
            $allBuilds[$buildId]['total_price'] += $row['price'];
            $allBuildsTotalPrice += $row['price'];
        }

        if ($row['is_required'] && in_array($row['category_id'], $requiredCategories)) {
            $allBuilds[$buildId]['required_selected']++;
        }
    }
} else {
    $allBuilds = getGuestCartBuilds($pdo);
    foreach ($allBuilds as $buildId => &$build) {
        if (!is_array($build) || !isset($build['components']) || !is_array($build['components'])) {
            unset($allBuilds[$buildId]);
            continue;
        }

        $requiredSelectedCount = 0;
        $buildTotal = 0;

        foreach ($build['components'] as $comp) {
            $catId = $comp['category_id'];
            if (!empty($comp['component']['price'])) {
                $buildTotal += $comp['component']['price'];
                $allBuildsTotalPrice += $comp['component']['price'];
            }
            if (in_array($catId, $requiredCategories)) {
                $requiredSelectedCount++;
            }
        }

        $build['required_selected'] = $requiredSelectedCount;
        $build['total_price'] = $buildTotal;
    }
}
?>

<?php if (isset($_GET['success']) && $_GET['success'] === 'buildbought'): ?>
    <div style="padding: 10px; background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; margin-bottom: 20px;">
        ✅ Your PC build was successfully purchased!
    </div>
<?php endif; ?>

<h2>Your PC Builds</h2>
<div class="builds-container">
    <?php if (empty($allBuilds)): ?>
        <p>No PC builds in your cart.</p>
    <?php else: ?>
        <?php foreach ($allBuilds as $buildId => $build): ?>
            <div class="pc-cart-container">
                <h3>PC Build #<?= htmlspecialchars($buildId) ?></h3>
                <p><?= $build['required_selected'] ?> / <?= $requiredCategoryCount ?> required components (in stock) selected</p>
                <?php foreach ($build['components'] as $cat): ?>
                    <div class="cart-component-row" style="display: flex; align-items: center; margin-bottom: 10px;">
                        <?php
                        $imageUrl = $cat['component']['image_url'];
                        $brandModel = trim(($cat['component']['brand'] ?? '') . ' ' . ($cat['component']['model'] ?? '')) ?: 'Unknown Component';
                        $price = isset($cat['component']['price']) ? number_format($cat['component']['price'], 2) : '0.00';
                        ?>
                        <img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($brandModel) ?>" style="width: 60px; height: auto; margin-right: 10px;">
                        <div>
                            <strong><?= htmlspecialchars($cat['category_name']) ?>:</strong><br>
                            <?= htmlspecialchars($brandModel) ?><br>
                            <span>€<?= $price ?></span>
                        </div>
                        <form method="GET" action="index.php" style="margin-left: auto;">
                            <input type="hidden" name="page" value="includes/Edit_Component.inc.php">
                            <input type="hidden" name="build_id" value="<?= htmlspecialchars($buildId) ?>">
                            <input type="hidden" name="category_id" value="<?= htmlspecialchars($cat['category_id']) ?>">
                            <button type="submit">Change</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <div>
                    Total Price for this Build: €<?= number_format($build['total_price'], 2) ?>
                </div>
                <form method="POST" action="php/Remove_Build_From_Cart.php" style="margin-top:10px;">
                    <input type="hidden" name="build_id" value="<?= htmlspecialchars($buildId) ?>">
                    <button type="submit" onclick="return confirm('Are you sure you want to remove this build from the cart?');">Remove Build from Cart</button>
                </form>

                <form method="POST" action="php/Buy_Build_From_Cart.php">
                    <input type="hidden" name="build_id" value="<?= htmlspecialchars($buildId) ?>">
                    <button type="submit" <?= ($build['required_selected'] < $requiredCategoryCount) ? 'disabled' : '' ?>>Buy This Build</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<div>
    Total Price of All PC Builds: €<?= number_format($allBuildsTotalPrice, 2) ?>
</div>
