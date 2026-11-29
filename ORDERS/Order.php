<?php
// order.php - Admin order management UI
require_once 'Order_Manager.php';

$user = [
    'name' => $_SESSION['user_name'] ?? 'Admin',
    'role' => $_SESSION['user_role'] ?? 'admin'
];

$ordersData = json_encode(array_map(function($order) {
    return [
        'ord_id' => $order['ord_id'],
        'cus_name' => htmlspecialchars($order['cus_name'], ENT_QUOTES, 'UTF-8'),
        'pkg_name' => htmlspecialchars($order['pkg_name'], ENT_QUOTES, 'UTF-8'),
        'pkg_desc' => htmlspecialchars($order['pkg_desc'], ENT_QUOTES, 'UTF-8'),
        'ord_date' => $order['ord_date'],
        'ord_pay_method' => htmlspecialchars($order['ord_pay_method'], ENT_QUOTES, 'UTF-8'),
        'ord_status' => htmlspecialchars($order['ord_status'], ENT_QUOTES, 'UTF-8'),
        'ord_notes' => htmlspecialchars($order['ord_notes'] ?: 'No notes', ENT_QUOTES, 'UTF-8')
    ];
}, $orderManager->getOrders()));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/order.css">
    <title>Order Management</title>
</head>
<body>
    <div class="side-menu">
        <div class="brand-name">
            <h1>Admin</h1>
        </div>
        <ul>
            <li><a href="../admin.php"><img src="../img/admin/dashboard (2).png"><span>Dashboard</span></a></li>
            <li><a href="../ORDERS/order.php" class="active"><img src="../img/admin/reading-book (1).png" alt=""><span>Orders</span></a></li>
            <li><a href="../INVENTORY/inventory.php"><img src="../img/admin/teacher2.png" alt=""><span>Inventory</span></a></li>
            <li><a href="../USER/user.php"><img src="../img/admin/user.png" alt=""><span>Admin</span></a></li>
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
                    <span><?= htmlspecialchars($user['name']) ?></span>
                    <a href="../LOGIN/Logout.php" class="action-btn">Logout</a>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="cards">
                <div class="card">
                    <div class="box">
                        <h1><?= $orderManager->getTotalOrders() ?></h1>
                        <h3>Total Orders</h3>
                    </div>
                    <div class="icon-case">
                        <img src="../img/admin/students.png" alt="">
                    </div>
                </div>
                <div class="card">
                    <div class="box">
                        <h1><?= $orderManager->getPendingOrders() ?></h1>
                        <h3>Pending Orders</h3>
                    </div>
                    <div class="icon-case">
                        <img src="../img/admin/teachers.png" alt="">
                    </div>
                </div>
            </div>
            
            <?php if($orderManager->getErrorMessage()): ?>
                <div class="alert alert-danger"><?= $orderManager->getErrorMessage() ?></div>
            <?php endif; ?>

            <div class="content-2">
                <div class="recent-payment">
                    <div class="title">
                        <h2>Order Management</h2>
                    </div>
                    <table class="appointment-table">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Package</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                        
                        <?php if (!empty($orderManager->getOrders())): ?>
                            <?php foreach ($orderManager->getOrders() as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['ord_id']) ?></td>
                                    <td><?= htmlspecialchars($row['cus_name']) ?></td>
                                    <td><?= htmlspecialchars($row['pkg_name']) ?></td>
                                    <td><?= htmlspecialchars($row['ord_date']) ?></td>
                                    <td><?= htmlspecialchars($row['ord_pay_method']) ?></td>
                                    <td>
                                        <form class="status-form">
                                            <input type="hidden" name="update_order" value="1">
                                            <input type="hidden" name="order_id" value="<?= $row['ord_id'] ?>">
                                            <select name="status" class="status-select">
                                                <option value="Pending" <?= $row['ord_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="In Progress" <?= $row['ord_status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                                <option value="Done" <?= $row['ord_status'] === 'Done' ? 'selected' : '' ?>>Done</option>
                                                <option value="Cancelled" <?= $row['ord_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class='action-buttons'>
                                        <a href='#' class='action-btn btn-view' onclick='openModal(<?= $row["ord_id"] ?>, "<?= htmlspecialchars(addslashes($row['cus_name'])) ?>", "", "<?= htmlspecialchars(addslashes($row['pkg_desc'])) ?>")'><i class="fas fa-eye"></i> View</a>
                                        <a href='#' class='action-btn btn-delete' onclick='deleteOrder(<?= $row["ord_id"] ?>)'><i class="fas fa-trash"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan='8'>No orders found</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- View Order Modal -->
    <div id="viewOrderModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2>Order Details</h2>
            <div class="modal-body">
                <div class="customer-info"><label>Package:</label> <span id="modalPackageName"></span></div>
                <div class="customer-info"><label>Package Inclusion:</label> <span id="modalAppointmentDesc"></span></div>
                <div class="customer-info"><label>Notes:</label> <span id="modalNotes"></span></div>
            </div>
        </div>
    </div>
    
    <!-- Delete Order Confirmation Modal -->
    <div id="deleteOrderModal" class="modal">
        <div class="modal-content">
            <span class="close">×</span>
            <h2>Confirm Deletion</h2>
            <div class="modal-body">
                <p>Are you sure you want to delete Order #<span id="delete_order_id_display"></span>?</p>
                <p>This action cannot be undone.</p>
                <form method="post" action="">
                    <input type="hidden" id="delete_order_id" name="delete_order_id">
                    <div style="text-align: right;">
                        <button type="button" onclick="document.getElementById('deleteOrderModal').style.display='none'" class="action-btn" style="background-color: #6c757d; color: white;">Cancel</button>
                        <button type="submit" name="delete_order" class="action-btn btn-delete">Delete Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/order.js"></script>
    <script>
        const ordersData = <?= $ordersData ?>;

        document.querySelectorAll('.modal .close').forEach(closeBtn => {
            closeBtn.addEventListener('click', () => {
                closeBtn.closest('.modal').style.display = 'none';
            });
        });

        // Handle status update with AJAX and show alert
        document.querySelectorAll('.status-form').forEach(form => {
            form.addEventListener('change', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message); // Show success message as an alert
                        location.reload(); // Refresh the page to reflect the updated status
                    } else {
                        alert('Error: ' + (data.message || 'Failed to update status.'));
                    }
                })
                .catch(error => {
                    alert('Network error: ' + error.message);
                });
            });
        });
    </script>
</body>
</html>