<?php
echo "=== Database Connection Test ===\n\n";

// Test MySQL Connection
echo "1. Testing MySQL Connection...\n";
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital_appointment";

$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    echo "❌ Connection to MySQL Server FAILED: " . $conn->connect_error . "\n";
    die();
}
else {
    echo "✓ Connected to MySQL Server successfully\n";
}

// Check if database exists
echo "\n2. Checking Database...\n";
$result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbname'");
if ($result->num_rows > 0) {
    echo "✓ Database '$dbname' exists\n";
}
else {
    echo "❌ Database '$dbname' does NOT exist\n";
    echo "Run db_setup.php to create it\n";
    die();
}

// Select database
$conn->select_db($dbname);

// Check tables
echo "\n3. Checking Tables...\n";
$tables = ['users', 'appointments', 'doctors', 'hospitals'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Table '$table' exists\n";
        // Show table structure
        $fieldResult = $conn->query("DESCRIBE $table");
        echo "  Columns: ";
        $columns = [];
        while ($row = $fieldResult->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        echo implode(", ", $columns) . "\n";
        // Show row count
        $countResult = $conn->query("SELECT COUNT(*) as count FROM $table");
        $countRow = $countResult->fetch_assoc();
        echo "  Rows: " . $countRow['count'] . "\n";
    }
    else {
        echo "❌ Table '$table' does NOT exist\n";
    }
}

// Check JSON files
echo "\n4. Checking JSON Files...\n";
$jsonFiles = ['data/appointments.json', 'data/doctors.json', 'data/hospitals.json', 'data/users.json'];
foreach ($jsonFiles as $file) {
    if (file_exists($file)) {
        echo "✓ File '$file' exists\n";
        $content = json_decode(file_get_contents($file), true);
        if ($content) {
            echo "  Records: " . count($content) . "\n";
        }
    }
    else {
        echo "❌ File '$file' does NOT exist\n";
    }
}

// Check for data consistency issues
echo "\n5. Data Consistency Check...\n";
$appointments = json_decode(file_get_contents('data/appointments.json'), true);
$hasNullDoctors = false;
foreach ($appointments as $apt) {
    $doctorName = $apt['doctorName'] ?? null;
    $doctorId = $apt['doctorId'] ?? ($apt['doctor_id'] ?? 'unknown');

    if ($doctorName === null || $doctorName === '') {
        $hasNullDoctors = true;
        echo "⚠ Warning: Appointment has null/empty doctorName (doctorId: " . $doctorId . ")\n";
    }
}
if (!$hasNullDoctors) {
    echo "✓ All appointments have valid doctorNames\n";
}

$conn->close();
echo "\n=== Test Complete ===\n";
?>
