<?php
$errors = [];
if (isset($_GET['errors'])) {
    $errors = json_decode(urldecode($_GET['errors']), true);
}
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : "";
unset($_SESSION['success_message']);

?>

<div class="container">
    <?php if (!empty($errors)) : ?>
        <?php foreach ($errors as $error) : ?>
            <p class="error-messages"><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($success_message)) : ?>
        <p class="success-message"><?php echo htmlspecialchars($success_message); ?></p>
    <?php endif; ?>

    <form method="post" action="php/Register_Process.php">
        <h1 class="box-title">Register</h1>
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
        <button id="register-button" type="submit">Register</button>
        <p>Already have an account? <a href="index.php?page=includes/Login.inc.php">Click here to login</a>.</p>
    </form>
</div>