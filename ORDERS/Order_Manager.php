<?php
// Order_Manager.php - Order management logic
session_start();

// Include required files
require_once '../LOGIN/db_connect.php';
require_once '../LOGIN/Auth.php';

// Create database connection
$database = new Database();
$conn = $database->getConnection();

// Initialize OrderManager
$orderManager = new OrderManager($conn);

class OrderManager {
    private $conn;
    private $auth;
    private $orders = [];
    private $totalOrders = 0;
    private $pendingOrders = 0;
    private $successMessage = '';
    private $errorMessage = '';

    public function getOrders() {
        return $this->orders;
    }

    public function getTotalOrders() {
        return $this->totalOrders;
    }

    public function getPendingOrders() {
        return $this->pendingOrders;
    }

    public function getSuccessMessage() {
        return $this->successMessage;
    }

    public function getErrorMessage() {
        return $this->errorMessage;
    }

    public function __construct($conn) {
        $this->conn = $conn;
        $this->auth = new Auth($conn);
        $this->checkAuthentication();
        $this->handleRequests();
        $this->fetchOrders();
    }

    private function checkAuthentication() {
        if (!$this->auth->isLoggedIn() || !$this->auth->isAdmin()) {
            header("Location: " . (!$this->auth->isLoggedIn() ? "../login.php" : "../about_us.html"));
            exit();
        }
    }

    private function handleRequests() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            header('Content-Type: application/json');
            $response = ['success' => false, 'message' => ''];

            if (isset($_POST['delete_order'])) {
                $this->handleDeleteOrder();
            } elseif (isset($_POST['update_order'])) {
                $this->handleStatusUpdate();
            }

            if ($this->successMessage) {
                $response['success'] = true;
                $response['message'] = $this->successMessage;
            } elseif ($this->errorMessage) {
                $response['message'] = $this->errorMessage;
            }

            echo json_encode($response);
            exit();
        }
    }

    private function handleDeleteOrder() {
        $order_id = filter_input(INPUT_POST, 'delete_order_id', FILTER_SANITIZE_NUMBER_INT);
        if ($order_id) {
            try {
                $this->conn->beginTransaction();

                // Delete the order
                $stmt = $this->conn->prepare("DELETE FROM orders WHERE ord_id = :ord_id");
                $stmt->execute(['ord_id' => $order_id]);

                $this->conn->commit();
                $this->successMessage = "Order #$order_id has been successfully deleted.";
            } catch (PDOException $e) {
                $this->conn->rollBack();
                $this->errorMessage = "Error deleting order: " . $e->getMessage();
                error_log("Error deleting order: " . $e->getMessage());
            }
        } else {
            $this->errorMessage = "Invalid order ID.";
        }
    }

    private function handleStatusUpdate() {
        $order_id = filter_input(INPUT_POST, 'order_id', FILTER_SANITIZE_NUMBER_INT);
        $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
        
        if ($order_id && $status) {
            try {
                $this->conn->beginTransaction();

                // Get the PKG_ID associated with the order
                $stmt = $this->conn->prepare("SELECT pkg_id FROM orders WHERE ord_id = :ord_id");
                $stmt->execute(['ord_id' => $order_id]);
                $pkg_id = $stmt->fetchColumn();

                if ($pkg_id) {
                    // Update the order status
                    $stmt = $this->conn->prepare("UPDATE orders SET ord_status = :status WHERE ord_id = :ord_id");
                    $stmt->execute(['status' => $status, 'ord_id' => $order_id]);

                    // If status is "Done", deduct 1 from inventory quantity
                    if (strtolower($status) === 'done') {
                        $stmt = $this->conn->prepare("
                            UPDATE INVENTORY 
                            SET INV_QUANTITY = INV_QUANTITY - 1,
                                INV_LAST_EDIT_BY = :edit_by,
                                INV_LAST_EDIT_TIME = CURRENT_TIMESTAMP
                            WHERE PKG_ID = :pkg_id AND INV_QUANTITY > 0
                        ");
                        $stmt->execute([
                            'edit_by' => $_SESSION['user_name'] ?? 'Admin',
                            'pkg_id' => $pkg_id
                        ]);

                        // Check if the update affected any rows
                        if ($stmt->rowCount() === 0) {
                            $this->errorMessage = "Error: No inventory available to deduct for package ID $pkg_id.";
                            $this->conn->rollBack();
                            return;
                        }
                    }

                    $this->conn->commit();
                    $this->successMessage = "Order #$order_id status updated to $status.";
                    if (strtolower($status) === 'done') {
                        $this->successMessage .= " Inventory quantity deducted by 1.";
                    }
                } else {
                    throw new Exception("Order not found.");
                }
            } catch (PDOException $e) {
                $this->conn->rollBack();
                $this->errorMessage = "Error updating order: " . $e->getMessage();
                error_log("Error updating order status: " . $e->getMessage());
            }
        } else {
            $this->errorMessage = "Invalid order data.";
        }
    }

    private function fetchOrders() {
        try {
            $stmt = $this->conn->prepare("
                SELECT o.ord_id, 
                       CONCAT(u.user_fname, ' ', u.user_lname) AS cus_name,
                       p.pkg_name,
                       p.pkg_desc,
                       o.ord_date,
                       o.ord_pay_method,
                       o.ord_status,
                       o.ord_notes
                FROM orders o
                JOIN users u ON o.user_id = u.user_id
                JOIN package p ON o.pkg_id = p.pkg_id
                ORDER BY o.ord_date DESC
            ");
            $stmt->execute();
            $this->orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $this->totalOrders = $this->conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM orders WHERE ord_status = 'Pending'");
            $stmt->execute();
            $this->pendingOrders = $stmt->fetchColumn();
            
        } catch (PDOException $e) {
            $this->errorMessage = "Error fetching orders: " . $e->getMessage();
            error_log("Error fetching orders: " . $e->getMessage());
        }
    }
}
?>