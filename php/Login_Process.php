<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST['email']) || empty($_POST['password'])) {
        $errors = ["Please enter both email and password."];
        $error_string = urlencode(json_encode($errors));
        header("Location: ../index.php?page=includes/Login.inc.php&errors=$error_string");
        exit();
    }

    $email = $_POST['email'];
    $password = $_POST['password'];

    try {

        $pdo = new PDO("mysql:host=localhost;dbname=gamepc", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = "SELECT user_id, email, role, password FROM users WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            header("Location: ../index.php");
            exit();
        } else {
            $errors = ["Invalid email or password."];
            $error_string = urlencode(json_encode($errors));
            header("Location: ../index.php?page=includes/Login.inc.php&errors=$error_string");
            exit();
        }
    } catch (PDOException $e) {
        $errors = ["Database error: " . $e->getMessage()];
        $error_string = urlencode(json_encode($errors));
        header("Location: ../index.php?page=includes/Login.inc.php&errors=$error_string");
        exit();
    }
} else {
    header("Location: ../index.php?page=includes/Login.inc.php");
    exit();
}
