<?php
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];

    // Database connection - use MySQL to match registration
    $conn = new mysqli("localhost", "root", "", "hospital_appointment");
    if ($conn->connect_error) {
        $message = 'Database connection failed. Please try again later.';
    }
    else {
        $stmt = $conn->prepare("SELECT id, username, email FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // In a real app, send email with reset link. Never show password!
            if ($user['email']) {
                $message = "A password reset link has been sent to email ";
            }
            else {
                $message = "No email!! Please contact helpdesk.";
            }
        }
        else {
            $message = 'Username not found';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Hospital Appointment System</title>
    <link rel="stylesheet" href="css/forgot_password.css">
</head>
<body>
    <div class="login-container">
        <!--<img src="logo.png" alt="Hospital Logo" class="login-logo">-->
        <h1>Forgot Password</h1>
        <form method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>

            <button type="submit">Reset Password</button>
        </form>
        <?php if ($message): ?>
            <p class="message"><?php echo $message; ?></p>
        <?php
endif; ?>
        <p class="link"><a href="login.php">Back to Login</a></p>
    </div>
</body>
</html>
