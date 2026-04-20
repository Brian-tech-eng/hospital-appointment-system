<?php
session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
$user = $_SESSION['user'];

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

// Database connection
$conn = new mysqli("localhost", "root", "", "hospital_appointment");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

if ($method === 'GET') {
    // Get payment details for a specific appointment
    if (isset($_GET['appointment_id'])) {
        $appointment_id = intval($_GET['appointment_id']);
        $stmt = $conn->prepare("SELECT p.*, a.date as appointment_date, a.time, d.name as doctor_name 
            FROM payments p 
            LEFT JOIN appointments a ON p.appointment_id = a.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE p.appointment_id = ? AND p.patient_id = ?");
        $stmt->bind_param("ii", $appointment_id, $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            echo json_encode($row);
        }
        else {
            echo json_encode(null);
        }
        exit;
    }

    if ($user['role'] === 'patient') {
        $stmt = $conn->prepare("SELECT p.*, a.date as appointment_date, a.time, a.appointment_type, d.name as doctor_name, d.specialty 
            FROM payments p 
            LEFT JOIN appointments a ON p.appointment_id = a.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE p.patient_id = ? 
            ORDER BY p.created_at DESC");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }
        echo json_encode($payments);
    }
    elseif ($user['role'] === 'admin') {
        $result = $conn->query("SELECT p.*, u.name as patient_name, u.email as patient_email, a.date as appointment_date, a.time, a.appointment_type, d.name as doctor_name, d.specialty 
            FROM payments p 
            LEFT JOIN users u ON p.patient_id = u.id
            LEFT JOIN appointments a ON p.appointment_id = a.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            ORDER BY p.created_at DESC");
        $payments = [];
        while ($row = $result->fetch_assoc()) {
            $payments[] = $row;
        }
        echo json_encode($payments);
    }
}
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (!isset($input['appointment_id']) || !isset($input['amount']) || !isset($input['payment_method'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    $appointment_id = intval($input['appointment_id']);
    $amount = floatval($input['amount']);
    $payment_method = $input['payment_method'];

    // Check for existing payment for this appointment
    $check_stmt = $conn->prepare("SELECT id, status FROM payments WHERE appointment_id = ? AND patient_id = ?");
    $check_stmt->bind_param("ii", $appointment_id, $user['id']);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_row = $check_result->fetch_assoc()) {
        // Payment already exists
        if ($check_row['status'] === 'paid') {
            http_response_code(400);
            echo json_encode(['error' => 'Payment already completed for this appointment']);
            exit;
        }
        // Update existing pending payment
        $transaction_id = ($payment_method === 'cash') ? NULL : 'TXN' . time() . rand(1000, 9999);
        $status = ($payment_method === 'cash') ? 'pending' : 'paid';

        $update_stmt = $conn->prepare("UPDATE payments SET amount = ?, payment_method = ?, status = ?, transaction_id = ?, created_at = NOW() WHERE id = ?");
        $update_stmt->bind_param("dsssi", $amount, $payment_method, $status, $transaction_id, $check_row['id']);

        if ($update_stmt->execute()) {
            // Update appointment status
            $apt_status = ($payment_method === 'cash') ? 'confirmed' : 'confirmed';
            $stmt2 = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
            $stmt2->bind_param("si", $apt_status, $appointment_id);
            $stmt2->execute();

            // Create notification
            if ($payment_method === 'cash') {
                $notif_msg = "Payment of $" . $amount . " pending. You will pay at the clinic. Transaction ID: N/A";
            }
            else {
                $notif_msg = "Payment of $" . $amount . " completed successfully. Transaction ID: " . $transaction_id;
            }
            $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Payment Update', ?, 'payment')");
            $stmt3->bind_param("is", $user['id'], $notif_msg);
            $stmt3->execute();

            echo json_encode(['success' => true, 'transaction_id' => $transaction_id, 'status' => $status, 'payment_method' => $payment_method]);
        }
        else {
            http_response_code(500);
            echo json_encode(['error' => 'Payment update failed']);
        }
        exit;
    }

    // Create new payment record
    $transaction_id = ($payment_method === 'cash') ? NULL : 'TXN' . time() . rand(1000, 9999);
    $status = ($payment_method === 'cash') ? 'pending' : 'paid';

    $stmt = $conn->prepare("INSERT INTO payments (patient_id, appointment_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iidsss", $user['id'], $appointment_id, $amount, $payment_method, $status, $transaction_id);

    if ($stmt->execute()) {
        $payment_id = $stmt->insert_id;

        // Update appointment status
        $apt_status = ($payment_method === 'cash') ? 'confirmed' : 'confirmed';
        $stmt2 = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt2->bind_param("si", $apt_status, $appointment_id);
        $stmt2->execute();

        // Create notification
        if ($payment_method === 'cash') {
            $notif_msg = "Payment of $" . $amount . " pending. You will pay at the clinic.";
        }
        else {
            $notif_msg = "Payment of $" . $amount . " completed successfully. Transaction ID: " . $transaction_id;
        }
        $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Payment Update', ?, 'payment')");
        $stmt3->bind_param("is", $user['id'], $notif_msg);
        $stmt3->execute();

        echo json_encode(['success' => true, 'payment_id' => $payment_id, 'transaction_id' => $transaction_id, 'status' => $status, 'payment_method' => $payment_method]);
    }
    else {
        http_response_code(500);
        echo json_encode(['error' => 'Payment failed']);
    }
}
elseif ($method === 'PUT') {
    // Admin: Update payment status (e.g., mark cash payment as paid)
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['payment_id']) || !isset($input['status'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    $payment_id = intval($input['payment_id']);
    $status = $input['status'];

    // Only admin can update payment status
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE payments SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $status, $payment_id);

    if ($stmt->execute()) {
        // Get patient_id for notification
        $stmt2 = $conn->prepare("SELECT patient_id, amount FROM payments WHERE id = ?");
        $stmt2->bind_param("i", $payment_id);
        $stmt2->execute();
        $result = $stmt2->get_result();
        if ($row = $result->fetch_assoc()) {
            $notif_msg = "Your payment of $" . $row['amount'] . " has been marked as " . $status;
            $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Payment Update', ?, 'payment')");
            $stmt3->bind_param("is", $row['patient_id'], $notif_msg);
            $stmt3->execute();
        }

        echo json_encode(['success' => true]);
    }
    else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update payment status']);
    }
}
$conn->close();
?>
