<?php
// inventory.php - Manages the inventory of furniture packages

// Disable error display for AJAX requests to prevent HTML output in JSON responses
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

require_once '../LOGIN/Auth.php';
require_once '../LOGIN/db_connect.php';

// Instantiate Database class and get PDO connection
try {
    $db = new Database();
    $conn = $db->getConnection();
} catch (Exception $e) {
    die("Error: Database connection failed. " . $e->getMessage());
}

session_start();

// Initialize authentication
$auth = new Auth($conn);

// Redirect to login if not logged in
if (!$auth->isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

// Restrict access to admins only
if (!$auth->isAdmin()) {
    header("Location: ../about_us.html");
    exit();
}

// Get current user's name from session
$userName = $_SESSION['user_name'] ?? 'Admin';
$userId = $_SESSION['user_id'] ?? null;

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    try {
        $conn->beginTransaction();

        if ($_POST['action'] === 'edit') {
            $invId = (int)($_POST['inv_id'] ?? 0);
            $pkgDesc = trim($_POST['pkg_desc'] ?? '');
            $quantity = (int)($_POST['quantity'] ?? 0);

            if (empty($pkgDesc) || $quantity < 0 || $invId <= 0) {
                throw new Exception("Invalid input data: Description cannot be empty and quantity must be non-negative");
            }

            // Get current package data
            $stmt = $conn->prepare("
                SELECT i.INV_ID, p.PKG_ID, p.PKG_NAME, p.PKG_DESC, i.INV_QUANTITY
                FROM INVENTORY i
                JOIN PACKAGE p ON i.PKG_ID = p.PKG_ID
                WHERE i.INV_ID = :inv_id
            ");
            $stmt->execute(['inv_id' => $invId]);
            $package = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$package) {
                throw new Exception("Package not found");
            }

            // Update package description
            $stmt = $conn->prepare("
                UPDATE PACKAGE 
                SET PKG_DESC = :pkg_desc
                WHERE PKG_ID = :pkg_id
            ");
            $stmt->execute([
                'pkg_desc' => $pkgDesc,
                'pkg_id' => $package['PKG_ID']
            ]);

            // Update inventory quantity
            $stmt = $conn->prepare("
                UPDATE INVENTORY 
                SET INV_QUANTITY = :quantity, 
                    INV_LAST_EDIT_BY = :edit_by, 
                    INV_LAST_EDIT_TIME = CURRENT_TIMESTAMP
                WHERE INV_ID = :inv_id
            ");
            $stmt->execute([
                'quantity' => $quantity,
                'edit_by' => $userName,
                'inv_id' => $invId
            ]);

            // Log the edit
            $oldData = json_encode([
                'name' => $package['PKG_NAME'],
                'desc' => $package['PKG_DESC'],
                'quantity' => $package['INV_QUANTITY']
            ]);
            $newData = json_encode(['name' => $package['PKG_NAME'], 'desc' => $pkgDesc, 'quantity' => $quantity]);
            
            $stmt = $conn->prepare("
                INSERT INTO PACKAGE_EDIT_LOG (
                    PEL_TIME_EDIT, PEL_EDIT_TYPE, PEL_OLD_DATA, PEL_NEW_DATA, PKG_ID, USER_ID
                ) VALUES (
                    CURRENT_TIMESTAMP, 'UPDATE', :old_data, :new_data, :pkg_id, :user_id
                )
            ");
            $stmt->execute([
                'old_data' => $oldData,
                'new_data' => $newData,
                'pkg_id' => $package['PKG_ID'],
                'user_id' => $userId
            ]);

            $conn->commit();
            $response['success'] = true;
            $response['message'] = 'Package updated successfully';
            
        } elseif ($_POST['action'] === 'delete') {
            $invId = (int)($_POST['inv_id'] ?? 0);
            if ($invId <= 0) {
                throw new Exception("Invalid inventory ID");
            }

            // Get package details for logging
            $stmt = $conn->prepare("
                SELECT i.PKG_ID, p.PKG_NAME, p.PKG_DESC, i.INV_QUANTITY
                FROM INVENTORY i
                JOIN PACKAGE p ON i.PKG_ID = p.PKG_ID
                WHERE i.INV_ID = :inv_id
            ");
            $stmt->execute(['inv_id' => $invId]);
            $package = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$package) {
                throw new Exception("Inventory item not found");
            }

            // Delete from inventory
            $stmt = $conn->prepare("DELETE FROM INVENTORY WHERE INV_ID = :inv_id");
            $stmt->execute(['inv_id' => $invId]);

            // Log the deletion
            $oldData = json_encode([
                'name' => $package['PKG_NAME'],
                'desc' => $package['PKG_DESC'],
                'quantity' => $package['INV_QUANTITY']
            ]);
            
            $stmt = $conn->prepare("
                INSERT INTO PACKAGE_EDIT_LOG (
                    PEL_TIME_EDIT, PEL_EDIT_TYPE, PEL_OLD_DATA, PEL_NEW_DATA, PKG_ID, USER_ID
                ) VALUES (
                    CURRENT_TIMESTAMP, 'DELETE', :old_data, '', :pkg_id, :user_id
                )
            ");
            $stmt->execute([
                'old_data' => $oldData,
                'pkg_id' => $package['PKG_ID'],
                'user_id' => $userId
            ]);

            $conn->commit();
            $response['success'] = true;
            $response['message'] = 'Package deleted successfully';
        }
    } catch (Exception $e) {
        $conn->rollBack();
        $response['message'] = $e->getMessage();
        error_log("Error in inventory operation: " . $e->getMessage());
    }

    // Clear output buffer to ensure only JSON is sent
    ob_clean();
    echo json_encode($response);
    exit();
}

// Fetch inventory data
try {
    $stmt = $conn->query("
        SELECT 
            i.INV_ID AS id,
            p.PKG_ID AS pkg_id,
            p.PKG_NAME AS name,
            p.PKG_DESC AS description,
            i.INV_QUANTITY AS quantity,
            i.INV_LAST_EDIT_BY AS last_edit_by,
            i.INV_LAST_EDIT_TIME AS last_edit_time,
            CASE
                WHEN i.INV_QUANTITY = 0 THEN 'Out of Stock'
                WHEN i.INV_QUANTITY <= 5 THEN 'Low Stock'
                ELSE 'In Stock'
            END AS status
        FROM INVENTORY i
        JOIN PACKAGE p ON i.PKG_ID = p.PKG_ID
        ORDER BY i.INV_ID
    ");
    $inventoryItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching inventory: " . $e->getMessage());
}

// Calculate summary stats
$totalPackages = count($inventoryItems);
$totalItems = array_sum(array_column($inventoryItems, 'quantity'));
$lowStockCount = count(array_filter($inventoryItems, fn($item) => $item['status'] === 'Low Stock'));

// Handle status filtering
$filteredItems = $inventoryItems;
$selectedStatus = '';

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $selectedStatus = $_GET['status'];
    $filteredItems = array_filter($inventoryItems, fn($item) => $item['status'] == $selectedStatus);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/admin.css">
    <title>Inventory Management</title>
    <style>
        .filter-options {
            margin-bottom: 20px;
        }
        .filter-options select {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .action-buttons {
            margin-top: 20px;
        }
        .btn-edit, .btn-delete, .btn-submit, .btn-cancel {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit {
            background-color: #2196F3;
            margin-right: 5px;
        }
        .btn-delete {
            background-color: #f44336;
        }
        .btn-submit {
            background-color: #4CAF50;
        }
        .btn-cancel {
            background-color: #757575;
            margin-left: 10px;
        }
        .low-stock {
            color: orange;
            font-weight: bold;
        }
        .out-of-stock {
            color: red;
            font-weight: bold;
        }
        .inventory-summary {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            max-width: 500px;
            width: 90%;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .error, .success {
            margin-bottom: 10px;
            padding: 10px;
            border-radius: 5px;
        }
        .error {
            color: red;
            background-color: #ffe6e6;
        }
        .success {
            color: green;
            background-color: #e6ffe6;
        }
    </style>
</head>
<body>
    <div class="side-menu">
        <div class="brand-name">
            <h1>Admin</h1>
        </div>
        <ul>
            <li><a href="../admin.php"><img src="../img/admin/dashboard (2).png" alt="Dashboard"><span>Dashboard</span></a></li>
            <li><a href="../ORDERS/Order.php"><img src="../img/admin/reading-book (1).png" alt="Orders"><span>Orders</span></a></li>
            <li><a href="inventory.php" class="active"><img src="../img/admin/teacher2.png" alt="Inventory"><span>Inventory</span></a></li>
            <li><a href="../USER/user.php"><img src="../img/admin/user.png" alt="Admin"><span>Admin</span></a></li>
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
                        <img src="../img/admin/user.png" alt="User">
                    </div>
                    <span><?php echo htmlspecialchars($userName); ?></span>
                    <a href="../LOGIN/Logout.php" class="btn">Logout</a>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="cards">
                <div class="card">
                    <div class="box">
                        <h1><?php echo $totalPackages; ?></h1>
                        <h3>Packages</h3>
                    </div>
                    <div class="icon-case">
                        <img src="../img/admin/students.png" alt="Packages">
                    </div>
                </div>
                
                <div class="card">
                    <div class="box">
                        <h1><?php echo $lowStockCount; ?></h1>
                        <h3>Low Stock Items</h3>
                    </div>
                    <div class="icon-case">
                        <img src="../img/admin/schools.png" alt="Low Stock">
                    </div>
                </div>
            </div>

            <div class="content-2">
                <div class="recent-payment">
                    <div class="title">
                        <h2>Package Inventory</h2>
                    </div>
                    
                    <div class="filter-options">
                        <form method="GET" action="inventory.php">
                            <label for="status-filter">Filter by Status:</label>
                            <select id="status-filter" name="status" onchange="this.form.submit()">
                                <option value="">All Statuses</option>
                                <option value="In Stock" <?= ($selectedStatus == 'In Stock') ? 'selected' : '' ?>>In Stock</option>
                                <option value="Low Stock" <?= ($selectedStatus == 'Low Stock') ? 'selected' : '' ?>>Low Stock</option>
                                <option value="Out of Stock" <?= ($selectedStatus == 'Out of Stock') ? 'selected' : '' ?>>Out of Stock</option>
                            </select>
                        </form>
                    </div>
                    
                    <div id="message" class="success" style="display: none;"></div>
                    
                    <table id="inventory-table">
                        <tr>
                            <th>ID</th>
                            <th>Package Name</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                        <?php foreach ($filteredItems as $item): ?>
                            <tr>
                                <td><?= $item['id'] ?></td>
                                <td><?= htmlspecialchars($item['name']) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td class="<?= $item['status'] === 'Low Stock' ? 'low-stock' : ($item['status'] === 'Out of Stock' ? 'out-of-stock' : '') ?>">
                                    <?= $item['status'] ?>
                                </td>
                                <td>
                                    <button class="btn-edit" onclick='openEditModal(<?= json_encode($item) ?>)'>Edit</button>
                                    <button class="btn-delete" onclick="confirmDelete(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>')">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($filteredItems)): ?>
                            <tr><td colspan="5" style="text-align: center;">No packages found</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Edit Package</h2>
            <div id="modalError" class="error" style="display: none;"></div>
            <form id="packageForm">
                <input type="hidden" id="inv_id" name="inv_id">
                <input type="hidden" id="action" name="action" value="edit">
                <div class="form-group">
                    <label for="pkg_name">Package Name</label>
                    <input type="text" id="pkg_name" name="pkg_name" readonly>
                </div>
                <div class="form-group">
                    <label for="pkg_desc">Description</label>
                    <textarea id="pkg_desc" name="pkg_desc" rows="6" required placeholder="Enter package description"></textarea>
                </div>
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0" required>
                </div>
                <button type="submit" class="btn-submit">Submit</button>
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(item) {
            console.log('Editing item:', item);
            if (!item.id) {
                alert('Error: Invalid package ID.');
                return;
            }
            document.getElementById('modalTitle').textContent = 'Edit Package';
            document.getElementById('inv_id').value = item.id || '';
            document.getElementById('pkg_name').value = item.name || '';
            document.getElementById('pkg_desc').value = item.description || '';
            document.getElementById('quantity').value = item.quantity || 0;
            document.getElementById('modalError').style.display = 'none';
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function showMessage(message, isError = false) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = message;
            messageDiv.className = isError ? 'error' : 'success';
            messageDiv.style.display = 'block';
            setTimeout(() => { messageDiv.style.display = 'none'; }, 3000);
        }

        function confirmDelete(invId, pkgName) {
            if (!confirm(`Are you sure you want to delete "${pkgName}"? This action cannot be undone.`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('inv_id', invId);

            fetch('inventory.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(result => {
                if (result.success) {
                    showMessage(result.message);
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    showMessage(result.message, true);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('An error occurred during deletion.', true);
            });
        }

        document.getElementById('packageForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            try {
                const response = await fetch('inventory.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('Server response:', result);
                
                if (result.success) {
                    showMessage(result.message);
                    closeModal('editModal');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    document.getElementById('modalError').textContent = result.message || 'An error occurred.';
                    document.getElementById('modalError').style.display = 'block';
                }
            } catch (error) {
                console.error('Fetch error:', error);
                document.getElementById('modalError').textContent = `Error: ${error.message}`;
                document.getElementById('modalError').style.display = 'block';
            }
        });
    </script>
</body>
</html>