<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $house_number = trim($_POST['house_number']);
    $street = trim($_POST['street']);
    $city = trim($_POST['city']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $postal_code = trim($_POST['postal_code']);
    $birth_date = trim($_POST['birth_date']);

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password) || empty($house_number) || empty($street) || empty($city) || empty($postal_code) || empty($birth_date)) {
        $errors[] = "All required fields must be filled.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (!preg_match('/^[1-9][0-9]{3}\s?[A-Z]{2}$/', $postal_code)) {
        $errors[] = "Invalid postal code format.";
    }

    if (!preg_match('/^\d+.*$/', $house_number)) {
        $errors[] = "House number must start with a number (e.g., 12A, 5B, 24-2).";
    }

    try {
        $pdo = new PDO("mysql:host=localhost;dbname=gamepc", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $check_sql = "SELECT COUNT(*) FROM users WHERE email = :email";
        $stmt_check = $pdo->prepare($check_sql);
        $stmt_check->execute([':email' => $email]);

        if ($stmt_check->fetchColumn() > 0) {
            $errors[] = "Email already exists.";
        }

        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (first_name, middle_name, last_name, email, house_number, street, city, postal_code, birth_date, password, role) 
                    VALUES (:first_name, :middle_name, :last_name, :email, :house_number, :street, :city, :postal_code, :birth_date, :password, 'client')";
            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':first_name' => $first_name,
                ':middle_name' => $middle_name,
                ':last_name' => $last_name,
                ':email' => $email,
                ':house_number' => $house_number,
                ':street' => $street,
                ':city' => $city,
                ':postal_code' => $postal_code,
                ':birth_date' => $birth_date,
                ':password' => $hashed_password
            ]);

            $_SESSION['success_message'] = "User registered successfully.";

            header("Location: ../index.php?page=php/Login.inc.php");
            exit();
        }
    } catch (PDOException $e) {
        $errors[] = "Database error: " . $e->getMessage();
    }

    if (!empty($errors)) {
        $error_string = urlencode(json_encode($errors));
        header("Location: ../index.php?page=includes/Register.inc.php&errors=$error_string");
    }
}
