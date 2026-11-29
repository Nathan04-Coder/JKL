<?php
require_once '../LOGIN/db_connect.php';
require_once '../LOGIN/Auth.php';

class CustomerPanel {
    private $conn;
    private $auth;

    public function __construct($conn, $auth) {
        $this->conn = $conn;
        $this->auth = $auth;
    }

    /**
     * Get customer details
     */
    public function getCustomer() {
        $userId = $this->auth->getUserId();
        if (!$userId) {
            throw new Exception("User not logged in.");
        }

        $stmt = $this->conn->prepare("SELECT USER_FNAME, USER_LNAME, USER_EMAIL_ADD, USER_PHONE_NUM, USER_ADDRESS 
                                    FROM USERS 
                                    WHERE USER_ID = ? AND USER_ROLE = 'customer'");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception("User not found or not a customer.");
        }

        return [
            'name' => $user['user_fname'] . ' ' . $user['user_lname'],
            'email' => $user['user_email_add'],
            'phone' => $user['user_phone_num'],
            'address' => $user['user_address']
        ];
    }

    /**
     * Get customer's orders
     */
    public function getOrders() {
        $userId = $this->auth->getUserId();
        $stmt = $this->conn->prepare("SELECT ORD_ID, ORD_DATE, ORD_STATUS, ORD_PAY_METHOD, ORD_NOTES, 
                                    PKG_NAME, PKG_DESC 
                                    FROM ORDERS o 
                                    JOIN PACKAGE p ON o.PKG_ID = p.PKG_ID 
                                    WHERE o.USER_ID = ? 
                                    ORDER BY ORD_DATE DESC");
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll();

        return $orders;
    }

    /**
     * Get customer's appointments
     */
    public function getAppointments() {
        $userId = $this->auth->getUserId();
        $stmt = $this->conn->prepare("SELECT APP_ID, APP_DATE, APP_TIME, APP_DESC, APP_STAT 
                                    FROM APPOINTMENT 
                                    WHERE USER_ID = ? 
                                    ORDER BY APP_DATE DESC, APP_TIME DESC");
        $stmt->execute([$userId]);
        $appointments = $stmt->fetchAll();

        return $appointments;
    }

    /**
     * Handle profile update
     */
    public function handleProfileUpdate() {
        if (isset($_POST['update_profile'])) {
            $userId = $this->auth->getUserId();
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $address = trim($_POST['address']);

            // Split name into first and last name
            $nameParts = explode(' ', $name, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

            // Validate inputs
            if (empty($firstName) || empty($email) || empty($address)) {
                $_SESSION['error'] = "Name, email, and address are required.";
                return;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = "Invalid email format.";
                return;
            }

            // Check if email is already in use by another user
            $stmt = $this->conn->prepare("SELECT USER_ID FROM USERS WHERE USER_EMAIL_ADD = ? AND USER_ID != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = "Email is already in use.";
                return;
            }

            // Update user details
            try {
                $stmt = $this->conn->prepare("UPDATE USERS 
                                            SET USER_FNAME = ?, USER_LNAME = ?, USER_EMAIL_ADD = ?, 
                                                USER_PHONE_NUM = ?, USER_ADDRESS = ? 
                                            WHERE USER_ID = ? AND USER_ROLE = 'customer'");
                $stmt->execute([$firstName, $lastName, $email, $phone, $address, $userId]);
                $_SESSION['message'] = "Profile updated successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to update profile: " . $e->getMessage();
            }

            // Refresh the page
            header("Location: customer.php");
            exit();
        }
    }

    /**
     * Handle appointment booking
     */
    public function handleAppointmentBooking() {
        if (isset($_POST['book_appointment'])) {
            $userId = $this->auth->getUserId();
            $appDate = trim($_POST['app_date']);
            $appTime = trim($_POST['app_time']);
            $appDesc = trim($_POST['app_desc']);

            // Validate inputs
            if (empty($appDate) || empty($appTime) || empty($appDesc)) {
                $_SESSION['error'] = "All appointment fields are required.";
                return;
            }

            // Validate date
            $currentDate = date('Y-m-d');
            if ($appDate < $currentDate) {
                $_SESSION['error'] = "Cannot book appointments in the past.";
                return;
            }

            // Insert appointment
            try {
                $stmt = $this->conn->prepare("INSERT INTO APPOINTMENT (APP_DATE, APP_TIME, APP_DESC, APP_STAT, USER_ID) 
                                            VALUES (?, ?, ?, 'Pending', ?)");
                $stmt->execute([$appDate, $appTime, $appDesc, $userId]);
                $_SESSION['message'] = "Appointment booked successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to book appointment: " . $e->getMessage();
            }

            // Refresh the page
            header("Location: customer.php#appointments");
            exit();
        }
    }

    /**
     * Handle appointment cancellation
     */
    public function handleAppointmentCancellation() {
        if (isset($_POST['cancel_appointment']) && isset($_POST['app_id'])) {
            $userId = $this->auth->getUserId();
            $appId = (int)$_POST['app_id'];

            // Verify appointment belongs to user
            $stmt = $this->conn->prepare("SELECT APP_ID FROM APPOINTMENT WHERE APP_ID = ? AND USER_ID = ?");
            $stmt->execute([$appId, $userId]);
            if (!$stmt->fetch()) {
                $_SESSION['error'] = "Unauthorized action or invalid appointment.";
                return;
            }

            // Update appointment status to Cancelled
            try {
                $stmt = $this->conn->prepare("UPDATE APPOINTMENT SET APP_STAT = 'Cancelled' WHERE APP_ID = ?");
                $stmt->execute([$appId]);
                $_SESSION['message'] = "Appointment cancelled successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to cancel appointment: " . $e->getMessage();
            }

            // Refresh the page
            header("Location: customer.php#appointments");
            exit();
        }
    }

    /**
     * Load necessary data
     */
    public function loadData() {
        $this->handleAppointmentCancellation();
    }
}
?>