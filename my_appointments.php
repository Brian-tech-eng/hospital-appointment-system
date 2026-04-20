<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Hospital Appointment System</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-body">
    <span id="user-role" data-role="<?php echo htmlspecialchars($user['role'] ?? 'patient'); ?>" style="display:none;"></span>
    
    <header class="dashboard-header">
        <div class="dashboard-header-left">
            <img src="logo.png" alt="Hospital Logo" class="dashboard-logo">
            <p>Welcome, <?php echo htmlspecialchars($user['name']); ?></p>
        </div>
        <div class="dashboard-header-center">
            <h1>Hospital Appointment System</h1>
            <div class="dashboard-date-time">
                <span id="dashboard-date"></span>
                <span id="dashboard-time"></span>
            </div>
        </div>
        <div class="dashboard-header-right">
            <a class="dashboard-notification-bell" href="notifications.php" aria-label="Open notifications">
                <i class="fas fa-bell"></i>
                <span id="notification-count" class="dashboard-badge">0</span>
            </a>
            <a class="dashboard-user-profile" href="profile.php" aria-label="Open profile">
                <img src="<?php echo isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=667eea&color=fff&size=128'; ?>" alt="Profile" class="dashboard-user-avatar">
                <div class="dashboard-user-info">
                    <span class="dashboard-user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                    <span class="dashboard-user-role">Patient</span>
                </div>
            </a>
            <a href="logout.php" class="dashboard-logout-btn">Logout</a>
        </div>
    </header>
    
    <aside class="dashboard-sidebar" id="sidebar">
        <ul class="dashboard-sidebar-menu">
            <li><a href="index.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="my_appointments.php" class="active"><i class="fas fa-calendar-alt"></i> <span>My Appointments</span></a></li>
            <li><a href="book_appointment.php"><i class="fas fa-plus-circle"></i> <span>Book Appointment</span></a></li>
            <li><a href="doctors.php"><i class="fas fa-search"></i> <span>Find Provider</span></a></li>
            <li><a href="medical_records.php"><i class="fas fa-file-medical"></i> <span>Medical Records</span></a></li>
            <li><a href="messages.php"><i class="fas fa-envelope"></i> <span>Messages</span></a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>

    <main class="dashboard-main-content">
        <h2><i class="fas fa-calendar-alt"></i> My Appointments</h2>
        <p>View your appointments here.</p>
    </main>

    <script src="app.js"></script>
    <script>
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const dateStr = now.toLocaleDateString('en-US', dateOptions);
            const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            document.getElementById('dashboard-date').textContent = dateStr;
            document.getElementById('dashboard-time').textContent = timeStr;
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
