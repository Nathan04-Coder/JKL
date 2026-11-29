<?php
   // AdminPanel.php

   class AdminPanel {
       private $conn;
       private $auth;
       private $user;
       private $customerCount;
       private $adminCount;
       private $appointments;

       // Getters
       public function getUser() {
           return $this->user;
       }

       public function getCustomerCount() {
           return $this->customerCount;
       }

       public function getAdminCount() {
           return $this->adminCount;
       }

       public function getAppointments() {
           return $this->appointments;
       }

       public function __construct($conn, $auth) {
           $this->conn = $conn;
           $this->auth = $auth;

           // Check admin role
           if (!$this->auth->isAdmin()) {
               error_log("Redirecting to login.php: user_id or role check failed");
               header("Location: login.php");
               exit();
           }

           // Define user data from session
           $this->user = [
               'id' => $_SESSION['user_id'],
               'role' => $_SESSION['user_role'] ?? 'customer',
               'name' => $_SESSION['user_name'] ?? 'Admin'
           ];

           // Initialize counts and appointments
           $this->customerCount = 0;
           $this->adminCount = 0;
           $this->appointments = [];
       }

       // Handle appointment status updates and deletions
       public function handleEditDeletions() {
           if ($_SERVER['REQUEST_METHOD'] === 'POST') {
               if (isset($_POST['update_status'])) {
                   try {
                       $stmt = $this->conn->prepare("UPDATE appointment SET app_stat = :status WHERE app_id = :id");
                       $stmt->execute([
                           'status' => $_POST['status'],
                           'id' => $_POST['app_id']
                       ]);
                       $_SESSION['message'] = "Status updated successfully!";
                   } catch (PDOException $e) {
                       error_log("Error updating status for app_id {$_POST['app_id']}: " . $e->getMessage());
                       $_SESSION['error'] = "Error updating status: " . $e->getMessage();
                   }
               }
               
               if (isset($_POST['delete_appointment'])) {
                   try {
                       // First verify the appointment exists
                       $checkStmt = $this->conn->prepare("SELECT app_id FROM appointment WHERE app_id = :id");
                       $checkStmt->execute(['id' => $_POST['app_id']]);
                       
                       if ($checkStmt->rowCount() > 0) {
                           $stmt = $this->conn->prepare("DELETE FROM appointment WHERE app_id = :id");
                           $stmt->execute(['id' => $_POST['app_id']]);
                           $_SESSION['message'] = "Appointment deleted successfully!";
                       } else {
                           $_SESSION['error'] = "Appointment not found or already deleted.";
                       }
                   } catch (PDOException $e) {
                       error_log("Error deleting appointment: " . $e->getMessage());
                       $_SESSION['error'] = "Error deleting appointment: " . $e->getMessage();
                   }
               }
               
               header("Location: admin.php");
               exit();
           }
       }

       // Count users by role
       private function countUsersByRole($role) {
           $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE user_role = :role");
           $stmt->execute(['role' => $role]);
           return $stmt->fetchColumn();
       }

       // Load data
       public function loadData() {
           try {
               // Get counts
               $this->customerCount = $this->countUsersByRole('customer');
               $this->adminCount = $this->countUsersByRole('admin');

               // Get appointments with address
               $stmt = $this->conn->prepare("
                   SELECT a.app_id, u.user_fname, u.user_lname, u.user_phone_num, u.user_email_add, u.user_address,
                          a.app_date, a.app_time, a.app_desc, a.app_stat 
                   FROM appointment a
                   JOIN users u ON a.user_id = u.user_id
                   WHERE u.user_role = 'customer'
                   ORDER BY a.app_date DESC, a.app_time DESC
               ");
               $stmt->execute();
               $this->appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
           } catch (PDOException $e) {
               error_log("Database error in loadData: " . $e->getMessage());
               $_SESSION['error'] = "Error loading data: " . $e->getMessage();
           }
       }
   }
   ?>