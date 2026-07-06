<?php
session_start();
require '../includes/Connection.inc.php';

$current_user_id = $_SESSION['user_id'] ?? null;

if (isset($_POST['add_user'])) {
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $birth_date = $_POST['birth_date'];
    $city = $_POST['city'];
    $street = $_POST['street'];
    $house_number = $_POST['house_number'];
    $postal_code = $_POST['postal_code'];

    $stmt = $pdo->prepare("INSERT INTO users (first_name, middle_name, last_name, email, password, role, birth_date, city, street, house_number, postal_code)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$first_name, $middle_name, $last_name, $email, $password, $role, $birth_date, $city, $street, $house_number, $postal_code])) {
        $_SESSION['message'] = "<p style='color: green;'>User added successfully.</p>";
    } else {
        $_SESSION['message'] = "<p style='color: red;'>Failed to add user.</p>";
    }
    header("Location: ../index.php?page=includes/Manage_Users.inc.php");
    exit;
}

if (isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $new_role = $_POST['role'];

    if ($current_user_id == $user_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $stmt->execute();
        $admin_count = $stmt->fetchColumn();

        if ($admin_count <= 1 && $new_role !== 'admin') {
            $_SESSION['message'] = "<p style='color: red;'>You cannot change your own role. At least one admin must remain.</p>";
            header("Location: ../index.php?page=includes/Manage_Users.inc.php");
            exit;
        }
    }

    $stmt = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, role=? WHERE user_id=?");
    if ($stmt->execute([$first_name, $last_name, $email, $new_role, $user_id])) {
        $_SESSION['message'] = "<p style='color: green;'>User updated successfully.</p>";
    } else {
        $_SESSION['message'] = "<p style='color: red;'>Failed to update user.</p>";
    }
    header("Location: ../index.php?page=includes/Manage_Users.inc.php");
    exit;
}

if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];

    $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['role'] === 'admin') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $stmt->execute();
        $admin_count = $stmt->fetchColumn();

        if ($admin_count <= 1) {
            $_SESSION['message'] = "<p style='color: red;'>Cannot delete the last admin.</p>";
            header("Location: ../index.php?page=includes/Manage_Users.inc.php");
            exit;
        }
    }

    if ($current_user_id == $user_id) {
        $_SESSION['message'] = "<p style='color: red;'>You cannot delete your own account.</p>";
        header("Location: ../index.php?page=includes/Manage_Users.inc.php");
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    if ($stmt->execute([$user_id])) {
        $_SESSION['message'] = "<p style='color: green;'>User deleted.</p>";
    } else {
        $_SESSION['message'] = "<p style='color: red;'>Failed to delete user.</p>";
    }
    header("Location: ../index.php?page=includes/Manage_Users.inc.php");
    exit;
}
