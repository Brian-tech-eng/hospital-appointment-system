<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$messageType = 'error';

// Check for logout message
if (isset($_GET['logged_out']) && $_GET['logged_out'] == 1) {
    $message = 'You have been logged out successfully';
    $messageType = 'success';
}

// Check for registration success message
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $message = 'Successfully registered! Proceed to login.';
    $messageType = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Database connection
    $conn = new mysqli("localhost", "root", "", "hospital_appointment");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Check user credentials (use only columns that exist in your database)
    $stmt = $conn->prepare("SELECT id, username, password, role, name, email, phone, dob, address FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            // Redirect to index with success message
            header('Location: index.php?logged_in=1&username=' . urlencode($user['name'] ?: $user['username']));
            exit;
        }
        else {
            $message = 'Invalid username or password';
        }
    }
    else {
        $message = 'Invalid username or password';
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hospital Appointment System</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            max-width: 350px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.4s ease-out forwards;
        }
        .notification.error {
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
        }
        .notification.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body>
    <?php if ($message): ?>
    <div class="notification <?php echo htmlspecialchars($messageType); ?>" id="notification"><?php echo htmlspecialchars($message); ?></div>
    <script>
        setTimeout(function() {
            var notif = document.getElementById('notification');
            if (notif) notif.remove();
        }, 4000);
    </script>
    <?php
endif; ?>
    <div class="login-container">
       <!-- <img src="logo.png" alt="Hospital Logo" class="login-logo"> -->
        <h1>Login</h1>
        <form method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Login</button>
        </form>
        <p style="text-align: center;"><a href="register.php">Register</a> | <a href="forgot_password.php">Forgot Password</a></p>
    </div>
</body>
</html>
