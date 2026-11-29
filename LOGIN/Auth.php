<?php
class Auth {
    private $conn;
    private $errors = [];

    public function __construct($conn = null) {
        if ($conn === null) {
            $db = new Database();
            $this->conn = $db->getConnection();
        } else {
            $this->conn = $conn;
        }
    }

    // Use in order.php
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    // Use in user.php and login_register.php
    public function login($email, $password) {
        $email = strtolower(trim($email));
        
        $stmt = $this->conn->prepare("SELECT * FROM USERS WHERE LOWER(user_email_add) = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['user_password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_role'] = strtolower($user['user_role']);
            $_SESSION['user_name'] = $user['user_fname'];
            return true;
        }

        $this->errors['login'] = "Invalid email or password";
        return false;
    }

    public function register($userData) {
        $userData['email'] = strtolower(trim($userData['email']));
        $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
        $userData['role'] = ($userData['role'] === 'admin') ? 'admin' : 'customer';

        try {
            $stmt = $this->conn->prepare("INSERT INTO USERS (
                user_fname, user_lname, user_phone_num, 
                user_email_add, user_address, user_password_hash, user_role
            ) VALUES (:fname, :lname, :phone, :email, :address, :password, :role)");

            $stmt->execute([
                'fname' => $userData['fname'],
                'lname' => $userData['lname'],
                'phone' => $userData['p-number'],
                'email' => $userData['email'],
                'address' => $userData['address'],
                'password' => $userData['password'],
                'role' => $userData['role']
            ]);

            return true;
        } catch (PDOException $e) {
            if ($e->getCode() == '23505') {
                $this->errors['register'] = "Email already registered";
            } else {
                $this->errors['register'] = "Registration failed: " . $e->getMessage();
            }
            return false;
        }
    }

    // Use in user.php
    public function isAdmin() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
            return false;
        }
        return strtolower($_SESSION['user_role']) === 'admin';
    }

    public function getErrors() {
        return $this->errors;
    }
}
?>