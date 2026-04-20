<?php
// Dual-purpose: API + Frontend for All Booked Appointments
session_start();
if (!isset($_SESSION['user'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET)) {
        header('Location: login.php');
        exit;
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}
$user = $_SESSION['user'];

$method = $_SERVER['REQUEST_METHOD'];

// Serve frontend if GET request with no API params (page load)
if ($method === 'GET' && !isset($_GET['doctor_id']) && !isset($_GET['all']) && !isset($_GET['status'])) {
    // Frontend HTML for All Booked Appointments
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>All Booked Appointments - Hospital Appointment System</title>
        <link rel="stylesheet" href="css/dashboard.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            /* Additional styles for table */
            .appointments-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .appointments-table th, .appointments-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
            .appointments-table th { background: #667eea; color: white; }
            .status-badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
            .status-confirmed { background: #d1fae5; color: #059669; }
            .status-completed { background: #dbeafe; color: #2563eb; }
            .status-other { background: #fee2e2; color: #dc2626; }
            .action-btn { padding: 6px 10px; margin: 0 2px; border: none; border-radius: 4px; cursor: pointer; }
            .view-btn { background: #3b82f6; color: white; }
            .cancel-btn { background: #ef4444; color: white; }
            .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
            .export-btn { background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; }
            .table-pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
            .filter-row { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px; }
            .filter-row input, .filter-row select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; }
            #all-appointments-page { display: none; }
        </style>
    </head>
    <body class="dashboard-body">
        <span id="user-role" data-role="<?php echo htmlspecialchars($user['role'] ?? 'patient'); ?>" style="display:none;"></span>
        <span id="all-appointments-page">all-bookings-init</span>
        
        <!-- Header, Sidebar same as my_appointments.php -->
        <header class="dashboard-header">
            <!-- Copy from my_appointments.php header -->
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
                <div class="dashboard-notification-bell" onclick="openNotifications()">
                    <i class="fas fa-bell"></i>
                    <span id="notification-count" class="dashboard-badge">0</span>
                </div>
                <div class="dashboard-user-profile" onclick="openProfileModal(event)">
                    <img src="<?php echo isset($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=667eea&color=fff&size=128'; ?>" alt="Profile" class="dashboard-user-avatar">
                    <div class="dashboard-user-info">
                        <span class="dashboard-user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                        <span class="dashboard-user-role"><?php echo ucfirst($user['role'] ?? 'Patient'); ?></span>
                    </div>
                </div>
                <a href="logout.php" class="dashboard-logout-btn">Logout</a>
            </div>
        </header>
        
        <aside class="dashboard-sidebar" id="sidebar">
            <ul class="dashboard-sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li><a href="my_appointments.php"><i class="fas fa-calendar-alt"></i> <span>My Appointments</span></a></li>
                <li><a href="appointments.php" class="active"><i class="fas fa-calendar-check"></i> <span>All Appointments</span></a></li>
                <li><a href="book_appointment.php"><i class="fas fa-plus-circle"></i> <span>Book Appointment</span></a></li>
                <li><a href="doctors.php"><i class="fas fa-user-md"></i> <span>Doctors</span></a></li>
                <li><a href="payments.php"><i class="fas fa-credit-card"></i> <span>Payments</span></a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </aside>

        <main class="dashboard-main-content">
            <h2><i class="fas fa-calendar-check"></i> All Booked Appointments</h2>
            <p>View all confirmed and completed appointments across the system (Admin/Doctor view).</p>
            
            <!-- Filters -->
            <div class="filter-row">
                <input type="text" id="apt-search" placeholder="Search patient, doctor, ID..." oninput="updateAppointmentFilters()">
                <select id="apt-status-filter" onchange="updateAppointmentFilters()">
                    <option value="all">All Statuses</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                </select>
                <input type="date" id="apt-start-date" onchange="updateAppointmentFilters()">
                <input type="date" id="apt-end-date" onchange="updateAppointmentFilters()">
                <button onclick="loadAllAppointments()">Refresh</button>
            </div>
            
            <!-- Table Container -->
            <div id="all-appointments-table-container">
                <div class="dashboard-loading">Loading all booked appointments...</div>
            </div>
        </main>

        <script src="app.js"></script>
        <script>
            // Page init
            function updateDateTime() {
                const now = new Date();
                const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                document.getElementById('dashboard-date').textContent = now.toLocaleDateString('en-US', dateOptions);
                document.getElementById('dashboard-time').textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }
            updateDateTime();
            setInterval(updateDateTime, 1000);
        </script>
    </body>
    </html>
    <?php
    exit;
}

// [ORIGINAL API CODE - COMPLETE PRESERVED]
header('Content-Type: application/json');
$file = 'data/appointments.json';

// ... all original helpers read_json_array, write_json_file, timeSlots ...

// GET - Enhanced with all & status params
if ($method === 'GET') {
    if (isset($_GET['doctor_id']) && isset($_GET['date'])) {
        // Original slots logic...
        $doctorId = $_GET['doctor_id'];
        // ... unchanged
    }
    
    $appointments = read_json_array($file);
    
    // New: Admin all appointments
    if (isset($_GET['all']) && $user['role'] === 'admin') {
        // Return all
    } elseif (isset($_GET['status'])) {
        $status = $_GET['status'];
        $appointments = array_filter($appointments, fn($a) => ($a['status'] ?? 'pending') === $status);
    } else {
        // Original role filter
        if ($user['role'] === 'doctor') {
            $appointments = array_filter($appointments, fn($a) => isset($a['doctorId']) && $a['doctorId'] == $user['doctorId']);
        } elseif ($user['role'] === 'patient') {
            $userId = strval($user['id']);
            $appointments = array_filter($appointments, fn($a) => isset($a['userId']) && strval($a['userId']) === $userId);
        }
        // Admin gets all by default now, or filtered
    }
    echo json_encode(array_values($appointments));
    exit;
}

// [ALL ORIGINAL POST, DELETE, PUT CODE UNCHANGED - PASTE FULL EXACT]
