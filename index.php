<?php
$page = isset($_GET['page']) ? $_GET['page'] : 'includes/PC_Builder.inc.php';

$allowed_pages = [
    'includes/Login.inc.php',
    'includes/Register.inc.php',
    'includes/PC_Builder.inc.php',
    'includes/Manage_Categories.inc.php',
    'includes/Manage_Components.inc.php',
    'includes/Manage_Users.inc.php',
    'includes/Cart.inc.php',
    'includes/Order_History_Admin.inc.php',
    'includes/Order_History.inc.php',
    'includes/To_Build.inc.php',
    'includes/Edit_Component.inc.php',
];

if (!in_array($page, $allowed_pages)) {
    $page = 'includes/PC_Builder.inc.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GamePC</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<header>
    <?php include 'includes/NavBar.inc.php'; ?>
</header>
<div class="main-row">
    <?php if ($user_role === 'admin') : ?>
        <?php $_SESSION['is_admin'] = true; ?>
        <?php include 'includes/Admin_Panel.inc.php'; ?>
        <main class="content-admin">
            <?php include $page; ?>
        </main>
    <?php elseif ($user_role === 'employee') : ?>
        <?php include 'includes/Employee_Panel.inc.php'; ?>
        <main class="content-admin">
            <?php include $page; ?>
        </main>

    <?php elseif ($user_role === null || $user_role === "client") : ?>
        <main class="content">
            <?php include $page; ?>
        </main>
    <?php endif; ?>
</div>

<footer>
    <h4>
        © 2025 GamePC
    </h4>
</footer>
</body>
</html>
