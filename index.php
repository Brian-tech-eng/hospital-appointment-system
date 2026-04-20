<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];

// Handle login success message
$loginMessage = '';
$loginMessageType = '';
if (isset($_GET['logged_in']) && $_GET['logged_in'] == 1 && isset($_GET['username'])) {
    $loginMessage = 'Dear ' . htmlspecialchars($_GET['username']) . ', successful login!';
    $loginMessageType = 'success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Appointment System - Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dashboard-body">
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>
    
    <!-- Toast Notification Container -->
    <div id="toast-container" class="toast-container"></div>
    
    <?php if ($loginMessage): ?>
    <div class="dashboard-notification <?php echo htmlspecialchars($loginMessageType); ?>" id="login-notification">
        <?php echo htmlspecialchars($loginMessage); ?>
    </div>
    <script>
        setTimeout(function() {
            var notif = document.getElementById('login-notification');
            if (notif) {
                notif.classList.add('hide');
                setTimeout(function() { notif.remove(); }, 400);
            }
        }, 4000);
    </script>
    <?php
endif; ?>
    
    <!-- Hidden element to store user role for JavaScript -->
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
            <div class="dashboard-notification-bell" onclick="openNotifications()">
                <i class="fas fa-bell"></i>
                <span id="notification-count" class="dashboard-badge">0</span>
            </div>
            <div class="dashboard-user-profile" onclick="openProfileModal(event)">
                <img src="<?php echo isset($user['profile_picture']) && $user['profile_picture'] ? htmlspecialchars($user['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=667eea&color=fff&size=128'; ?>" alt="Profile" class="dashboard-user-avatar">
                <div class="dashboard-user-info">
                    <span class="dashboard-user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                    <span class="dashboard-user-role">Patient</span>
                </div>
            </div>
            <a href="logout.php" class="dashboard-logout-btn">Logout</a>
        </div>
</header>
    
    <div class="sidebar-collapsed-icon" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
    
    <aside class="dashboard-sidebar" id="sidebar">
        <ul class="dashboard-sidebar-menu">
            <li><a href="#dashboard" class="active" onclick="showSection('dashboard');"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="#appointments" onclick="showSection('appointments');"><i class="fas fa-calendar-alt"></i> <span>My Appointments</span></a></li>
            <li><a href="#book" onclick="showSection('book');"><i class="fas fa-plus-circle"></i> <span>Book Appointment</span></a></li>
            <li><a href="#find-provider" onclick="showSection('find-provider');"><i class="fas fa-search"></i> <span>Find Provider</span></a></li>
            <li><a href="#medical-records" onclick="showSection('medical-records');"><i class="fas fa-file-medical"></i> <span>Medical Records</span></a></li>
            <li><a href="#messages" onclick="showSection('messages');"><i class="fas fa-envelope"></i> <span>Messages</span></a></li>
            <li><a href="#settings" onclick="showSection('settings');"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
        </ul>
    </aside>

    <main class="dashboard-main-content">
        <!-- Dashboard Section -->
        <section id="dashboard-section" class="dashboard-section active">
            <h2>Dashboard Overview</h2>
            <div class="dashboard-grid">
                <!-- Next Appointment Card -->
                <div class="dashboard-card dashboard-next-appointment">
                    <h3><i class="fas fa-calendar-check"></i> Next Appointment</h3>
                    <div id="next-appointment-card">
                        <p class="dashboard-empty-state">No upcoming appointments</p>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="dashboard-card dashboard-stats">
                    <h3><i class="fas fa-chart-bar"></i> Quick Stats</h3>
                    <div class="dashboard-stats-grid">
                        <div class="dashboard-stat-item">
                            <span class="dashboard-stat-number" id="upcoming-count">0</span>
                            <span class="dashboard-stat-label">Upcoming</span>
                        </div>
                        <div class="dashboard-stat-item">
                            <span class="dashboard-stat-number" id="completed-count">0</span>
                            <span class="dashboard-stat-label">Completed</span>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications -->
                <div class="dashboard-card dashboard-notifications-preview">
                    <h3><i class="fas fa-bell"></i> Recent Notifications <button class="dashboard-clear-notifications-btn" onclick="clearAllNotifications()" title="Clear all notifications"><i class="fas fa-trash-alt"></i> Clear All</button></h3>
                    <div id="notifications-list">
                        <p class="dashboard-empty-state">No notifications</p>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="dashboard-card dashboard-quick-actions">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <div class="dashboard-action-buttons">
                        <button class="dashboard-action-btn" onclick="showSection('book');">
                            <i class="fas fa-plus"></i> Book Appointment
                        </button>
                        <button class="dashboard-action-btn" onclick="showSection('find-provider');">
                            <i class="fas fa-search"></i> Find Doctor
                        </button>
                        <button class="dashboard-action-btn" onclick="showSection('messages');">
                            <i class="fas fa-envelope"></i> Send Message
                        </button>
                        <button class="dashboard-action-btn" onclick="openProfileModal(event)">
                            <i class="fas fa-user"></i> Edit Profile
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Appointments Section -->
        <section id="appointments-section" class="dashboard-section">
            <h2>My Appointments</h2>
            <p>View your appointments at <a href="my_appointments.php">My Appointments Page</a></p>
        </section>

        <!-- Book Appointment Section -->
        <section id="book-section" class="dashboard-section">
            <h2>Book New Appointment</h2>
            <form id="book-appointment-form" class="dashboard-booking-form" onsubmit="submitBooking(event)">
                
                <!-- Step Indicator -->
                <div class="booking-steps">
                    <div class="booking-step active" data-step="1">
                        <span class="step-number">1</span>
                        <span class="step-label">Patient Info</span>
                    </div>
                    <div class="booking-step" data-step="2">
                        <span class="step-number">2</span>
                        <span class="step-label">Provider</span>
                    </div>
                    <div class="booking-step" data-step="3">
                        <span class="step-number">3</span>
                        <span class="step-label">Date & Time</span>
                    </div>
                    <div class="booking-step" data-step="4">
                        <span class="step-number">4</span>
                        <span class="step-label">Details</span>
                    </div>
                    <div class="booking-step" data-step="5">
                        <span class="step-number">5</span>
                        <span class="step-label">Confirm</span>
                    </div>
                </div>

                <!-- Step 1: Patient Information -->
                <div class="booking-step-content" id="step-1">
                    <h3>Patient Information</h3>
                    <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                            <label for="patient-name">Full Name *</label>
                            <input type="text" id="patient-name" name="patient_name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="patient-phone">Phone Number *</label>
                            <input type="tel" id="patient-phone" name="phone" value="<?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : ''); ?>" required>
                        </div>
                    </div>
                    <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                            <label for="patient-email">Email *</label>
                            <input type="email" id="patient-email" name="email" value="<?php echo htmlspecialchars(isset($user['email']) ? $user['email'] : ''); ?>" required>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="patient-dob">Date of Birth</label>
                            <input type="date" id="patient-dob" name="dob" value="<?php echo htmlspecialchars(isset($user['dob']) ? $user['dob'] : ''); ?>">
                        </div>
                    </div>
                    <button type="button" class="dashboard-submit-btn" onclick="nextStep(2)">Next: Select Provider</button>
                </div>

                <!-- Step 2: Select Healthcare Provider -->
                <div class="booking-step-content" id="step-2" style="display:none;">
                    <h3>Select Healthcare Provider</h3>
                    <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                            <label for="book-hospital">Hospital/Clinic *</label>
                            <select id="book-hospital" onchange="loadDoctorsByHospital()" required>
                                <option value="">Select Hospital</option>
                            </select>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="book-specialty">Specialty *</label>
                            <select id="book-specialty" onchange="loadDoctorsByHospitalAndSpecialty()" required disabled>
                                <option value="">Select Specialty</option>
                                <option value="Cardiology">Cardiology</option>
                                <option value="Dermatology">Dermatology</option>
                                <option value="Orthopedics">Orthopedics</option>
                                <option value="Neurology">Neurology</option>
                                <option value="Pediatrics">Pediatrics</option>
                                <option value="General">General Medicine</option>
                            </select>
                        </div>
                    </div>
                    <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                            <label for="book-doctor">Choose Doctor *</label>
                            <select id="book-doctor" onchange="showDoctorAvailability()" required disabled>
                                <option value="">Select Doctor</option>
                            </select>
                        </div>
                        <div class="dashboard-form-group">
                            <label>Consultation Fee</label>
                            <div id="consultation-fee" class="fee-display">Select a doctor to see fee</div>
                        </div>
                    </div>
                    <div class="button-row">
                        <button type="button" class="dashboard-back-btn" onclick="prevStep(1)">Back</button>
                        <button type="button" class="dashboard-submit-btn" onclick="nextStep(3)">Next: Date & Time</button>
                    </div>
                </div>

                <!-- Step 3: Date & Time Selection -->
                <div class="booking-step-content" id="step-3" style="display:none;">
                    <h3>Date & Time Selection</h3>
                    <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                            <label for="book-date">Appointment Date *</label>
                            <input type="date" id="book-date" onchange="loadAvailableTimeSlots()" required>
                            <small class="form-hint">Select a date to see available time slots</small>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="appointment-type">Appointment Type *</label>
                            <select id="appointment-type" required>
                                <option value="">Select Type</option>
                                <option value="in-person">In-Person Visit</option>
                                <option value="online">Online Consultation</option>
                                <option value="follow-up">Follow-up Visit</option>
                                <option value="emergency">Emergency</option>
                            </select>
                        </div>
                    </div>
                    <!-- Doctor Availability Display -->
                    <div id="doctor-availability" class="availability-display">
                        <h4><i class="fas fa-clock"></i> Doctor's Available Time Slots *</h4>
                        <p class="form-hint">Click on an available time slot to select it (required)</p>
                        <input type="hidden" id="book-time" value="">
                        <div id="time-slots" class="time-slots-grid"></div>
                    </div>
                    <div class="button-row">
                        <button type="button" class="dashboard-back-btn" onclick="prevStep(2)">Back</button>
                        <button type="button" class="dashboard-submit-btn" onclick="nextStep(4)">Next: Visit Details</button>
                    </div>
                </div>

                <!-- Step 4: Visit Details -->
                <div class="booking-step-content" id="step-4" style="display:none;">
                    <h3>Visit Details</h3>
                    <div class="dashboard-form-group">
                        <label for="book-notes">Reason for Visit *</label>
                        <textarea id="book-notes" rows="4" placeholder="Describe your symptoms, consultation purpose, or follow-up reference..." required></textarea>
                    </div>
                    <div class="dashboard-form-group">
                        <label for="attachments">Optional Attachments (Medical reports, prescriptions, lab results)</label>
                        <input type="file" id="attachments" name="attachments" accept=".pdf,.jpg,.jpeg,.png,.gif" multiple>
                        <small class="form-hint">Supported formats: PDF, JPG, PNG, GIF (Max 5MB each)</small>
                    </div>
                    
                    <!-- Payment Section -->
                    <div class="payment-section">
                        <h4><i class="fas fa-credit-card"></i> Payment Information</h4>
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Consultation Fee</label>
                                <div id="payment-fee" class="fee-display">$0.00</div>
                            </div>
                            <div class="dashboard-form-group">
                                <label for="payment-method">Payment Method</label>
                                <select id="payment-method">
                                    <option value="">Select Method</option>
                                    <option value="cash">Pay at Hospital</option>
                                    <option value="card">Credit/Debit Card</option>
                                    <option value="mobile">Mobile Money</option>
                                    <option value="insurance">Insurance</option>
                                </select>
                            </div>
                        </div>
                        <div class="payment-terms">
                            <p><i class="fas fa-info-circle"></i> Payment can be made at the hospital after the consultation, or you can pay online now to confirm your booking.</p>
                        </div>
                    </div>
                    
                    <div class="button-row">
                        <button type="button" class="dashboard-back-btn" onclick="prevStep(3)">Back</button>
                        <button type="button" class="dashboard-submit-btn" onclick="nextStep(5)">Next: Review & Confirm</button>
                    </div>
                </div>

                <!-- Step 5: Confirmation -->
                <div class="booking-step-content" id="step-5" style="display:none;">
                    <h3><i class="fas fa-clipboard-check"></i> Review & Confirm Booking</h3>
                    
                    <div class="confirmation-summary">
                        <div class="summary-section">
                            <h4>Patient Information</h4>
                            <p><strong>Name:</strong> <span id="confirm-name"></span></p>
                            <p><strong>Phone:</strong> <span id="confirm-phone"></span></p>
                            <p><strong>Email:</strong> <span id="confirm-email"></span></p>
                        </div>
                        
                        <div class="summary-section">
                            <h4>Healthcare Provider</h4>
                            <p><strong>Doctor:</strong> <span id="confirm-doctor"></span></p>
                            <p><strong>Specialty:</strong> <span id="confirm-specialty"></span></p>
                            <p><strong>Hospital:</strong> <span id="confirm-hospital"></span></p>
                        </div>
                        
                        <div class="summary-section">
                            <h4>Appointment Details</h4>
                            <p><strong>Date:</strong> <span id="confirm-date"></span></p>
                            <p><strong>Time:</strong> <span id="confirm-time"></span></p>
                            <p><strong>Type:</strong> <span id="confirm-type"></span></p>
                        </div>
                        
                        <div class="summary-section">
                            <h4>Reason for Visit</h4>
                            <p id="confirm-reason"></p>
                        </div>
                        
                        <div class="summary-section payment-summary">
                            <h4>Payment Summary</h4>
                            <p><strong>Consultation Fee:</strong> <span id="confirm-fee"></span></p>
                            <p><strong>Payment Method:</strong> <span id="confirm-payment-method">Pay at Hospital</span></p>
                        </div>
                    </div>
                    
                    <div class="confirmation-checkbox">
                        <input type="checkbox" id="terms-checkbox" required>
                        <label for="terms-checkbox">I confirm that the information provided is accurate and I agree to the <a href="#">cancellation policy</a> and <a href="#">terms of service</a></label>
                    </div>
                    
                    <div class="button-row">
                        <button type="button" class="dashboard-back-btn" onclick="prevStep(4)">Back</button>
                        <button type="submit" class="dashboard-submit-btn confirm-btn"><i class="fas fa-check-circle"></i> Confirm Booking</button>
                    </div>
                </div>
                
            </form>
        </section>

        <!-- Find Provider Section -->
        <section id="find-provider-section" class="dashboard-section">
            <h2>Find Healthcare Provider</h2>
            
            <!-- Search Bar -->
            <div class="provider-search-container">
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search-doctor" placeholder="Search by doctor name, specialty, or hospital..." onkeyup="filterDoctors()">
                </div>
            </div>
            
            <!-- Filters -->
            <div class="provider-filters">
                <div class="filter-group">
                    <label><i class="fas fa-stethoscope"></i> Specialty</label>
                    <select id="filter-specialty" onchange="filterDoctors()">
                        <option value="">All Specialties</option>
                        <option value="Cardiology">Cardiology</option>
                        <option value="Dermatology">Dermatology</option>
                        <option value="Orthopedics">Orthopedics</option>
                        <option value="Neurology">Neurology</option>
                        <option value="Pediatrics">Pediatrics</option>
                        <option value="General">General Medicine</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <select id="filter-location" onchange="filterDoctors()">
                        <option value="">All Locations</option>
                        <option value="Dar es Salaam">Dar es Salaam</option>
                        <option value="Mwanza">Mwanza</option>
                        <option value="Moshi">Moshi</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-venus-mars"></i> Gender</label>
                    <select id="filter-gender" onchange="filterDoctors()">
                        <option value="">Any Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-check"></i> Availability</label>
                    <select id="filter-availability" onchange="filterDoctors()">
                        <option value="">Any Time</option>
                        <option value="today">Available Today</option>
                        <option value="week">This Week</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-laptop"></i> Consultation</label>
                    <select id="filter-consultation" onchange="filterDoctors()">
                        <option value="">All Types</option>
                        <option value="in-person">In-Person</option>
                        <option value="online">Online</option>
                    </select>
                </div>
            </div>
            
            <!-- Results Count -->
            <div class="results-info">
                <span id="results-count">Loading providers...</span>
            </div>
            
            <!-- Provider Cards Grid -->
            <div id="providers-list" class="providers-grid"></div>
        </section>

        <!-- Medical Records Section -->
        <section id="medical-records-section" class="dashboard-section">
            <h2>Medical Records</h2>
            
            <!-- Patient Profile Tab (for patients) -->
            <div class="dashboard-medical-tabs">
                <button class="dashboard-medical-tab active" onclick="showMedicalTab('profile')">My Profile</button>
                <button class="dashboard-medical-tab" onclick="showMedicalTab('visits')">Visit History</button>
                <button class="dashboard-medical-tab" onclick="showMedicalTab('prescriptions')">Prescriptions</button>
                <button class="dashboard-medical-tab" onclick="showMedicalTab('lab-results')">Lab Results</button>
                <button class="dashboard-medical-tab" onclick="showMedicalTab('documents')">Documents</button>
            </div>
            
            <!-- Patient Profile -->
            <div id="medical-profile" class="dashboard-medical-tab-content">
                <div class="dashboard-card">
                    <h3><i class="fas fa-user-md"></i> Medical Profile</h3>
                    <form id="patient-profile-form" onsubmit="savePatientProfile(event)">
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Blood Group</label>
                                <select id="profile-blood-group">
                                    <option value="">Select Blood Group</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>
                            <div class="dashboard-form-group">
                                <label>Height</label>
                                <input type="text" id="profile-height" placeholder="e.g., 170 cm">
                            </div>
                            <div class="dashboard-form-group">
                                <label>Weight</label>
                                <input type="text" id="profile-weight" placeholder="e.g., 70 kg">
                            </div>
                        </div>
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Allergies</label>
                                <textarea id="profile-allergies" rows="2" placeholder="List any allergies..."></textarea>
                            </div>
                            <div class="dashboard-form-group">
                                <label>Chronic Conditions</label>
                                <textarea id="profile-chronic" rows="2" placeholder="e.g., Diabetes, Hypertension..."></textarea>
                            </div>
                        </div>
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Current Medications</label>
                                <textarea id="profile-medications" rows="2" placeholder="List current medications..."></textarea>
                            </div>
                        </div>
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Emergency Contact Name</label>
                                <input type="text" id="profile-emergency-name" placeholder="Emergency contact name">
                            </div>
                            <div class="dashboard-form-group">
                                <label>Emergency Contact Phone</label>
                                <input type="tel" id="profile-emergency-phone" placeholder="+255...">
                            </div>
                        </div>
                        <button type="submit" class="dashboard-submit-btn">Save Profile</button>
                    </form>
                </div>
            </div>
            
            <!-- Visit History -->
            <div id="medical-visits" class="dashboard-medical-tab-content" style="display:none;">
                <div class="dashboard-records-filters">
                    <div class="filter-group" style="flex:1; min-width:250px;">
                        <label for="visit-search"><i class="fas fa-search"></i> Search Visits</label>
                        <input type="text" id="visit-search" placeholder="Search by doctor, diagnosis, or hospital..." onkeyup="searchVisits()">
                    </div>
                    <div class="filter-group">
                        <label for="visit-date-filter"><i class="fas fa-calendar"></i> Filter by Date</label>
                        <input type="date" id="visit-date-filter" onchange="filterVisitsByDate()">
                    </div>
                </div>
                <div id="visit-history-list" class="dashboard-appointments-container">
                    <div class="dashboard-loading">Loading visit history...</div>
                </div>
            </div>
            
            <!-- Prescriptions -->
            <div id="medical-prescriptions" class="dashboard-medical-tab-content" style="display:none;">
                <div id="prescriptions-list" class="dashboard-appointments-container">
                    <div class="dashboard-loading">Loading prescriptions...</div>
                </div>
            </div>
            
            <!-- Lab Results -->
            <div id="medical-lab-results" class="dashboard-medical-tab-content" style="display:none;">
                <div id="lab-results-list" class="dashboard-appointments-container">
                    <div class="dashboard-loading">Loading lab results...</div>
                </div>
            </div>
            
            <!-- Documents -->
            <div id="medical-documents" class="dashboard-medical-tab-content" style="display:none;">
                <div class="dashboard-card">
                    <h3><i class="fas fa-upload"></i> Upload Medical Document</h3>
                    <form id="document-upload-form" onsubmit="uploadMedicalDocument(event)">
                        <div class="dashboard-form-row">
                            <div class="dashboard-form-group">
                                <label>Document Type</label>
                                <select id="doc-type" required>
                                    <option value="report">Medical Report</option>
                                    <option value="prescription">Prescription</option>
                                    <option value="lab_result">Lab Result</option>
                                    <option value="xray">X-Ray</option>
                                    <option value="scan">Scan</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="dashboard-form-group">
                                <label>Description</label>
                                <input type="text" id="doc-description" placeholder="Brief description">
                            </div>
                        </div>
                        <div class="dashboard-form-group">
                            <label>File (PDF, JPG, PNG, GIF, BMP, WEBP) - Max 10MB</label>
                            <input type="file" id="doc-file" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp" required onchange="previewDocument(this)">
                        </div>
                        <!-- Document Preview -->
                        <div id="doc-preview-container" class="dashboard-form-group" style="display:none;">
                            <label>Preview</label>
                            <div id="doc-preview" style="max-width:100%; max-height:450px; overflow:auto; border:1px solid #ddd; padding:15px; background:#f9f9f9; border-radius:8px;"></div>
                            <div style="margin-top:15px;">
                                <button type="button" class="dashboard-submit-btn" style="background:#28a745;" onclick="confirmDocumentUpload(event)">Confirm Upload</button>
                                <button type="button" class="dashboard-submit-btn" style="background:#dc3545; margin-left:10px;" onclick="cancelDocumentUpload()">Cancel</button>
                            </div>
                        </div>
                        <button type="submit" class="dashboard-submit-btn" id="doc-upload-btn">Upload Document</button>
                    </form>
                </div>
                <div id="documents-list" class="dashboard-appointments-container" style="margin-top:20px;">
                    <div class="dashboard-loading">Loading documents...</div>
                </div>
            </div>
        </section>

        <!-- Messages Section -->
        <section id="messages-section" class="dashboard-section">
            <h2>Messages</h2>
            <div class="dashboard-messages-layout">
                <div class="dashboard-conversations-list">
                    <h3>Conversations</h3>
                    <div id="conversations-list">
                        <p class="dashboard-empty-state">No conversations yet</p>
                    </div>
                </div>
                <div class="dashboard-message-compose">
                    <h3>New Message</h3>
                    <form id="message-form" onsubmit="sendMessage(event)">
                        <div class="dashboard-form-group">
                            <label for="message-receiver">To:</label>
                            <select id="message-receiver" required>
                                <option value="">Select Recipient</option>
                            </select>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="message-subject">Subject:</label>
                            <input type="text" id="message-subject" required>
                        </div>
                        <div class="dashboard-form-group">
                            <label for="message-body">Message:</label>
                            <textarea id="message-body" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="dashboard-submit-btn">Send Message</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Settings Section -->
        <section id="settings-section" class="dashboard-section">
            <h2>Settings</h2>
            <div class="dashboard-settings-grid">
                <div class="dashboard-settings-card">
                    <h3><i class="fas fa-moon"></i> Appearance</h3>
                    <div class="dashboard-setting-item">
                        <label>Dark Mode</label>
                        <label class="dashboard-switch">
                            <input type="checkbox" id="dark-mode-toggle" onchange="toggleDarkMode()">
                            <span class="dashboard-slider"></span>
                        </label>
                    </div>
                    <div class="dashboard-setting-item">
                        <label>Language</label>
                        <select id="language-select" onchange="changeLanguage()">
                            <option value="en">English</option>
                            <option value="sw">Swahili</option>
                        </select>
                    </div>
                </div>
                <div class="dashboard-settings-card">
                    <h3><i class="fas fa-bell"></i> Notifications</h3>
                    <div class="dashboard-setting-item">
                        <label>Email Notifications</label>
                        <label class="dashboard-switch">
                            <input type="checkbox" id="email-notifications" onchange="updateNotificationSettings()">
                            <span class="dashboard-slider"></span>
                        </label>
                    </div>
                    <div class="dashboard-setting-item">
                        <label>SMS Notifications</label>
                        <label class="dashboard-switch">
                            <input type="checkbox" id="sms-notifications" onchange="updateNotificationSettings()">
                            <span class="dashboard-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="dashboard-settings-card">
                    <h3><i class="fas fa-lock"></i> Account</h3>
                    <button class="dashboard-setting-btn" onclick="showChangePassword()">Change Password</button>
                    <button class="dashboard-setting-btn dashboard-setting-btn-danger" onclick="showDeactivateAccount()">Deactivate Account</button>
                </div>
            </div>
        </section>
    </main>

    <!-- Profile Modal -->
    <div id="profile-modal" class="dashboard-modal">
        <div class="dashboard-modal-content">
            <div class="dashboard-modal-header">
                <h3>Edit Profile</h3>
                <button class="dashboard-modal-close" onclick="closeProfileModal()">&times;</button>
            </div>
            <form id="profile-edit-form" class="dashboard-modal-form" onsubmit="saveProfileEdit(event)">
                <div class="dashboard-form-group">
                    <label for="edit-name">Full Name</label>
                    <input type="text" id="edit-name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                <div class="dashboard-form-group">
                    <label for="edit-email">Email</label>
                    <input type="email" id="edit-email" name="email" value="<?php echo htmlspecialchars(isset($user['email']) ? $user['email'] : ''); ?>">
                </div>
                <div class="dashboard-form-group">
                    <label for="edit-phone">Phone</label>
                    <input type="tel" id="edit-phone" name="phone" value="<?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : ''); ?>">
                </div>
                <div class="dashboard-form-group">
                    <label for="edit-dob">Date of Birth</label>
                    <input type="date" id="edit-dob" name="dob" value="<?php echo htmlspecialchars(isset($user['dob']) ? $user['dob'] : ''); ?>">
                </div>
                <div class="dashboard-form-group">
                    <label for="edit-address">Address</label>
                    <input type="text" id="edit-address" name="address" value="<?php echo htmlspecialchars(isset($user['address']) ? $user['address'] : ''); ?>">
                </div>
                <div class="dashboard-form-group">
                    <label for="edit-profile-pic">Profile Picture</label>
                    <input type="file" id="edit-profile-pic" name="profile_picture" accept="image/*">
                </div>
                <button type="submit" class="dashboard-modal-submit-btn">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Notifications Modal -->
    <div id="notifications-modal" class="dashboard-modal">
        <div class="dashboard-modal-content">
            <div class="dashboard-modal-header">
                <h3>Notifications</h3>
                <button class="dashboard-modal-close" onclick="closeNotifications()">&times;</button>
            </div>
            <div id="notifications-modal-list" class="dashboard-notifications-list"></div>
        </div>
    </div>

    <script>
    // Display current date and time
    function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateStr = now.toLocaleDateString('en-US', dateOptions);
        const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        
        const dateEl = document.getElementById('dashboard-date');
        const timeEl = document.getElementById('dashboard-time');
        
        if (dateEl) dateEl.textContent = dateStr;
        if (timeEl) timeEl.textContent = timeStr;
    }
    
    updateDateTime();
    setInterval(updateDateTime, 1000);
    </script>
<script src="app.js"></script></body>
</html>
