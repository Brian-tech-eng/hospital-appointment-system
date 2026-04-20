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
    // Get conversations
    $stmt = $conn->prepare("SELECT m.*, 
        CASE WHEN m.sender_id = ? THEN receiver.name ELSE sender.name END as other_name,
        CASE WHEN m.sender_id = ? THEN receiver.id ELSE sender.id END as other_id
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        LEFT JOIN users receiver ON m.receiver_id = receiver.id
        WHERE m.sender_id = ? OR m.receiver_id = ?
        ORDER BY m.created_at DESC");
    $stmt->bind_param("iiii", $user['id'], $user['id'], $user['id'], $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    echo json_encode($messages);
}
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $user['id'], $input['receiver_id'], $input['subject'], $input['message']);

    if ($stmt->execute()) {
        // Create notification for receiver
        $notif_msg = "New message from " . $user['name'] . ": " . $input['subject'];
        $stmt2 = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'New Message', ?, 'message')");
        $stmt2->bind_param("is", $input['receiver_id'], $notif_msg);
        $stmt2->execute();

        echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
    }
    else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to send message']);
    }
}
elseif ($method === 'PUT') {
    // Mark as read
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $stmt->bind_param("iii", $input['message_id'], $user['id'], $user['id']);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
$conn->close();
?>
