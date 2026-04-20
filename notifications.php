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
    // Get user's notifications
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    echo json_encode($notifications);
}
elseif ($method === 'PUT') {
    // Mark notification as read
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $input['notification_id'], $user['id']);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
elseif ($method === 'POST') {
    // Create notification (for appointments reminders, etc.)
    // Use session user ID for security, or allow override for admin functions
    $input = json_decode(file_get_contents('php://input'), true);
    $notification_user_id = isset($input['user_id']) ? $input['user_id'] : $user['id'];
    $title = isset($input['title']) ? $input['title'] : '';
    $message = isset($input['message']) ? $input['message'] : '';
    $type = isset($input['type']) ? $input['type'] : 'general';

    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $notification_user_id, $title, $message, $type);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
elseif ($method === 'DELETE') {
    // Clear all notifications for the user
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['clear_all']) && $input['clear_all'] === true) {
        // Clear all notifications
        $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'All notifications cleared']);
    }
    elseif (isset($input['notification_id'])) {
        // Clear single notification
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $input['notification_id'], $user['id']);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Notification deleted']);
    }
    else {
        http_response_code(400);
        echo json_encode(['error' => 'Missing notification_id or clear_all parameter']);
    }
}
$conn->close();
?>
