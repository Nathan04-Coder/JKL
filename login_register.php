<?php
session_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'LOGIN/db_connect.php';
require_once 'LOGIN/Auth.php';

$db = new Database();
$conn = $db->getConnection();
if (!$conn) {
    die("Database connection failed.");
}

$auth = new Auth($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        if ($auth->login($_POST['email'], $_POST['password'])) {
            // Fetch user details and store in session
            $stmt = $conn->prepare("SELECT user_id, user_fname, user_lname, user_email_add, user_phone_num, user_role FROM USERS WHERE user_email_add = ?");
            $stmt->execute([$_POST['email']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && is_array($user)) {
                $_SESSION['user_id'] = $user['user_id'] ?? null;
                $_SESSION['user_name'] = ($user['user_fname'] ?? '') . ' ' . ($user['user_lname'] ?? '');
                $_SESSION['user_email'] = $user['user_email_add'] ?? null;
                $_SESSION['user_phone'] = $user['user_phone_num'] ?? '';
                // Role is already set by Auth::login(), but we can confirm it
                if (!isset($_SESSION['user_role'])) {
                    $_SESSION['user_role'] = $user['user_role'] ?? 'customer';
                }
            } else {
                die("User not found after successful login.");
            }

            // Redirect based on user role
            if (strtolower($_SESSION['user_role']) === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: CUSTOMER/customer.php"); 
            }
            exit();
        } else {
            $_SESSION['login_error'] = $auth->getErrors()['login'] ?? 'Invalid email or password.';
            $_SESSION['active_form'] = 'login';
            header("Location: login.php");
            exit();
        }
    }

    if (isset($_POST['register'])) {
        if ($auth->register($_POST)) {
            $_SESSION['register_success'] = "Registration successful. You can now log in.";
            $_SESSION['active_form'] = 'login';
            header("Location: login.php");
            exit();
        } else {
            $_SESSION['register_error'] = $auth->getErrors()['register'] ?? 'Registration failed.';
            $_SESSION['active_form'] = 'register';
            header("Location: login.php");
            exit();
        }
    }
}
?>