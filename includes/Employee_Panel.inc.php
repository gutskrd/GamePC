<?php if ($user_role === 'admin' || $user_role === 'client' || $user_role === 'employee') : ?>
    <a href="php/Logout_Process.php" class="logout-btn">Log Out</a>
<?php else : ?>
    <a href="index.php?page=includes/Login.inc.php" class="login-btn">Login</a>
<?php endif; ?>
<div id="admin-bar">
    <h1 id="admin-panel">Employee Panel</h1>
    <a href="index.php?page=includes/Manage_Categories.inc.php" class="manage-btn">Manage Categories</a>
    <a href="index.php?page=includes/Manage_Components.inc.php" class="manage-btn">Manage Components</a>
    <a href="index.php?page=includes/Order_History_Admin.inc.php" class="manage-btn">View Orders</a>
    <a href="index.php?page=includes/To_Build.inc.php" class="manage-btn">To Build</a>
</div>