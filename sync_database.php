<?php
echo "=== Database Sync & Fix ===\n\n";

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital_appointment";

$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->select_db($dbname);

// 1. Populate doctors table from JSON
echo "1. Populating doctors table...\n";
$doctors = json_decode(file_get_contents('data/doctors.json'), true);
$conn->query("TRUNCATE TABLE doctors");
$stmt = $conn->prepare("INSERT INTO doctors (id, name, specialty, hospital_id) VALUES (?, ?, ?, ?)");
foreach ($doctors as $doc) {
    $id = intval($doc['id']);
    $name = $doc['name'];
    $specialty = $doc['specialty'];
    $hospitalId = isset($doc['hospitalId']) ? intval($doc['hospitalId']) : 1;

    $stmt->bind_param("issi", $id, $name, $specialty, $hospitalId);
    $stmt->execute();
}
$stmt->close();
echo "✓ " . count($doctors) . " doctors inserted\n";

// 2. Populate hospitals table from JSON
echo "\n2. Populating hospitals table...\n";
$hospitals = json_decode(file_get_contents('data/hospitals.json'), true);
$conn->query("TRUNCATE TABLE hospitals");
$stmt = $conn->prepare("INSERT INTO hospitals (id, name, address) VALUES (?, ?, ?)");
foreach ($hospitals as $hosp) {
    $id = intval($hosp['id']);
    $name = $hosp['name'];
    $address = $hosp['address'] ?? '';

    $stmt->bind_param("iss", $id, $name, $address);
    $stmt->execute();
}
$stmt->close();
echo "✓ " . count($hospitals) . " hospitals inserted\n";

// 3. Check for data issues
echo "\n3. Data Validation...\n";
$result = $conn->query("SELECT COUNT(*) as count FROM doctors");
$row = $result->fetch_assoc();
echo "✓ Doctors in MySQL: " . $row['count'] . "\n";

$result = $conn->query("SELECT COUNT(*) as count FROM hospitals");
$row = $result->fetch_assoc();
echo "✓ Hospitals in MySQL: " . $row['count'] . "\n";

$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
echo "✓ Users in MySQL: " . $row['count'] . "\n";

// 4. Check for appointments referencing non-existent doctors
echo "\n4. Checking appointments consistency...\n";
$appointments = json_decode(file_get_contents('data/appointments.json'), true);
$issues = 0;
$stmt = $conn->prepare("SELECT id FROM doctors WHERE id = ?");
foreach ($appointments as $apt) {
    $doctorId = intval($apt['doctorId']);
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo "⚠ Appointment references non-existent doctor ID: $doctorId\n";
        $issues++;
    }
}
$stmt->close();
if ($issues === 0) {
    echo "✓ All appointments reference valid doctors\n";
}

// 5. Verify appointments.json has been fixed
echo "\n5. Verifying appointments.json...\n";
$hasNullDoctors = false;
foreach ($appointments as $apt) {
    if ($apt['doctorName'] === null || $apt['doctorName'] === '') {
        echo "❌ Still has null/empty doctorName\n";
        $hasNullDoctors = true;
    }
}
if (!$hasNullDoctors) {
    echo "✓ All appointments have valid doctorNames\n";
}

$conn->close();

echo "\n=== Important Notes ===\n";
echo "• Your project uses JSON files for API endpoints\n";
echo "• But MySQL for login/register authentication\n";
echo "• Users in MySQL: " . count(json_decode(file_get_contents('data/users.json'), true)) . "\n";
echo "• Recommendation: Use consistent storage (JSON or MySQL for all)\n";
echo "\n=== Sync Complete ===\n";
?>
