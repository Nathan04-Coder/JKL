<?php
session_start();

// Database Class
class Database {
    private $host = 'localhost';
    private $dbname = 'JKL_DATABASE';
    private $username = 'postgres';
    private $password = '12345';
    private $port = '5432';
    private $conn;

    public function __construct() {
        $this->connect();
    }

    private function connect() {
        try {
            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->dbname}";
            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            error_log("Connection failed: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }

    public function getConnection() {
        return $this->conn;
    }
}

// Auth Class
class Auth {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// CustomerPanel Class
class CustomerPanel {
    private $conn;
    private $auth;
    private $customer = [];
    private $orders = [];
    private $appointments = [];

    public function __construct($conn, $auth) {
        $this->conn = $conn;
        $this->auth = $auth;
    }

    public function handleProfileUpdate() {
        if (isset($_POST['update_profile'])) {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $phone = $_POST['phone'] ?? null;
            $address = $_POST['address'];

            try {
                $query = "UPDATE USERS SET user_fname = :name, user_email_add = :email, user_phone_num = :phone, user_address = :address WHERE user_id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();

                $_SESSION['message'] = "Profile updated successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
            }
            header("Location: customer.php#profile");
            exit();
        }
    }

    public function handleAppointmentBooking() {
        if (isset($_POST['book_appointment'])) {
            $app_date = $_POST['app_date'];
            $app_time = $_POST['app_time'];
            $app_desc = $_POST['app_desc'];

            try {
                $query = "INSERT INTO APPOINTMENT (user_id, app_date, app_time, app_desc, app_stat) VALUES (:user_id, :app_date, :app_time, :app_desc, 'Pending')";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':app_date', $app_date);
                $stmt->bindParam(':app_time', $app_time);
                $stmt->bindParam(':app_desc', $app_desc);
                $stmt->execute();

                $_SESSION['message'] = "Appointment booked successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error booking appointment: " . $e->getMessage();
            }
            header("Location: customer.php#appointments");
            exit();
        }

        if (isset($_POST['cancel_appointment'])) {
            $app_id = $_POST['app_id'];

            try {
                $query = "UPDATE APPOINTMENT SET app_stat = 'Cancelled' WHERE app_id = :app_id AND user_id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':app_id', $app_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();

                $_SESSION['message'] = "Appointment cancelled successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Error cancelling appointment: " . $e->getMessage();
            }
            header("Location: customer.php#appointments");
            exit();
        }
    }

    public function loadData() {
        // Load customer data
        try {
            $query = "SELECT user_id, user_fname AS name, user_email_add AS email, user_phone_num AS phone, user_address AS address FROM USERS WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            $this->customer = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error loading customer data: " . $e->getMessage();
        }

        // Load orders
        try {
            $query = "SELECT o.ord_id, o.ord_date, o.ord_status, o.ord_pay_method, o.ord_notes, p.pkg_name, p.pkg_desc 
                      FROM ORDERS o 
                      JOIN PACKAGE p ON o.pkg_id = p.pkg_id 
                      WHERE o.user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            $this->orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error loading orders: " . $e->getMessage();
        }

        // Load appointments
        try {
            $query = "SELECT app_id, app_date, app_time, app_desc, app_stat 
                      FROM APPOINTMENT 
                      WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            $this->appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error loading appointments: " . $e->getMessage();
        }
    }

    public function getCustomer() {
        return $this->customer;
    }

    public function getOrders() {
        return $this->orders;
    }

    public function getAppointments() {
        return $this->appointments;
    }
}

// Initialize dependencies
$db = new Database();
$conn = $db->getConnection();
$auth = new Auth($conn);

// Instantiate CustomerPanel
$customerPanel = new CustomerPanel($conn, $auth);

// Handle form submissions
$customerPanel->handleProfileUpdate();
$customerPanel->handleAppointmentBooking();
$customerPanel->loadData();

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header("Location: /JKL/Login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f9f9f9;
        }

        a {
            text-decoration: none;
        }

        li {
            list-style: none;
        }

        h1, h2 {
            color: #444;
        }

        h3 {
            color: #f4b400;
        }

        /* Buttons */
        .btn {
            background: #f4b400;
            color: white;
            padding: 8px 16px;
            text-align: center;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background: white;
            color: #f4b400;
            border: 2px solid #f4b400;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-delete {
            background-color: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background-color: #c82333;
            transform: scale(1.05);
        }

        .btn-view {
            background-color: #17a2b8;
            color: white;
        }

        .btn-view:hover {
            background-color: #138496;
        }

        /* Section Styling */
        .section-title {
            display: block;
            text-align: center;
            padding: 15px 10px;
            border-bottom: 2px solid #f4b400;
            margin-bottom: 20px;
        }

        /* Tables */
        .info-table {
            width: 50%;
            margin: 0 auto 20px auto;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 10px;
            border: none;
            font-size: 15px;
        }

        .info-table td:first-child {
            font-weight: bold;
            width: 30%;
            color: #666;
        }

        .info-table td:last-child {
            width: 70%;
        }

        .action-btn-container {
            text-align: center;
            margin-bottom: 20px;
        }

        /* Side Menu */
        .side-menu {
            position: fixed;
            background: #ffd700;
            width: 20vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding-top: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        }

        .side-menu .brand-name {
            width: 100%;
            height: 10vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .side-menu .brand-name h1 {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }

        .side-menu li {
            width: 100%;
            height: 10vh;
            display: flex;
            align-items: center;
            font-size: 1.2rem;
            color: white;
            transition: all 0.3s ease-in-out;
            cursor: pointer;
        }

        .side-menu li a {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            text-decoration: none;
            padding-left: 30px;
            font-size: 1.2rem;
        }

        .side-menu li a:hover {
            background: #444;
            color: white;
        }

        .side-menu li img {
            width: 35px;
            height: 35px;
        }

        /* Container Content */
        .container {
            position: absolute;
            right: 0;
            width: 80vw;
            height: 100vh;
        }

        .container .header {
            position: fixed;
            top: 0;
            right: 0;
            width: calc(100vw - 20vw);
            height: 10vh;
            min-height: 60px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            z-index: 1;
        }

        .container .header .nav {
            width: 90%;
            display: flex;
            align-items: center;
        }

        .container .header .nav .search {
            flex: 3;
            display: flex;
            justify-content: center;
        }

        .container .header .nav .user {
            flex: 1;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
        }

        .container .header .nav .user img {
            width: 40px;
            height: 40px;
        }

        .container .header .nav .user .img-case {
            position: relative;
            width: 50px;
            height: 50px;
        }

        .container .header .nav .user .img-case img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 50%;
        }

        /* Main Content Area */
        .container .content {
            position: relative;
            margin-top: 10vh;
            min-height: 90vh;
            background: #f1f1f1;
            padding: 20px;
        }

        .container .content .content-2 {
            min-height: 60vh;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .container .content .content-2 .recent-payment {
            min-height: 50vh;
            flex: 5;
            background: white;
            margin: 0 25px 25px 25px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            padding: 25px;
            display: flex;
            flex-direction: column;
            border-radius: 8px;
        }

        /* Alerts */
        .alert {
            padding: 12px 20px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 50%;
            max-width: 600px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close:hover {
            color: black;
        }

        .modal-body {
            margin-top: 20px;
        }

        /* Profile Form Styles (for modal) */
        .profile-form, .booking-form {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group label {
            font-weight: bold;
            width: 100px;
            text-align: right;
            color: #666;
        }

        .form-group input,
        .form-group textarea {
            flex: 1;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-group textarea {
            height: 60px;
            resize: vertical;
        }

        /* Order Modal Styling */
        .order-info {
            margin-bottom: 15px;
            font-size: 16px;
            color: #333;
        }

        .order-info label {
            font-weight: bold;
            margin-right: 5px;
        }

        .order-info span {
            margin-left: 5px;
        }

        .order-info p {
            margin: 5px 0 0 0;
            font-size: 16px;
            color: #333;
            display: inline;
        }

        /* Responsive Media Queries */
        @media screen and (max-width: 1050px) {
            .side-menu li {
                font-size: 18px;
            }
        }

        @media screen and (max-width: 830px) {
            .side-menu li span {
                display: none;
            }
            .side-menu li {
                padding-left: 0;
            }
            .side-menu li img {
                width: 30px;
                height: 30px;
            }
        }

        @media screen and (max-width: 536px) {
            .brand-name h1 {
                font-size: 16px;
            }
            .side-menu li img {
                width: 30px;
                height: 30px;
            }
            .info-table {
                width: 80%;
            }
            .modal-content {
                width: 90%;
            }
        }
    </style>
</head>
<body>
    <div class="side-menu">
        <div class="brand-name">
            <h1>Customer</h1>
        </div>
        <ul>
            <li><a href="../index.html"><img src="../img/home.png"><span>Home</span></a></li>
            <li><a href="#profile"><img src="../img/admin/user.png"><span>Profile</span></a></li>
            <li><a href="#orders"><img src="../img/admin/reading-book (1).png"><span>Orders</span></a></li>
            <li><a href="#appointments"><img src="../img/admin/payment.png"><span>Appointments</span></a></li>
        </ul>
    </div>

    <div class="container">
        <div class="header">
            <div class="nav">
                <div class="search">
                    <!-- Search functionality can be added here -->
                </div>
                <div class="user">
                    <div class="img-case">
                        <img src="../img/admin/user.png">
                    </div>
                    <span><?php echo htmlspecialchars($customerPanel->getCustomer()['name']); ?></span>
                    <a href="../LOGIN/Logout.php" class="btn">Logout</a>
                </div>
            </div>
        </div>

        <div class="content">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <!-- Profile Section -->
            <div class="content-2" id="profile">
                <div class="recent-payment">
                    <h2 class="section-title">Customer Profile</h2>
                    <table class="info-table">
                        <tr>
                            <td>Customer ID:</td>
                            <td><?php echo htmlspecialchars($customerPanel->getCustomer()['user_id']); ?></td>
                        </tr>
                        <tr>
                            <td>Name:</td>
                            <td><?php echo htmlspecialchars($customerPanel->getCustomer()['name']); ?></td>
                        </tr>
                        <tr>
                            <td>Email:</td>
                            <td><?php echo htmlspecialchars($customerPanel->getCustomer()['email']); ?></td>
                        </tr>
                        <tr>
                            <td>Phone:</td>
                            <td><?php echo htmlspecialchars($customerPanel->getCustomer()['phone'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td>Address:</td>
                            <td><?php echo htmlspecialchars($customerPanel->getCustomer()['address']); ?></td>
                        </tr>
                    </table>
                    <div class="action-btn-container">
                        <button class="btn" onclick="openProfileModal(
                            '<?php echo htmlspecialchars($customerPanel->getCustomer()['user_id']); ?>',
                            '<?php echo htmlspecialchars($customerPanel->getCustomer()['name']); ?>',
                            '<?php echo htmlspecialchars($customerPanel->getCustomer()['email']); ?>',
                            '<?php echo htmlspecialchars($customerPanel->getCustomer()['phone'] ?? ''); ?>',
                            '<?php echo htmlspecialchars($customerPanel->getCustomer()['address']); ?>'
                        )">Edit Profile</button>
                    </div>
                </div>
            </div>

            <!-- Orders Section -->
            <div class="content-2" id="orders">
                <div class="recent-payment">
                    <h2 class="section-title">Your Orders</h2>
                    <table class="info-table">
                        <?php if (!empty($customerPanel->getOrders())): ?>
                            <?php foreach ($customerPanel->getOrders() as $order): ?>
                                <tr>
                                    <td>Order ID:</td>
                                    <td><?php echo htmlspecialchars($order['ord_id']); ?></td>
                                </tr>
                                <tr>
                                    <td>Date:</td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($order['ord_date']))); ?></td>
                                </tr>
                                <tr>
                                    <td>Package:</td>
                                    <td><?php echo htmlspecialchars($order['pkg_name']); ?></td>
                                </tr>
                                <tr>
                                    <td>Status:</td>
                                    <td><?php echo htmlspecialchars($order['ord_status']); ?></td>
                                </tr>
                                <tr>
                                    <td>Actions:</td>
                                    <td>
                                        <button type="button" class="action-btn btn-view" onclick="openOrderModal(
                                            '<?php echo addslashes($order['ord_id']); ?>',
                                            '<?php echo addslashes($order['pkg_name']); ?>',
                                            '<?php echo addslashes($order['pkg_desc']); ?>',
                                            '<?php echo addslashes($order['ord_pay_method']); ?>',
                                            '<?php echo addslashes($order['ord_notes']); ?>'
                                        )">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                                <?php if (next($customerPanel->getOrders()) !== false): ?>
                                    <tr><td colspan="2"><hr></td></tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center;">No orders found</td>
                            </tr>
                        <?php endif; ?>
                    </table>
                    <div class="action-btn-container">
                        <a href="../products.php" class="btn">Order Now</a>
                    </div>
                </div>
            </div>

            <!-- Appointments Section -->
            <div class="content-2" id="appointments">
                <div class="recent-payment">
                    <h2 class="section-title">Your Appointments</h2>
                    <table class="info-table">
                        <?php if (!empty($customerPanel->getAppointments())): ?>
                            <?php foreach ($customerPanel->getAppointments() as $appointment): ?>
                                <tr>
                                    <td>ID:</td>
                                    <td><?php echo htmlspecialchars($appointment['app_id']); ?></td>
                                </tr>
                                <tr>
                                    <td>Date:</td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($appointment['app_date']))); ?></td>
                                </tr>
                                <tr>
                                    <td>Time:</td>
                                    <td><?php echo htmlspecialchars(date('h:i A', strtotime($appointment['app_time']))); ?></td>
                                </tr>
                                <tr>
                                    <td>Description:</td>
                                    <td><?php echo htmlspecialchars($appointment['app_desc']); ?></td>
                                </tr>
                                <tr>
                                    <td>Status:</td>
                                    <td><?php echo htmlspecialchars($appointment['app_stat']); ?></td>
                                </tr>
                                <tr>
                                    <td>Actions:</td>
                                    <td>
                                        <?php if ($appointment['app_stat'] !== 'Cancelled'): ?>
                                            <form method="POST" class="action-form" style="display: inline-block;">
                                                <input type="hidden" name="app_id" value="<?php echo $appointment['app_id']; ?>">
                                                <button type="submit" name="cancel_appointment" class="action-btn btn-delete">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if (next($customerPanel->getAppointments()) !== false): ?>
                                    <tr><td colspan="2"><hr></td></tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center;">No appointments found</td>
                            </tr>
                        <?php endif; ?>
                    </table>
                    <div class="action-btn-container">
                        <button class="btn" onclick="openBookingModal()">Book Appointment</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Modal (for editing) -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2>Edit Profile</h2>
            <form method="POST" class="profile-form">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address" required></textarea>
                </div>
                <button type="submit" name="update_profile" class="btn">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Order Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2>Order Details</h2>
            <div class="modal-body">
                <div class="order-info">
                    <label>Customer:</label><span id="modalCustomer"></span>
                </div>
                <div class="order-info">
                    <label>Email:</label><span id="modalEmail"></span>
                </div>
                <div class="order-info">
                    <label>Phone:</label><span id="modalPhone"></span>
                </div>
                <div class="order-info">
                    <label>Description:</label><span id="modalPackageDesc"></span>
                </div>
                <div class="order-info">
                    <label>Order ID:</label><span id="modalOrderId"></span>
                </div>
                <div class="order-info">
                    <label>Package:</label><span id="modalPackageName"></span>
                </div>
                <div class="order-info">
                    <label>Payment Method:</label><span id="modalPayMethod"></span>
                </div>
                <div class="order-info">
                    <label>Notes:</label><p id="modalNotes"></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2>Book Appointment</h2>
            <form method="POST" class="booking-form">
                <div class="form-group">
                    <label for="app_date">Date</label>
                    <input type="date" name="app_date" required>
                </div>
                <div class="form-group">
                    <label for="app_time">Time</label>
                    <input type="time" name="app_time" required>
                </div>
                <div class="form-group">
                    <label for="app_desc">Description</label>
                    <textarea name="app_desc" required></textarea>
                </div>
                <button type="submit" name="book_appointment" class="btn">Book</button>
            </form>
        </div>
    </div>

    <script>
        // JavaScript for modals
        function openProfileModal(userId, name, email, phone, address) {
            document.getElementById('name').value = name;
            document.getElementById('email').value = email;
            document.getElementById('phone').value = phone;
            document.getElementById('address').value = address;
            document.getElementById('profileModal').style.display = 'block';
        }

        function openOrderModal(orderId, packageName, packageDesc, payMethod, notes) {
            document.getElementById('modalCustomer').textContent = '<?php echo htmlspecialchars($customerPanel->getCustomer()['name']); ?>';
            document.getElementById('modalEmail').textContent = '<?php echo htmlspecialchars($customerPanel->getCustomer()['email']); ?>';
            document.getElementById('modalPhone').textContent = '<?php echo htmlspecialchars($customerPanel->getCustomer()['phone'] ?? 'N/A'); ?>';
            document.getElementById('modalOrderId').textContent = orderId;
            document.getElementById('modalPackageName').textContent = packageName;
            document.getElementById('modalPackageDesc').textContent = packageDesc;
            document.getElementById('modalPayMethod').textContent = payMethod;
            document.getElementById('modalNotes').textContent = notes;
            document.getElementById('orderModal').style.display = 'block';
        }

        function openBookingModal() {
            document.getElementById('bookingModal').style.display = 'block';
        }

        // Close modal when clicking the close button
        var closeButtons = document.getElementsByClassName('close');
        for (var i = 0; i < closeButtons.length; i++) {
            closeButtons[i].onclick = function() {
                var modal = this.parentElement.parentElement;
                modal.style.display = 'none';
            };
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        };
    </script>
</body>
</html>