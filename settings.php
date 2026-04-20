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
    // Get user settings
    $stmt = $conn->prepare("SELECT * FROM user_settings WHERE user_id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    }
    else {
        // Create default settings
        $stmt = $conn->prepare("INSERT INTO user_settings (user_id) VALUES (?)");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        echo json_encode([
            'user_id' => $user['id'],
            'dark_mode' => 0,
            'email_notifications' => 1,
            'sms_notifications' => 1,
            'language' => 'en'
        ]);
    }
}
elseif ($method === 'POST' || $method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Upsert settings
    $stmt = $conn->prepare("INSERT INTO user_settings (user_id, dark_mode, email_notifications, sms_notifications, language) 
        VALUES (?, ?, ?, ?, ?) 
        ON DUPLICATE KEY UPDATE dark_mode = ?, email_notifications = ?, sms_notifications = ?, language = ?");
    $stmt->bind_param("iiiiiiiii",
        $user['id'],
        $input['dark_mode'],
        $input['email_notifications'],
        $input['sms_notifications'],
        $input['language'],
        $input['dark_mode'],
        $input['email_notifications'],
        $input['sms_notifications'],
        $input['language']
    );

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    }
    else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update settings']);
    }
}
$conn->close();
?>
