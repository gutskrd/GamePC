<?php
$current_user_id = $_SESSION['user_id'] ?? null;
?>
<?php if (isset($_SESSION['message'])): ?>
    <?= $_SESSION['message']; unset($_SESSION['message']); ?>
<?php endif; ?>
<div class="container">
    <h2>Add New User</h2>

    <form method="POST" action="php/User_Process.php">

        <div class="form-group">
            <label for="role">Role:</label>
            <select name="role" required>
                <option value="client">Client</option>
                <option value="admin">Admin</option>
                <option value="employee">Employee</option>
            </select>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Enter your email"  required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-container">
                <input type="password" id="password" name="password" placeholder="Create a password" minlength="8" required>
            </div>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="password-container">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
            </div>
        </div>
        <div class="row">
            <div class="form-name-group">
                <label for="firstName">First Name</label>
                <input type="text" class="inputField" name="first_name" placeholder="Enter your first name" required>
            </div>
            <div class="form-name-group">
                <label for="middleName">Middle Name</label>
                <input type="text" class="inputField" name="middle_name" placeholder="Enter your middle name">
            </div>
            <div class="form-name-group">
                <label for="lastName">Last Name</label>
                <input type="text" class="inputField" name="last_name" placeholder="Enter your last name" required>
            </div>
        </div>
        <div class="row">
            <div class="form-address-group">
                <label for="houseNumber">House Number</label>
                <input type="text" class="inputField" id="houseNumber" name="house_number" placeholder="e.g. 7b"  required>
            </div>
            <div class="form-address-group">
                <label for="street">Street</label>
                <input type="text" class="inputField" id="street" name="street" placeholder="Enter your street name" required>
            </div>
            <div class="form-address-group">
                <label for="city">City</label>
                <input type="text" class="inputField" id="city" name="city" placeholder="Enter your city" required>
            </div>
        </div>
        <div class="form-group">
            <label for="postal_code">Postal Code</label>
            <input type="text" name="postal_code" id="postal_code" required
                   pattern="^[1-9][0-9]{3}\s?[A-Za-z]{2}$"
                   title="Please enter a valid Dutch postal code (e.g., 1234 AB)"
                   placeholder="1234 AB">
        </div>
        <div class="form-group">
            <label for="birth_date">Birth Date</label>
            <input type="date" name="birth_date" id="birth_date" required
                   min="1900-01-01"
                   max="<?= date('Y-m-d', strtotime('-13 year')) ?>">
        </div>
        <button type="submit" name="add_user">Add User</button>
    </form>
</div>


<hr>

<h2 class="manage-page-title">Manage Users</h2>

<div class="manage-container">
    <table class="manage-table">
        <thead>
        <tr>
            <th>First Name</th>
            <th>Middle name</th>
            <th>Last Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $stmt = $pdo->query("SELECT * FROM users ORDER BY user_id DESC");
        while ($user = $stmt->fetch(PDO::FETCH_ASSOC)):
            ?>
            <tr>
                <form method="POST" action="php/User_Process.php">
                    <td>
                        <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']); ?>" required>
                    </td>
                    <td>
                        <input type="text" name="middle_name" value="<?= htmlspecialchars($user['middle_name']); ?>" required>
                    </td>
                    <td>
                        <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']); ?>" required>
                    </td>
                    <td>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>
                    </td>
                    <td>
                        <select name="role" required <?= $current_user_id == $user['user_id'] ? 'disabled' : '' ?>>
                            <option value="client" <?= $user['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="employee" <?= $user['role'] === 'employee' ? 'selected' : '' ?>>Employee</option>
                        </select>
                        <?php if ($current_user_id == $user['user_id']): ?>
                            <input type="hidden" name="role" value="<?= $user['role'] ?>">
                        <?php endif; ?>

                    </td>
                    <td>
                        <input type="hidden" name="user_id" value="<?= $user['user_id']; ?>">
                        <div class="action-buttons">
                            <button type="submit" name="update_user" class="edit-button">Save</button>
                            <a href="php/User_Process.php?delete_user=<?= $user['user_id']; ?>" class="delete-button" onclick="return confirm('Are you sure?')">Delete</a>
                        </div>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
