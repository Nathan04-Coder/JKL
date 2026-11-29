<?php
require_once '../LOGIN/db_connect.php';

class UserManager {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function addAdmin($data) {
        $sql = "INSERT INTO USERS (user_fname, user_lname, user_phone_num, user_email_add, user_address, user_password_hash, user_role) 
                VALUES (?, ?, ?, ?, ?, ?, 'admin')";
        $stmt = $this->conn->prepare($sql);
        
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        return $stmt->execute([
            $data['fname'],
            $data['lname'],
            $data['phone'],
            $data['email'],
            $data['address'],
            $hashed_password
        ]);
    }

    public function updateAdmin($data) {
        if (!empty($data['password'])) {
            $sql = "UPDATE USERS SET user_fname = ?, user_lname = ?, user_phone_num = ?, 
                    user_email_add = ?, user_address = ?, user_password_hash = ? 
                    WHERE user_id = ?";
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            $params = [
                $data['fname'],
                $data['lname'],
                $data['phone'],
                $data['email'],
                $data['address'],
                $hashed_password,
                $data['admin_id']
            ];
        } else {
            $sql = "UPDATE USERS SET user_fname = ?, user_lname = ?, user_phone_num = ?, 
                    user_email_add = ?, user_address = ? WHERE user_id = ?";
            $params = [
                $data['fname'],
                $data['lname'],
                $data['phone'],
                $data['email'],
                $data['address'],
                $data['admin_id']
            ];
        }
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    public function moveToHistory($userId, $reason = 'Deleted by admin') {
        try {
            if (!is_numeric($userId) || $userId <= 0) {
                throw new Exception("Invalid USER_ID provided: " . $userId);
            }

            // Disable autocommit for this transaction
            $this->conn->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
            $this->conn->beginTransaction();
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // 1. Fetch all user details to store in History
            $sql = "SELECT user_id, user_fname, user_lname, user_email_add, user_role, user_phone_num, user_address FROM USERS WHERE user_id = ?";
            $selectStmt = $this->conn->prepare($sql);
            $selectStmt->execute([$userId]);
            $user = $selectStmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new Exception("User not found with USER_ID: " . $userId);
            }

            // 2. Insert into History with all user details, using fallbacks for null values
            $insertStmt = $this->conn->prepare("
                INSERT INTO History (user_id, deletion_date, deletion_reason, user_fname, user_lname, user_email, user_role, user_phone_num, user_address) 
                VALUES (?, NOW(), ?, COALESCE(?, 'Unknown'), COALESCE(?, 'Unknown'), COALESCE(?, 'unknown@example.com'), COALESCE(?, 'Unknown'), ?, ?)
            ");
            $insertSuccess = $insertStmt->execute([
                $userId,
                $reason,
                $user['user_fname'],
                $user['user_lname'],
                $user['user_email_add'],
                $user['user_role'],
                $user['user_phone_num'],
                $user['user_address']
            ]);

            $rowCount = $insertStmt->rowCount();
            if ($rowCount !== 1) {
                throw new Exception("Insert failed for USER_ID $userId: Expected 1 row inserted, got $rowCount");
            }

            // Pre-commit verification
            $preCommitStmt = $this->conn->prepare("SELECT * FROM History WHERE user_id = ?");
            $preCommitStmt->execute([$userId]);
            $preCommitRow = $preCommitStmt->fetch(PDO::FETCH_ASSOC);

            // 3. Delete from USERS
            $deleteStmt = $this->conn->prepare("DELETE FROM USERS WHERE user_id = ?");
            $deleteSuccess = $deleteStmt->execute([$userId]);

            if (!$deleteSuccess) {
                $errorInfo = $deleteStmt->errorInfo();
                throw new Exception("Delete failed for USER_ID $userId: " . print_r($errorInfo, true));
            }

            $this->conn->commit();

            // Post-commit verification
            sleep(2); // Increased delay to ensure commit propagates
            $verifyStmt = $this->conn->prepare("SELECT * FROM History WHERE user_id = ?");
            $verifyStmt->execute([$userId]);
            $insertedRow = $verifyStmt->fetch(PDO::FETCH_ASSOC);
            if ($insertedRow) {
                echo "<script>alert('User with ID $userId has been moved to history.');</script>";
            } else {
                // Log the last inserted row to check state if verification fails
                $lastStmt = $this->conn->query("SELECT * FROM History ORDER BY history_id DESC LIMIT 1");
                $lastRow = $lastStmt->fetch(PDO::FETCH_ASSOC);
            }

            // Re-enable autocommit
            $this->conn->setAttribute(PDO::ATTR_AUTOCOMMIT, true);

            return true;

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("moveToHistory Error for USER_ID $userId at " . date('Y-m-d H:i:s') . ": " . $e->getMessage());
            echo "<script>alert('Error moving user with ID $userId to history: " . addslashes($e->getMessage()) . "');</script>";
            $this->conn->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
            return false;
        }
    }

    public function getAdmins() {
        $stmt = $this->conn->query("SELECT user_id as id, user_fname as fname, user_lname as lname, 
                                    user_email_add as email, user_phone_num as phone, user_address as address, 
                                    user_role as role 
                                    FROM USERS WHERE user_role = 'admin' ORDER BY user_id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomers() {
        $stmt = $this->conn->query("SELECT user_id as id, CONCAT(user_fname, ' ', user_lname) as name, 
                                    user_email_add as email, user_role as role 
                                    FROM USERS WHERE user_role = 'customer' ORDER BY user_id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHistory() {
        $stmt = $this->conn->query("SELECT user_id, user_fname, user_lname, user_email, user_role, deletion_date, deletion_reason, user_phone_num, user_address 
                                    FROM History ORDER BY history_id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>