<?php
session_start();
include '../includes/Connection.inc.php';

$buildId = $_POST['build_id'] ?? null;
$categoryId = $_POST['category_id'] ?? null;

if (!$buildId || !$categoryId) {
    die("Invalid request.");
}

// Get category info
$catStmt = $pdo->prepare("SELECT name FROM categories WHERE category_id = ?");
$catStmt->execute([$categoryId]);
$category = $catStmt->fetch(PDO::FETCH_ASSOC);

// Get all components from this category
$compStmt = $pdo->prepare("SELECT component_id, brand, model, price, image_url FROM components WHERE category_id = ? AND stock > 0");
$compStmt->execute([$categoryId]);
$components = $compStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Select a new <?= htmlspecialchars($category['name']) ?> component</h2>

<?php foreach ($components as $component): ?>
    <div style="border:1px solid #ccc; margin-bottom:10px; padding:10px;">
        <img src="<?= htmlspecialchars($component['image_url']) ?>" alt="Component Image" width="60">
        <strong><?= htmlspecialchars($component['brand'] . ' ' . $component['model']) ?></strong><br>
        Price: €<?= number_format($component['price'], 2) ?>

        <form method="POST" action="Update_Build_Component.php" style="margin-top: 10px;">
            <input type="hidden" name="build_id" value="<?= htmlspecialchars($buildId) ?>">
            <input type="hidden" name="category_id" value="<?= htmlspecialchars($categoryId) ?>">
            <input type="hidden" name="component_id" value="<?= htmlspecialchars($component['component_id']) ?>">
            <button type="submit">Select this component</button>
        </form>
    </div>
<?php endforeach; ?>
