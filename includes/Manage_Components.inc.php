<?php
if (isset($_SESSION['message'])) {
    echo $_SESSION['message'];
    unset($_SESSION['message']);
}

require_once 'Connection.inc.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="container">
    <h2>Add New PC Component</h2>

    <form method="POST" action="php/Component_Process.php" enctype="multipart/form-data">
        <div class="form-group">
            <?php
            file_put_contents(__DIR__ . '/debug_log.txt', "[Add Form Display] POST: " . print_r($_POST, true) . "\n", FILE_APPEND);
            ?>
            <label>Category:</label>
            <select name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['category_id']; ?>"><?= htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group"><label>Name:</label><input type="text" name="name" required></div>
        <div class="form-group"><label>Description:</label><textarea name="description" rows="4"></textarea></div>

        <div class="form-group"><label>Price (€):</label><input type="number" step="0.01" name="price" required></div>
        <div class="form-group"><label>Stock:</label><input type="number" name="stock" required></div>
        <div class="form-group"><label>Brand:</label><input type="text" name="brand"></div>
        <div class="form-group"><label>Model:</label><input type="text" name="model"></div>

        <div class="form-group">
            <label>Upload Image (optional):</label>
            <input type="file" name="image" accept="image/*" onchange="previewImage(event)">
            <img id="imagePreview" src="" alt="Image Preview" style="max-width: 200px; margin-top: 10px; display: none;">
        </div>

        <button type="submit" name="add_component">Add Component</button>
    </form>
</div>

<h2 class="manage-page-title">Manage PC Components</h2>

<div class="components-wrapper">
    <?php foreach ($categories as $cat): ?>
        <?php
        $stmt = $pdo->prepare("SELECT * FROM components WHERE category_id = ? ORDER BY created_at DESC");
        $stmt->execute([$cat['category_id']]);
        $components = $stmt->fetchAll();

        if (count($components) === 0) continue;
        ?>
        <div class="category-section">
            <h3><?= htmlspecialchars($cat['name']); ?></h3>
            <div class="component-row">
                <?php foreach ($components as $component): ?>
                    <div class="component-card">
                        <form method="POST" action="php/Component_Process.php" enctype="multipart/form-data" onsubmit="return checkStockBeforeSubmit(this)">
                            <input type="hidden" name="component_id" value="<?= $component['component_id']; ?>">
                            <?php
                            file_put_contents(__DIR__ . '/debug_log.txt', "[Edit Form Display] POST: " . print_r($_POST, true) . "\n", FILE_APPEND);
                            ?>

                            <?php if ($component['image_url']): ?>
                                <img src="img/<?= htmlspecialchars(basename($component['image_url'])); ?>" alt="Component Image" class="component-img" style="max-width:150px; display:block; margin-bottom:10px;">
                            <?php endif; ?>

                            <div class="form-group"><label>Name:</label><input type="text" name="name" value="<?= htmlspecialchars($component['name']); ?>" required></div>
                            <div class="form-group"><label>Brand:</label><input type="text" name="brand" value="<?= htmlspecialchars($component['brand']); ?>"></div>
                            <div class="form-group"><label>Model:</label><input type="text" name="model" value="<?= htmlspecialchars($component['model']); ?>"></div>
                            <div class="form-group"><label>Description:</label><textarea name="description" rows="4"><?= htmlspecialchars($component['description']); ?></textarea></div>
                            <div class="form-group"><label>Price (€):</label><input type="number" step="0.01" name="price" value="<?= $component['price']; ?>" required></div>
                            <div class="form-group"><label>Stock:</label><input type="number" name="stock" value="<?= $component['stock']; ?>" required></div>

                            <div class="form-group">
                                <label>Upload New Image (optional):</label>
                                <input type="file" name="image" accept="image/*" onchange="previewEditImage(event, <?= $component['component_id']; ?>)">
                                <img id="editImagePreview<?= $component['component_id']; ?>" src="" alt="New Image Preview" style="max-width: 150px; margin-top: 10px; display: none;">
                            </div>

                            <div class="form-group">
                                <label>Category:</label>
                                <select name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat_option): ?>
                                        <option value="<?= $cat_option['category_id']; ?>"
                                            <?= $cat_option['category_id'] == $component['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat_option['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="action-buttons">
                                <button type="submit" name="update_component" class="edit-button">Save</button>
                                <a href="php/Component_Process.php?delete_component=<?= $component['component_id']; ?>" class="delete-button" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
    function previewImage(event) {
        const input = event.target;
        const preview = document.getElementById('imagePreview');

        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }

            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewEditImage(event, id) {
        const input = event.target;
        const preview = document.getElementById('editImagePreview' + id);

        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }

            reader.readAsDataURL(input.files[0]);
        }
    }

    function checkStockBeforeSubmit(form) {
        const stockInput = form.querySelector('input[name="stock"]');
        if (parseInt(stockInput.value) < 1) {
            return confirm("Stock is below 1. Do you want to delete this component?");
        }
        return true;
    }
</script>
