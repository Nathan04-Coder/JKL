<?php
header('Content-Type: application/json');

require_once 'LOGIN/db_connect.php';
require_once 'LOGIN/Auth.php';

try {
    // Get the raw POST data
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (!isset($input['product']) || !isset($input['customerInfo']['name']) || !isset($input['customerInfo']['email'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    $db = new Database();
    $conn = $db->getConnection();
    $auth = new Auth($conn);

    // Map product title to pkg_id
    $productMap = [
        'Single Bed Package' => 1,
        'Double Bed Package' => 2,
        'Queen Bed Package' => 3,
        'Wardrobe Starter Package' => 4,
        'Sliding Wardrobe Package' => 5,
        'Walk-in Wardrobe Package' => 6,
        'Kitchen Cabinet Complete Package' => 7,
        'Kitchen Cabinet Standard Package' => 8,
        'Kitchen Cabinet Basic Package' => 9,
        'Dining Set Complete Package' => 10,
        'Dining Set Premium Package' => 11,
        'Dining Set Family Package' => 12,
        'Living Room L-Shaped Package' => 13,
        'Living Room Sectional Package' => 14,
        'Living Room Classic Package' => 15,
        'Door Installation Package' => 16,
        'French Door Package' => 17,
        'Sliding Door Package' => 18,
        'Herringbone Flooring Package' => 19,
        'Solid Wood Flooring Package' => 20,
        'Chevron Flooring Package' => 21,
        'French Window Package' => 22,
        'Sliding Window Package' => 23,
        'Casement Window Package' => 24,
        'Window Grill Security Package' => 25,
        'Window Grill Elegance Package' => 26,
        'Window Grill Diamond Package' => 27,
        'Stainless Steel Gate Package' => 28,
        'Sliding Gate Package' => 29,
        'Driveway Gate Package' => 30,
        'Stainless Steel Railing Package' => 31,
        'Glass Railing Package' => 32,
        'Metal Railing Package' => 33
    ];

    $pkg_id = $productMap[$input['product']] ?? null;
    if (!$pkg_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid product: ' . htmlspecialchars($input['product'])]);
        exit;
    }

    // Get user_id from session if logged in, or create guest user
    $user_id = null;
    if ($auth->isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
        error_log("Logged in user_id: " . $user_id);
    } else {
        // Fallback: Create or use existing guest user
        $email = $input['customerInfo']['email'];
        $name = $input['customerInfo']['name'];
        $phone = $input['customerInfo']['phone'] ?? '';

        $nameParts = explode(' ', $name, 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? 'Guest';

        $stmt = $conn->prepare("SELECT user_id FROM USERS WHERE user_email_add = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $user_id = $user['user_id'];
        } else {
            $stmt = $conn->prepare("
                INSERT INTO USERS (user_fname, user_lname, user_phone_num, user_email_add, user_address, user_password_hash, user_role)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                RETURNING user_id
            ");
            $stmt->execute([
                $firstName,
                $lastName,
                $phone,
                $email,
                'Not provided',
                password_hash('guest', PASSWORD_DEFAULT), // Dummy password hash
                'customer'
            ]);
            $user_id = $stmt->fetchColumn();
            if (!$user_id) {
                throw new Exception("Failed to retrieve user_id for new guest user.");
            }
        }
    }

    if (!$user_id) {
        throw new Exception("User ID is not set.");
    }

    // Start transaction
    $conn->beginTransaction();

    // Insert into ORDERS table
    $stmt = $conn->prepare("
        INSERT INTO ORDERS (ord_date, ord_status, ord_pay_method, ord_notes, pkg_id, user_id)
        VALUES (?, ?, ?, ?, ?, ?)
        RETURNING ord_id
    ");

    $ord_date = date('Y-m-d');
    $ord_status = 'Pending';
    $ord_pay_method = $input['ord_pay_method'] ?? 'Pending';
    $ord_notes = $input['ord_notes'] ?? '';

    $stmt->execute([
        $ord_date,
        $ord_status,
        $ord_pay_method,
        $ord_notes,
        $pkg_id,
        $user_id
    ]);

    $order_id = $stmt->fetchColumn();
    if ($order_id === false) {
        throw new Exception("Failed to retrieve ord_id after insert.");
    }
    error_log("Order ID generated: " . $order_id);

    // Insert into APPOINTMENT table
    if (isset($input['appointmentInfo']['date']) && isset($input['appointmentInfo']['time'])) {
        $stmt = $conn->prepare("
            INSERT INTO APPOINTMENT (app_date, app_time, app_desc, app_stat, user_id)
            VALUES (?, ?, ?, ?, ?)
            RETURNING app_id
        ");
        $app_desc = $input['appointmentInfo']['app_desc'] ?? 'Order consultation for ' . $input['product'];
        $stmt->execute([
            $input['appointmentInfo']['date'],
            $input['appointmentInfo']['time'],
            $app_desc,
            'Pending',
            $user_id
        ]);
        $app_id = $stmt->fetchColumn();
        if ($app_id === false) {
            throw new Exception("Failed to retrieve app_id after insert.");
        }
        error_log("Appointment ID generated: " . $app_id);
    }

    // Commit transaction
    $conn->commit();

    // Return success response with order reference
    echo json_encode([
        'success' => true,
        'message' => 'Order successfully saved',
        'orderReference' => $order_id
    ]);

} catch (Exception $e) {
    // Rollback transaction on error
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("Error saving order: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error saving order: ' . $e->getMessage()
    ]);
}
?>