<?php if (isset($_SESSION['message'])): ?>
    <?= $_SESSION['message']; unset($_SESSION['message']); ?>
<?php endif; ?>
<div class="container">
    <h2>Add New PC Category</h2>

    <form method="POST" action="php/Category_Process.php">
        <div class="form-group">
            <label>Category Name:</label>
            <input type="text" name="name" placeholder="e.g., CPU, GPU..." required>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_required" checked> Is Required?</label>
        </div>
        <button type="submit" id="add-btn" name="add_category">Add Category</button>
    </form>
</div>

<h2 class="manage-page-title">Manage PC Categories</h2>

<div class="manage-container">
    <table class="manage-table">
        <thead>
        <tr>
            <th>Name</th>
            <th>Is Required</th>
            <th>Created At</th>
            <th>Updated At</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_id DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
            ?>
            <tr>
                <form method="POST" action="php/Category_Process.php">
                    <td>
                        <input type="text" name="name" value="<?= htmlspecialchars($row['name']); ?>" required>
                    </td>
                    <td>
                        <input type="checkbox" name="is_required" <?= $row['is_required'] ? 'checked' : ''; ?>>
                    </td>
                    <td><?= $row['created_at']; ?></td>
                    <td><?= $row['updated_at']; ?></td>
                    <td>
                        <input type="hidden" name="category_id" value="<?= $row['category_id']; ?>">
                        <div class="action-buttons">
                            <button type="submit" name="update_category" class="edit-button">Save</button>
                            <a href="php/Category_Process.php?delete_category=<?= $row['category_id']; ?>" class="delete-button" onclick="return confirm('Are you sure?')">Delete</a>
                        </div>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
