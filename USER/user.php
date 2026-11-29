<?php
session_start();
require_once '../LOGIN/Auth.php';
require_once '../LOGIN/db_connect.php';
require_once 'User_Manager.php';

// Create database connection and instances
$db = new Database();
$conn = $db->getConnection();
$auth = new Auth($conn);
$userManager = new UserManager($conn);

// Authentication check
if (!$auth->isAdmin()) {
    header("Location: ../LOGIN/login.php");
    exit();
}

// Get current user info
$current_user = [
    'name' => $_SESSION['user_name'] ?? 'Admin',
    'role' => $_SESSION['user_role']
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'add_admin':
                $data = [
                    'fname' => $_POST['fname'] ?? '',
                    'lname' => $_POST['lname'] ?? '',
                    'phone' => $_POST['phone'] ?? '',
                    'email' => $_POST['email'] ?? '',
                    'address' => $_POST['address'] ?? '',
                    'password' => $_POST['password'] ?? ''
                ];
                
                if (empty($data['fname']) || empty($data['lname']) || empty($data['email']) || empty($data['password'])) {
                    throw new Exception("First name, last name, email, and password are required.");
                }
                
                if ($userManager->addAdmin($data)) {
                    $success_message = "Admin account for {$data['fname']} created successfully.";
                } else {
                    throw new Exception("Failed to create admin account.");
                }
                break;
                
            case 'delete_admin':
                $admin_id = $_POST['admin_id'] ?? '';
                if (empty($admin_id)) {
                    throw new Exception("Invalid admin ID.");
                }
                
                if ($userManager->moveToHistory($admin_id, 'Admin deleted by admin')) {
                    $success_message = "Admin moved to history successfully.";
                } else {
                    $errorInfo = $conn->errorInfo();
                    $error_message = "Failed to move admin to history. Error: " . 
                                    ($errorInfo[2] ?? 'Unknown database error');
                }
                break;
                
            case 'edit_admin':
                $data = [
                    'admin_id' => $_POST['admin_id'] ?? '',
                    'fname' => $_POST['edit_fname'] ?? '',
                    'lname' => $_POST['edit_lname'] ?? '',
                    'phone' => $_POST['edit_phone'] ?? '',
                    'email' => $_POST['edit_email'] ?? '',
                    'address' => $_POST['edit_address'] ?? '',
                    'password' => $_POST['edit_password'] ?? ''
                ];
                
                if (empty($data['admin_id'])) {
                    throw new Exception("Admin ID is required.");
                }
                
                if ($userManager->updateAdmin($data)) {
                    $success_message = "Admin account updated.";
                } else {
                    throw new Exception("Failed to update admin.");
                }
                break;
                
            case 'delete_customer':
                $customer_id = $_POST['customer_id'] ?? '';
                if (empty($customer_id)) {
                    throw new Exception("Invalid customer ID.");
                }
                
                if ($userManager->moveToHistory($customer_id, 'Customer deleted by admin')) {
                    $success_message = "Customer moved to history successfully.";
                } else {
                    $errorInfo = $conn->errorInfo();
                    $error_message = "Failed to move customer to history. Error: " . 
                                    ($errorInfo[2] ?? 'Unknown database error');
                }
                break;
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Fetch data
try {
    $admins = $userManager->getAdmins();
    $customers = $userManager->getCustomers();
    $history = $userManager->getHistory(); // New method to fetch history
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/users.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Admin Panel</title>
</head>
<body>
    <div class="side-menu">
        <div class="brand-name">
            <h1>Admin</h1>
        </div>

        <ul>
            <li>
                <a href="/JKL/admin.php">
                    <img src="../img/admin/dashboard (2).png" alt="">
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="../ORDERS/Order.php">
                    <img src="../img/admin/reading-book (1).png" alt="">
                    <span>Orders</span>
                </a>
            </li>
            <li>
                <a href="../INVENTORY/inventory.php">
                    <img src="../img/admin/teacher2.png" alt="">
                    <span>Inventory</span>
                </a>
            </li>
            
            <li>
                <a href="user.php">
                    <img src="../img/admin/user.png" alt="">
                    <span>Admin</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="container">
        <div class="header">
            <div class="nav">
                <div class="search">
                    <!-- <input type="text" placeholder="Search...">
                    <button type="submit"><img src="../img/admin/search.png" alt=""></button> -->
                </div>

                <div class="user">
                    <div class="img-case">
                        <img src="../img/admin/user.png" alt="">
                    </div>
                    <span><?php echo htmlspecialchars($current_user['name']); ?></span>
                    <a href="../LOGIN/Logout.php" class="btn">Logout</a>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="admin-panel">
                <div class="panel-header">
                    <h2>User Management</h2>
                </div>
                
                <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
                <?php endif; ?>
                
                <div class="tab-container">
                    <div class="tab-buttons">
                        <button class="tab-button active" onclick="openTab('admin-tab')">Admin Management</button>
                        <button class="tab-button" onclick="openTab('customer-tab')">Customer Management</button>
                        <button class="tab-button" onclick="openTab('history-tab')">Deleted Users</button> <!-- New button -->
                    </div>

                    <!-- Admin Tab -->
                    <div id="admin-tab" class="tab-content active">
                        <div class="panel-header">
                            <h3>Admin Management</h3>
                            <button class="btn-add" id="showAddFormBtn">Add New Admin</button>
                        </div>
                        
                        <div class="add-admin-form" id="addAdminForm">
                            <h3>Add New Admin</h3>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="add_admin">
                                
                                <div class="form-group">
                                    <label for="fname">First Name:</label>
                                    <input type="text" id="fname" name="fname" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="lname">Last Name:</label>
                                    <input type="text" id="lname" name="lname" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number:</label>
                                    <input type="text" id="phone" name="phone">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email:</label>
                                    <input type="email" id="email" name="email" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Address:</label>
                                    <input type="text" id="address" name="address">
                                </div>
                                
                                <div class="form-group">
                                    <label for="password">Password:</label>
                                    <input type="password" id="password" name="password" required>
                                </div>
                                
                                <div class="form-buttons">
                                    <button type="button" id="cancelAddBtn" class="btn-delete">Cancel</button>
                                    <button type="submit" class="btn-add">Add Admin</button>
                                </div>
                            </form>
                        </div>
                        
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($admins)): ?>
                                <tr>
                                    <td colspan="5">No admin accounts found</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($admins as $admin): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($admin['id']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['fname'] . ' ' . $admin['lname']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['role']); ?></td>
                                        <td class="action-btns">
                                            <button class="btn-edit" onclick="editAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['fname'] ?? ''); ?>', '<?php echo htmlspecialchars($admin['lname'] ?? ''); ?>', '<?php echo htmlspecialchars($admin['email'] ?? ''); ?>', '<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>', '<?php echo htmlspecialchars($admin['address'] ?? ''); ?>')">Edit</button>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_admin">
                                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                <button type="submit" class="btn-delete" onclick="return confirm('Are you sure you want to move this admin to history?')">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Customer Tab -->
                    <div id="customer-tab" class="tab-content">
                        <div class="panel-header">
                            <h3>Customer Management</h3>
                        </div>
                        
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="5">No customer accounts found</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($customer['id']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                        <td><?php echo htmlspecialchars($customer['role']); ?></td>
                                        <td class="action-btns">
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_customer">
                                                <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                                                <button type="submit" class="btn-delete" onclick="return confirm('Are you sure you want to move this customer to history? This will also remove their orders and account data from active use.')">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- History Tab -->
                    <div id="history-tab" class="tab-content">
                        <div class="panel-header">
                            <h3>Deleted Users</h3>
                        </div>
                        
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Deletion Date</th>
                                    <th>Reason</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="8">No deleted users found</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($history as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($record['user_fname'] . ' ' . $record['user_lname']); ?></td>
                                        <td><?php echo htmlspecialchars($record['user_email']); ?></td>
                                        <td><?php echo htmlspecialchars($record['user_role']); ?></td>
                                        <td><?php echo htmlspecialchars($record['deletion_date']); ?></td>
                                        <td><?php echo htmlspecialchars($record['deletion_reason']); ?></td>
                                        <td><?php echo htmlspecialchars($record['user_phone_num'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($record['user_address'] ?? ''); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Admin Modal -->
    <div id="editAdminModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h3>Edit Admin</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_admin">
                <input type="hidden" name="admin_id" id="edit_admin_id">
                
                <div class="form-group">
                    <label for="edit_fname">Admin Name:</label>
                    <input type="text" id="edit_fname" name="edit_fname">
                    <small>This will be used as a username</small>
                </div>
                
                <div class="form-group">
                    <label for="edit_lname">Last Name:</label>
                    <input type="text" id="edit_lname" name="edit_lname">
                </div>
                
                <div class="form-group">
                    <label for="edit_phone">Phone Number:</label>
                    <input type="text" id="edit_phone" name="edit_phone">
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Email:</label>
                    <input type="email" id="edit_email" name="edit_email">
                </div>
                
                <div class="form-group">
                    <label for="edit_address">Address:</label>
                    <input type="text" id="edit_address" name="edit_address">
                </div>
                
                <div class="form-group">
                    <label for="edit_password">Password:</label>
                    <input type="password" id="edit_password" name="edit_password">
                    <small>Leave blank to keep current password</small>
                </div>
                
                <div class="form-buttons">
                    <button type="button" class="btn-delete close-modal">Cancel</button>
                    <button type="submit" class="btn-add">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
    <script src="../js/user.js?<?php echo time(); ?>"></script>
</body>
</html>