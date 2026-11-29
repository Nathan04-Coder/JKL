<?php
session_start();

require_once 'LOGIN/db_connect.php';
require_once 'LOGIN/Auth.php';
require_once 'ADMIN/AdminPanel.php';

// Initialize dependencies
$db = new Database();
$conn = $db->getConnection();
$auth = new Auth($conn);

// Instantiate AdminPanel
$adminPanel = new AdminPanel($conn, $auth);

// Functions
$adminPanel->handleEditDeletions();
$adminPanel->loadData();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <div class="side-menu">
        <div class="brand-name">
            <h1>Admin</h1>
        </div>
        <ul>
            <li><a href="admin.php"><img src="img/admin/dashboard (2).png"><span>Dashboard</span></a></li>
            <li><a href="ORDERS/Order.php"><img src="img/admin/reading-book (1).png"><span>Orders</span></a></li>
            <li><a href="INVENTORY/inventory.php"><img src="img/admin/teacher2.png"><span>Inventory</span></a></li>
            <li><a href="USER/user.php"><img src="img/admin/user.png"><span>Admin</span></a></li>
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
                        <img src="img/admin/user.png">
                    </div>
                    <span><?php echo htmlspecialchars($adminPanel->getUser()['name']); ?></span>
                    <a href="LOGIN/Logout.php" class="btn">Logout</a>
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

            <div class="cards">
                <div class="card">
                    <div class="box"><h1><?php echo htmlspecialchars($adminPanel->getCustomerCount()); ?></h1><h3>Customer</h3></div>
                    <div class="icon-case"><img src="img/admin/students.png"></div>
                </div>
                <div class="card">
                    <div class="box"><h1><?php echo htmlspecialchars($adminPanel->getAdminCount()); ?></h1><h3>Admin</h3></div>
                    <div class="icon-case"><img src="img/admin/teachers.png"></div>
                </div>
            </div>

            <div class="content-2">
                <div class="recent-payment">
                    <div class="title"><h2>Appointments</h2></div>
                    <table class="appointment-table">
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Phone Number</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                        <?php if (!empty($adminPanel->getAppointments())): ?>
                            <?php foreach ($adminPanel->getAppointments() as $appointment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($appointment['app_id']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['user_fname'] . ' ' . $appointment['user_lname']); ?></td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($appointment['app_date']))); ?></td>
                                    <td><?php echo htmlspecialchars(date('h:i A', strtotime($appointment['app_time']))); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['user_phone_num']); ?></td>
                                    <td>
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="app_id" value="<?php echo $appointment['app_id']; ?>">
                                            <select name="status" class="status-select" onchange="this.form.submit()">
                                                <option value="Pending" <?php echo ($appointment['app_stat'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Confirmed" <?php echo ($appointment['app_stat'] === 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="Cancelled" <?php echo ($appointment['app_stat'] === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <button type="button" class="action-btn btn-view" 
                                                data-id="<?php echo $appointment['app_id']; ?>"
                                                data-name="<?php echo htmlspecialchars($appointment['user_fname'] . ' ' . $appointment['user_lname']); ?>"
                                                data-email="<?php echo htmlspecialchars($appointment['user_email_add']); ?>"
                                                data-phone="<?php echo htmlspecialchars($appointment['user_phone_num']); ?>"
                                                data-address="<?php echo htmlspecialchars($appointment['user_address'] ?? 'N/A'); ?>"
                                                data-desc="<?php echo htmlspecialchars($appointment['app_desc']); ?>">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <form method="POST" action="" class="action-form" style="display: inline-block;">
                                            <input type="hidden" name="app_id" value="<?php echo $appointment['app_id']; ?>">
                                            <input type="hidden" name="delete_appointment" value="1">
                                            <button type="submit" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this appointment?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No appointments found</td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="appointmentModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Appointment Details</h2>
            <div class="modal-body">
                <!-- Content will be inserted here by JavaScript -->
            </div>
        </div>
    </div>

    <script src="js/admin.js"></script>
</body>
</html>