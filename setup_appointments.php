<?php
/**
 * Database Setup for Hospital Appointment System
 * Run this once to create the appointments table
 */

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital_appointment";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "Connected to database successfully.<br>";
    
    // Create appointments table
    $sql = "CREATE TABLE IF NOT EXISTS appointments (
        id VARCHAR(50) PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        department VARCHAR(100),
        appointment_date DATE NOT NULL,
        time_slot VARCHAR(20) NOT NULL,
        reason TEXT,
        status ENUM('pending', 'approved', 'cancelled', 'completed') DEFAULT 'pending',
        appointment_type VARCHAR(50) DEFAULT 'in-person',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patient (patient_id),
        INDEX idx_doctor (doctor_id),
        INDEX idx_date (appointment_date),
        INDEX idx_status (status)
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Appointments table created successfully!<br>";
    } else {
        echo "Error creating table: " . $conn->error . "<br>";
    }
    
    // Create notifications table if not exists
    $sql2 = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT,
        type VARCHAR(50) DEFAULT 'general',
        is_read TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_is_read (is_read)
    )";
    
    if ($conn->query($sql2) === TRUE) {
        echo "Notifications table ready!<br>";
    } else {
        echo "Error: " . $conn->error . "<br>";
    }
    
    echo "<br>✅ Database setup complete!";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; background: #f5f7fa; }
        .container { max-width: 500px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #667eea; margin-bottom: 20px; }
        p { color: #666; line-height: 1.6; }
        a { color: #667eea; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Hospital Appointment System</h1>
        <p>This script sets up the required database tables.</p>
        <p>If you see error messages above, please:</p>
        <ol>
            <li>Make sure WAMP is running</li>
            <li>Create a database named "hospital_appointment" in phpMyAdmin</li>
            <li>Update the password if needed in this file</li>
        </ol>
        <p><a href="index.php">Go to Home</a></p>
    </div>
</body>
</html>