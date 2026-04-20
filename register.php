<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$messageClass = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $dob = $_POST['dob'];
    $address = $_POST['address'];

    // Check password strength
    $passwordStrength = 'Weak';
    if (strlen($password) >= 8) {
        if (preg_match('/[A-Z]/', $password) && preg_match('/[a-z]/', $password) && preg_match('/\d/', $password)) {
            $passwordStrength = 'Strong';
        }
        elseif (preg_match('/[A-Z]/', $password) || preg_match('/[a-z]/', $password) || preg_match('/\d/', $password)) {
            $passwordStrength = 'Slight';
        }
    }
    if ($passwordStrength === 'Weak') {
        $message = 'Password is too weak. Please choose a stronger password.';
        $messageClass = 'error';
    }
    else {
        // Database connection
        $conn = new mysqli("localhost", "root", "", "hospital_appointment");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $message = 'Username already taken. Please choose another.';
            $messageClass = 'error';
        }
        else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user (without gender for existing database)
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, name, email, phone, dob, address) VALUES (?, ?, 'patient', ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $username, $hashedPassword, $name, $email, $phone, $dob, $address);
            if ($stmt->execute()) {
                // Redirect to login with success message
                header('Location: login.php?registered=1');
                exit;
            }
            else {
                $message = 'Registration failed. Please try again.';
                $messageClass = 'error';
            }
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
    <title>Register - Hospital Appointment System</title>
    <link rel="stylesheet" href="css/register.css">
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
    <div class="notification <?php echo htmlspecialchars($messageClass); ?>" id="notification"><?php echo htmlspecialchars($message); ?></div>
    <script>
        setTimeout(function() {
            var notif = document.getElementById('notification');
            if (notif) notif.remove();
        }, 4000);
    </script>
    <?php
endif; ?>
    <div class="login-container">
        <!--<img src="logo.png" alt="Hospital Logo" class="login-logo">-->
        <h1>Register</h1>
        <form method="post" id="register-form">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <label for="phone">Phone:</label>
            <input type="tel" id="phone" name="phone" required>

            <label for="dob">Date of Birth:</label>
            <input type="date" id="dob" name="dob" required>

            <label for="address">Address:</label>
            <input type="text" id="address" name="address" required>

            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            <div id="password-strength"></div>

            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
            <div id="password-match"></div>

            <button type="submit">Register</button>
        </form>
        <p style="text-align: center;"><a href="login.php">Already have an account? Login</a></p>
    </div>
    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordStrength = document.getElementById('password-strength');
        const passwordMatch = document.getElementById('password-match');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 'Weak';
            let color = 'red';
            if (password.length >= 8) {
                if (/[A-Z]/.test(password) && /[a-z]/.test(password) && /\d/.test(password)) {
                    strength = 'Strong';
                    color = 'green';
                } else if (/[A-Z]/.test(password) || /[a-z]/.test(password) || /\d/.test(password)) {
                    strength = 'Slight';
                    color = 'orange';
                }
            }
            passwordStrength.textContent = `Password strength: ${strength}`;
            passwordStrength.style.color = color;
        });

        confirmPasswordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const confirmPassword = this.value;
            if (password === confirmPassword) {
                passwordMatch.textContent = 'Passwords match';
                passwordMatch.style.color = 'green';
            } else {
                passwordMatch.textContent = 'Passwords do not match';
                passwordMatch.style.color = 'red';
            }
        });
    </script>
</body>
</html>
