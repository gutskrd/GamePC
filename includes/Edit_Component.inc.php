<?php
require_once 'includes/Connection.inc.php';

$buildId = $_GET['build_id'] ?? null;
$categoryId = $_GET['category_id'] ?? null;

if (!$buildId || !$categoryId) {
    echo "Missing build or category.";
    exit;
}

// Fetch category name
$catStmt = $pdo->prepare("SELECT name FROM categories WHERE category_id = ?");
$catStmt->execute([$categoryId]);
$categoryName = $catStmt->fetchColumn();

// Fetch components in this category
$compStmt = $pdo->prepare("
    SELECT component_id, brand, model, price, image_url
    FROM components
    WHERE category_id = ? AND stock > 0
");
$compStmt->execute([$categoryId]);
$components = $compStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2 id="title-edit-components">Change Component for <?= htmlspecialchars($categoryName) ?></h2>

<?php if (empty($components)): ?>
    <p>No components available.</p>
<?php else: ?>
    <ul id="change-component-list">
        <?php foreach ($components as $comp): ?>
            <li class="change-component">
                <form class="change-component-form" method="POST" action="php/Update_Component.php">
                    <input type="hidden" name="build_id" value="<?= htmlspecialchars($buildId) ?>">
                    <input type="hidden" name="category_id" value="<?= htmlspecialchars($categoryId) ?>">
                    <input type="hidden" name="component_id" value="<?= htmlspecialchars($comp['component_id']) ?>">
                    <img src="<?= htmlspecialchars($comp['image_url']) ?>" alt="component" style="width:60px; height:auto;">
                    <?= htmlspecialchars("{$comp['brand']} {$comp['model']} - €" . number_format($comp['price'], 2)) ?>
                    <button type="submit">Select</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
