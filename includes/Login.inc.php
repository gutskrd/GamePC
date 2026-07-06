<div class="login-box">
    <h1 class="box-title">Login</h1>
    <?php
    $errors = [];
    if (isset($_GET['errors'])) {
        $errors = json_decode(urldecode($_GET['errors']), true);
    }
    ?>

    <?php if (!empty($errors)) : ?>
        <?php foreach ($errors as $error) : ?>
            <h4 class="error-messages"><?php echo htmlspecialchars($error); ?></h4>
        <?php endforeach; ?>
    <?php endif; ?>

    <form action="php/Login_Process.php" method="POST">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Log In</button>
        <p>Don't have an account yet? <br><a href="index.php?page=includes/Register.inc.php">Click here to Sign Up</a>.</p>
    </form>
</div>