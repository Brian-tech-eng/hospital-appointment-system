<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hospital_appointment";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function write_json_file($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    return file_put_contents($path, $json) !== false;
}

// Export helper
function export_table($conn, $sql, $outPath, $transform = null) {
    $res = $conn->query($sql);
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            if (is_callable($transform)) $r = $transform($r);
            $rows[] = $r;
        }
    }
    if (!write_json_file($outPath, $rows)) {
        echo "Failed to write $outPath\n";
    } else {
        echo "Wrote $outPath (" . count($rows) . " records)\n";
    }
}

echo "Exporting database tables to data/*.json\n";

export_table($conn, "SELECT id, name, address FROM hospitals", 'data/hospitals.json');

export_table($conn, "SELECT id, name, specialty, hospital_id as hospitalId FROM doctors", 'data/doctors.json', function($r){
    // ensure integer ids
    $r['id'] = isset($r['id']) ? (int)$r['id'] : $r['id'];
    $r['hospitalId'] = isset($r['hospitalId']) ? (int)$r['hospitalId'] : $r['hospitalId'];
    return $r;
});

export_table($conn, "SELECT id, username, password, role, name, email, phone, dob, address, profile_picture FROM users", 'data/users.json');

export_table($conn, "SELECT id, patient_name as patientName, doctor_id as doctorId, date, time, user_id as userId, status FROM appointments", 'data/appointments.json', function($r){
    // add doctorName where possible
    global $conn;
    $did = isset($r['doctorId']) ? intval($r['doctorId']) : 0;
    $r['doctorId'] = $did;
    $r['doctorName'] = null;
    if ($did) {
        $res = $conn->query("SELECT name FROM doctors WHERE id = $did LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) $r['doctorName'] = $row['name'];
    }
    return $r;
});

$conn->close();
echo "Export complete.\n";
?>
