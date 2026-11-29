<?php 
session_start();

$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];
$active_form = $_SESSION['active_form'] ?? 'login';

// Only unset error messages, keep login session intact
unset($_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form']);

function showError($error) {
    return !empty($error) ? "<p class='error-message'>$error</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Register</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="container">
        <div class="form-box <?php echo isActiveForm('login', $active_form); ?>" id="login-form">
            <form action="login_register.php" method="post">
                <h2>Login</h2>
                <?php echo showError($errors['login']); ?>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required autocomplete="off">
                <button type="submit" name="login">Login</button>
                <p>Don't have an Account? <a href="#" onclick="showForm('Register-form')">Register</a></p>
            </form>
        </div>

        <div class="form-box <?php echo isActiveForm('register', $active_form); ?>" id="Register-form">
            <form action="login_register.php" method="post">
                <h2>Register</h2>
                <h4>Register as a customer.</h4>
                <?php echo showError($errors['register']); ?>
                <input type="text" name="fname" placeholder="First Name" required>
                <input type="text" name="lname" placeholder="Last Name" required>
                <input type="text" name="p-number" placeholder="Phone Number" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="text" name="address" placeholder="Address" required>
                <input type="password" name="password" placeholder="Password" required autocomplete="off">
                <!-- <select name="role" required>
                    <option value="customer">Customer</option>
                    <option value="admin">Admin</option>
                </select> -->
                <button type="submit" name="register">Register</button>
                <p>Already have an Account? <a href="#" onclick="showForm('login-form')">Login</a></p>
            </form>
        </div>
    </div>
    <script src="js/login.js"></script>
</body>
</html>
