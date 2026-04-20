<?php
// Quick fix script to add missing columns to existing database

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital_appointment";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Disable exception handling for this script
mysqli_report(MYSQLI_REPORT_OFF);

echo "=== Adding Missing Columns ===<br><br>";

// Helper function to add column if not exists
function addColumnIfNotExists($conn, $table, $column, $definition)
{
    // Check if column exists
    $result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column'");
    $row = $result->fetch_assoc();
    if ($row['cnt'] > 0) {
        return false; // Column exists
    }
    // Add column
    $sql = "ALTER TABLE $table ADD COLUMN $column $definition";
    return $conn->query($sql);
}

// Add gender column to users
if (addColumnIfNotExists($conn, 'users', 'gender', 'VARCHAR(10)')) {
    echo "✓ Added gender column to users<br>";
}
else {
    echo "✓ gender column already exists in users<br>";
}

// Add profile_picture column
if (addColumnIfNotExists($conn, 'users', 'profile_picture', 'VARCHAR(255)')) {
    echo "✓ Added profile_picture column to users<br>";
}
else {
    echo "✓ profile_picture column already exists in users<br>";
}

// Add created_at column
if (addColumnIfNotExists($conn, 'users', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP')) {
    echo "✓ Added created_at column to users<br>";
}
else {
    echo "✓ created_at column already exists in users<br>";
}

// Add updated_at column
if (addColumnIfNotExists($conn, 'users', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')) {
    echo "✓ Added updated_at column to users<br>";
}
else {
    echo "✓ updated_at column already exists in users<br>";
}

// Add specialty to appointments
$sql = "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS specialty VARCHAR(100)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Added specialty column to appointments<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add hospital_id to appointments
$sql = "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS hospital_id INT";
if ($conn->query($sql) === TRUE) {
    echo "✓ Added hospital_id column to appointments<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add notes to appointments
$sql = "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS notes TEXT";
if ($conn->query($sql) === TRUE) {
    echo "✓ Added notes column to appointments<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add userId column to appointments
$sql = "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS userId INT";
if ($conn->query($sql) === TRUE) {
    echo "✓ Added userId column to appointments<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create medical_records table if not exists
$sql = "CREATE TABLE IF NOT EXISTS medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    doctor_id INT,
    appointment_id INT,
    visit_date DATE,
    diagnosis TEXT,
    prescription TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created medical_records table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add visit_date and updated_at columns if they don't exist (for existing tables)
$result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = 'medical_records' AND COLUMN_NAME = 'visit_date'");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    $conn->query("ALTER TABLE medical_records ADD COLUMN visit_date DATE");
    echo "✓ Added visit_date column to medical_records<br>";
}

$result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = 'medical_records' AND COLUMN_NAME = 'updated_at'");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    $conn->query("ALTER TABLE medical_records ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    echo "✓ Added updated_at column to medical_records<br>";
}

// Create patient_profiles table if not exists
$sql = "CREATE TABLE IF NOT EXISTS patient_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    blood_group VARCHAR(10),
    allergies TEXT,
    chronic_conditions TEXT,
    current_medications TEXT,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    height VARCHAR(20),
    weight VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created patient_profiles table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create lab_results table if not exists
$sql = "CREATE TABLE IF NOT EXISTS lab_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    doctor_id INT,
    test_name VARCHAR(200),
    test_date DATE,
    results TEXT,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created lab_results table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create medical_documents table if not exists
$sql = "CREATE TABLE IF NOT EXISTS medical_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    doctor_id INT,
    document_type VARCHAR(50),
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    file_type VARCHAR(100),
    description TEXT,
    uploaded_by INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created medical_documents table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add missing columns to medical_documents if they don't exist
$result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = 'medical_documents' AND COLUMN_NAME = 'file_name'");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    $conn->query("ALTER TABLE medical_documents ADD COLUMN file_name VARCHAR(255)");
    echo "✓ Added file_name column to medical_documents<br>";
}

$result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = 'medical_documents' AND COLUMN_NAME = 'file_type'");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    $conn->query("ALTER TABLE medical_documents ADD COLUMN file_type VARCHAR(100)");
    echo "✓ Added file_type column to medical_documents<br>";
}

$result = $conn->query("SELECT COUNT(*) as cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'hospital_appointment' AND TABLE_NAME = 'medical_documents' AND COLUMN_NAME = 'uploaded_by'");
$row = $result->fetch_assoc();
if ($row['cnt'] == 0) {
    $conn->query("ALTER TABLE medical_documents ADD COLUMN uploaded_by INT");
    echo "✓ Added uploaded_by column to medical_documents<br>";
}

// Create audit_log table if not exists
$sql = "CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(50),
    table_name VARCHAR(100),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created audit_log table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create payments table if not exists
$sql = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT,
    appointment_id INT,
    amount DECIMAL(10,2),
    payment_method VARCHAR(50),
    status VARCHAR(20) DEFAULT 'pending',
    transaction_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created payments table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create messages table if not exists
$sql = "CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT,
    receiver_id INT,
    subject VARCHAR(200),
    message TEXT,
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created messages table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create notifications table if not exists
$sql = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200),
    message TEXT,
    type VARCHAR(50),
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created notifications table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Create user_settings table if not exists
$sql = "CREATE TABLE IF NOT EXISTS user_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    dark_mode TINYINT DEFAULT 0,
    email_notifications TINYINT DEFAULT 1,
    sms_notifications TINYINT DEFAULT 1,
    language VARCHAR(20) DEFAULT 'en',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Created user_settings table<br>";
}
else {
    echo "Note: " . $conn->error . "<br>";
}

// Add email and phone to doctors table
$sql = "ALTER TABLE doctors ADD COLUMN IF NOT EXISTS email VARCHAR(100)";
$conn->query($sql);
$sql = "ALTER TABLE doctors ADD COLUMN IF NOT EXISTS phone VARCHAR(20)";
$conn->query($sql);
$sql = "ALTER TABLE doctors ADD COLUMN IF NOT EXISTS availability TEXT";
$conn->query($sql);
$sql = "ALTER TABLE doctors ADD COLUMN IF NOT EXISTS consultation_fee DECIMAL(10,2) DEFAULT 50";
$conn->query($sql);
$sql = "ALTER TABLE doctors ADD COLUMN IF NOT EXISTS rating DECIMAL(3,2) DEFAULT 0";
$conn->query($sql);
echo "✓ Added enhanced fields to doctors table<br>";

$conn->close();
echo "<br>=== Database Fix Complete ===<br>";
echo "Please try logging in again.";
?>
