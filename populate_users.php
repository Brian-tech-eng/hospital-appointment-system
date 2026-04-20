<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "hospital_appointment");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Truncate table to reset
$conn->query("TRUNCATE TABLE users");

// Read users from JSON
$usersJson = file_get_contents('data/users.json');
$users = json_decode($usersJson, true);

foreach ($users as $user) {
    // Use the already hashed password from JSON
    $hashedPassword = $user['password'];

    // Prepare insert statement without ID (AUTO_INCREMENT)
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, name, email, phone, dob, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $user['username'], $hashedPassword, $user['role'], $user['name'], $user['email'], $user['phone'], $user['dob'], $user['address']);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
echo "Users populated successfully.";
?>
