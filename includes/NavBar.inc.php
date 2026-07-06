<?php
session_start();
include 'includes/Connection.inc.php';

$user_role = $_SESSION['role'] ?? null;
?>

<nav class="navbar">
    <a href="index.php" class="logo"><h2>GamePC</h2></a>

    <div class="icons">
        <?php if ($user_role === 'admin' || $user_role === 'client' || $user_role === 'employee') : ?>
            <a href="index.php?page=includes/Order_History.inc.php" class="login-btn">Order History</a>
            <a href="php/Logout_Process.php" class="logout-btn">Log Out</a>
        <?php else : ?>
            <a href="index.php?page=includes/Login.inc.php" class="login-btn">Login</a>
        <?php endif; ?>
        <a href="index.php?page=includes/Cart.inc.php" class="cart-icon"><img src="img/cart-icon.png" alt="Cart"></a>
    </div>
</nav>
