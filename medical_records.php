<?php
/**
 * Medical Records API
 * Handles all medical record operations including:
 * - Patient profiles (basic info, blood group, allergies, etc.)
 * - Visit history
 * - Prescriptions
 * - Lab results
 * - Document uploads
 * - Audit logging
 */

// Turn off error display to prevent HTML output
error_reporting(0);
ini_set('display_errors', 0);

// Set up error logging to file
ini_set('log_errors', 1);
ini_set('error_log', 'logs/medical_records_error.log');

// Disable mysqli exceptions
mysqli_report(MYSQLI_REPORT_OFF);

// Start output buffering to prevent any accidental HTML output
ob_start();

session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    ob_end_flush();
    exit;
}
$user = $_SESSION['user'];

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// Database connection
$conn = new mysqli("localhost", "root", "", "hospital_appointment");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Helper function to log audit
function logAudit($conn, $userId, $action, $tableName, $recordId, $details)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $userId, $action, $tableName, $recordId, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

// GET - Fetch records
if ($method === 'GET') {
    $type = $_GET['type'] ?? 'records';

    // Patient Profile
    if ($type === 'profile') {
        if ($user['role'] !== 'patient') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
        $stmt = $conn->prepare("SELECT * FROM patient_profiles WHERE user_id = ?");
        if (!$stmt) {
            error_log("Prepare failed for profile: " . $conn->error);
            echo json_encode(['error' => 'Database error']);
            exit;
        }
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            echo json_encode($row);
        }
        else {
            echo json_encode(['empty' => true]);
        }
        $stmt->close();
        exit;
    }

    // Medical Records (Visit History)
    if ($type === 'records') {
        if ($user['role'] === 'patient') {
            $stmt = $conn->prepare("SELECT mr.*, d.name as doctor_name, d.specialty 
                FROM medical_records mr 
                LEFT JOIN doctors d ON mr.doctor_id = d.id 
                WHERE mr.patient_id = ? 
                ORDER BY mr.visit_date DESC, mr.created_at DESC");
            if (!$stmt) {
                error_log("Prepare failed for records: " . $conn->error);
                echo json_encode(['error' => 'Database error']);
                exit;
            }
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $records = [];
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            echo json_encode($records);
        }
        elseif ($user['role'] === 'doctor' || $user['role'] === 'admin') {
            $patientId = $_GET['patient_id'] ?? null;
            if ($patientId) {
                $stmt = $conn->prepare("SELECT mr.*, u.name as patient_name, d.name as doctor_name, d.specialty 
                    FROM medical_records mr 
                    LEFT JOIN users u ON mr.patient_id = u.id
                    LEFT JOIN doctors d ON mr.doctor_id = d.id 
                    WHERE mr.patient_id = ?
                    ORDER BY mr.visit_date DESC, mr.created_at DESC");
                $stmt->bind_param("i", $patientId);
            }
            else {
                $stmt = $conn->prepare("SELECT mr.*, u.name as patient_name, d.name as doctor_name, d.specialty 
                    FROM medical_records mr 
                    LEFT JOIN users u ON mr.patient_id = u.id
                    LEFT JOIN doctors d ON mr.doctor_id = d.id 
                    ORDER BY mr.visit_date DESC, mr.created_at DESC");
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $records = [];
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            echo json_encode($records);
        }
        $stmt->close();
        exit;
    }

    // Lab Results
    if ($type === 'lab_results') {
        if ($user['role'] === 'patient') {
            $stmt = $conn->prepare("SELECT lr.*, d.name as doctor_name 
                FROM lab_results lr 
                LEFT JOIN doctors d ON lr.doctor_id = d.id 
                WHERE lr.patient_id = ? 
                ORDER BY lr.test_date DESC");
            $stmt->bind_param("i", $user['id']);
        }
        else {
            $patientId = $_GET['patient_id'] ?? null;
            if ($patientId) {
                $stmt = $conn->prepare("SELECT lr.*, d.name as doctor_name, u.name as patient_name 
                    FROM lab_results lr 
                    LEFT JOIN doctors d ON lr.doctor_id = d.id 
                    LEFT JOIN users u ON lr.patient_id = u.id
                    WHERE lr.patient_id = ?
                    ORDER BY lr.test_date DESC");
                $stmt->bind_param("i", $patientId);
            }
            else {
                $stmt = $conn->prepare("SELECT lr.*, d.name as doctor_name, u.name as patient_name 
                    FROM lab_results lr 
                    LEFT JOIN doctors d ON lr.doctor_id = d.id 
                    LEFT JOIN users u ON lr.patient_id = u.id
                    ORDER BY lr.test_date DESC");
            }
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        echo json_encode($records);
        $stmt->close();
        exit;
    }

    // Medical Documents
    if ($type === 'documents') {
        if ($user['role'] === 'patient') {
            $stmt = $conn->prepare("SELECT md.*, d.name as doctor_name 
                FROM medical_documents md 
                LEFT JOIN doctors d ON md.doctor_id = d.id 
                WHERE md.patient_id = ? 
                ORDER BY md.uploaded_at DESC");
            $stmt->bind_param("i", $user['id']);
        }
        else {
            $patientId = $_GET['patient_id'] ?? null;
            if ($patientId) {
                $stmt = $conn->prepare("SELECT md.*, d.name as doctor_name, u.name as patient_name 
                    FROM medical_documents md 
                    LEFT JOIN doctors d ON md.doctor_id = d.id 
                    LEFT JOIN users u ON md.patient_id = u.id
                    WHERE md.patient_id = ?
                    ORDER BY md.uploaded_at DESC");
                $stmt->bind_param("i", $patientId);
            }
            else {
                $stmt = $conn->prepare("SELECT md.*, d.name as doctor_name, u.name as patient_name 
                    FROM medical_documents md 
                    LEFT JOIN doctors d ON md.doctor_id = d.id 
                    LEFT JOIN users u ON md.patient_id = u.id
                    ORDER BY md.uploaded_at DESC");
            }
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        echo json_encode($records);
        $stmt->close();
        exit;
    }

    // Audit Log (admin only)
    if ($type === 'audit_log') {
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden - Admin only']);
            exit;
        }
        $limit = $_GET['limit'] ?? 50;
        $stmt = $conn->prepare("SELECT al.*, u.name as user_name 
            FROM audit_log al 
            LEFT JOIN users u ON al.user_id = u.id 
            ORDER BY al.created_at DESC 
            LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        echo json_encode($logs);
        $stmt->close();
        exit;
    }
}

// POST - Create records (doctors/admin only for medical records)
if ($method === 'POST') {
    $type = $_GET['type'] ?? 'record';
    $input = json_decode(file_get_contents('php://input'), true);

    // Save Patient Profile (patients can update their own)
    if ($type === 'profile') {
        // Debug: Log incoming data
        error_log("Profile save attempt - User ID: " . ($user['id'] ?? 'not set') . " Role: " . ($user['role'] ?? 'not set'));
        error_log("Input data: " . json_encode($input));

        if ($user['role'] !== 'patient') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $bloodGroup = $input['blood_group'] ?? '';
        $allergies = $input['allergies'] ?? '';
        $chronicConditions = $input['chronic_conditions'] ?? '';
        $currentMedications = $input['current_medications'] ?? '';
        $emergencyName = $input['emergency_contact_name'] ?? '';
        $emergencyPhone = $input['emergency_contact_phone'] ?? '';
        $height = $input['height'] ?? '';
        $weight = $input['weight'] ?? '';

        // Check if profile exists
        $stmt = $conn->prepare("SELECT id FROM patient_profiles WHERE user_id = ?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE patient_profiles SET blood_group=?, allergies=?, chronic_conditions=?, current_medications=?, emergency_contact_name=?, emergency_contact_phone=?, height=?, weight=? WHERE user_id=?");
            $stmt->bind_param("ssssssssi", $bloodGroup, $allergies, $chronicConditions, $currentMedications, $emergencyName, $emergencyPhone, $height, $weight, $user['id']);
        }
        else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO patient_profiles (user_id, blood_group, allergies, chronic_conditions, current_medications, emergency_contact_name, emergency_contact_phone, height, weight) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $user['id'], $bloodGroup, $allergies, $chronicConditions, $currentMedications, $emergencyName, $emergencyPhone, $height, $weight);
        }

        if ($stmt->execute()) {
            try {
                logAudit($conn, $user['id'], 'UPDATE', 'patient_profiles', $user['id'], 'Patient profile updated');
            }
            catch (Exception $e) {
                // Audit logging failed but profile was saved
                error_log("Audit log error: " . $e->getMessage());
            }
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
        }
        else {
            $error = $stmt->error;
            error_log("Profile save SQL error: " . $error);
            echo json_encode(['error' => 'Failed to update profile: ' . $error]);
        }
        $stmt->close();
        exit;
    }

    // Create Medical Record (doctor/admin only)
    if ($type === 'record') {
        if ($user['role'] !== 'doctor' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden - Only doctors can add medical records']);
            exit;
        }

        $patientId = $input['patient_id'] ?? 0;
        $appointmentId = $input['appointment_id'] ?? null;
        $visitDate = $input['visit_date'] ?? date('Y-m-d');
        $diagnosis = $input['diagnosis'] ?? '';
        $prescription = $input['prescription'] ?? '';
        $notes = $input['notes'] ?? '';
        $followUpDate = $input['follow_up_date'] ?? null;
        $treatment = $input['treatment'] ?? '';

        $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, appointment_id, visit_date, diagnosis, prescription, notes, follow_up_date, treatment, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiissssssi", $patientId, $user['id'], $appointmentId, $visitDate, $diagnosis, $prescription, $notes, $followUpDate, $treatment, $user['id']);

        if ($stmt->execute()) {
            $recordId = $stmt->insert_id;
            logAudit($conn, $user['id'], 'CREATE', 'medical_records', $recordId, "Created medical record for patient $patientId");
            echo json_encode(['success' => true, 'id' => $recordId, 'message' => 'Medical record created successfully']);
        }
        else {
            echo json_encode(['error' => 'Failed to create medical record']);
        }
        $stmt->close();
        exit;
    }

    // Create Lab Result (doctor/admin only)
    if ($type === 'lab_result') {
        if ($user['role'] !== 'doctor' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $patientId = $input['patient_id'] ?? 0;
        $testName = $input['test_name'] ?? '';
        $resultValue = $input['result_value'] ?? '';
        $normalRange = $input['normal_range'] ?? '';
        $status = $input['status'] ?? 'normal';
        $notes = $input['notes'] ?? '';
        $testDate = $input['test_date'] ?? date('Y-m-d');

        $stmt = $conn->prepare("INSERT INTO lab_results (patient_id, doctor_id, test_name, result_value, normal_range, status, notes, test_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssssi", $patientId, $user['id'], $testName, $resultValue, $normalRange, $status, $notes, $testDate, $user['id']);

        if ($stmt->execute()) {
            $recordId = $stmt->insert_id;
            logAudit($conn, $user['id'], 'CREATE', 'lab_results', $recordId, "Created lab result for patient $patientId");
            echo json_encode(['success' => true, 'id' => $recordId]);
        }
        else {
            echo json_encode(['error' => 'Failed to create lab result']);
        }
        $stmt->close();
        exit;
    }

    // Upload Document (doctor/admin or patient for their own)
    if ($type === 'document') {
        if (!isset($_FILES['file'])) {
            echo json_encode(['error' => 'No file uploaded']);
            exit;
        }

        $patientId = $input['patient_id'] ?? $user['id'];
        $documentType = $input['document_type'] ?? 'other';
        $description = $input['description'] ?? '';

        // Security: patients can only upload for themselves
        if ($user['role'] === 'patient' && $patientId != $user['id']) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $file = $_FILES['file'];
        $fileName = basename($file['name']);
        $fileType = $file['type'];
        // More flexible file type detection
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];

        // Map extension to mime type
        $mimeTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'webp' => 'image/webp'
        ];

        if (!in_array($extension, $allowedExtensions)) {
            echo json_encode(['error' => 'Invalid file type. Allowed: PDF, JPG, PNG, GIF, BMP, WEBP']);
            exit;
        }

        // Use detected mime type or default to octet-stream
        $fileType = $mimeTypes[$extension] ?? 'application/octet-stream';

        // File size limit (10MB)
        $maxFileSize = 10 * 1024 * 1024; // 10MB
        if ($file['size'] > $maxFileSize) {
            echo json_encode(['error' => 'File too large. Maximum size is 10MB']);
            exit;
        }

        $uploadDir = 'uploads/medical_documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newFileName = uniqid() . '_' . $fileName;
        $targetPath = $uploadDir . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $stmt = $conn->prepare("INSERT INTO medical_documents (patient_id, doctor_id, document_type, file_name, file_path, file_type, description, uploaded_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            if (!$stmt) {
                echo json_encode(['error' => 'Database error: ' . $conn->error]);
                exit;
            }
            $doctorId = ($user['role'] === 'doctor' || $user['role'] === 'admin') ? ($input['doctor_id'] ?? $user['id']) : null;
            $stmt->bind_param("iisssssi", $patientId, $doctorId, $documentType, $fileName, $targetPath, $fileType, $description, $user['id']);

            if ($stmt->execute()) {
                $docId = $stmt->insert_id;
                // Try to log audit, but don't fail if it doesn't work
                try {
                    logAudit($conn, $user['id'], 'UPLOAD', 'medical_documents', $docId, "Uploaded document for patient $patientId");
                }
                catch (Exception $e) {
                // Ignore audit errors
                }
                echo json_encode(['success' => true, 'id' => $docId, 'file_path' => $targetPath, 'message' => 'Document uploaded successfully! Pending approval by doctor/medical assistant.']);
            }
            else {
                echo json_encode(['error' => 'Failed to save document record']);
            }
            $stmt->close();
        }
        else {
            echo json_encode(['error' => 'Failed to upload file. Error code: ' . $file['error']]);
        }
        exit;
    }
}

// PUT - Update records
if ($method === 'PUT') {
    $type = $_GET['type'] ?? 'record';
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;

    // Approve Document (doctor/admin only)
    if ($type === 'approve_document') {
        if ($user['role'] !== 'doctor' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden - Only doctors can approve documents']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE medical_documents SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $user['id'], $id);

        if ($stmt->execute()) {
            logAudit($conn, $user['id'], 'APPROVE', 'medical_documents', $id, 'Approved document');
            echo json_encode(['success' => true, 'message' => 'Document approved successfully!']);
        }
        else {
            echo json_encode(['error' => 'Failed to approve document']);
        }
        $stmt->close();
        exit;
    }

    // Reject Document (doctor/admin only)
    if ($type === 'reject_document') {
        if ($user['role'] !== 'doctor' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden - Only doctors can reject documents']);
            exit;
        }

        $reason = $input['reason'] ?? 'No reason provided';
        $stmt = $conn->prepare("UPDATE medical_documents SET status = 'rejected', rejection_reason = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("sii", $reason, $user['id'], $id);

        if ($stmt->execute()) {
            logAudit($conn, $user['id'], 'REJECT', 'medical_documents', $id, 'Rejected document: ' . $reason);
            echo json_encode(['success' => true, 'message' => 'Document rejected!']);
        }
        else {
            echo json_encode(['error' => 'Failed to reject document']);
        }
        $stmt->close();
        exit;
    }

    // Update Medical Record (doctor/admin only)
    if ($type === 'record') {
        if ($user['role'] !== 'doctor' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $diagnosis = $input['diagnosis'] ?? '';
        $prescription = $input['prescription'] ?? '';
        $notes = $input['notes'] ?? '';
        $treatment = $input['treatment'] ?? '';

        $stmt = $conn->prepare("UPDATE medical_records SET diagnosis=?, prescription=?, notes=?, treatment=?, modified_by=? WHERE id=?");
        $stmt->bind_param("ssssii", $diagnosis, $prescription, $notes, $treatment, $user['id'], $id);

        if ($stmt->execute()) {
            logAudit($conn, $user['id'], 'UPDATE', 'medical_records', $id, 'Updated medical record');
            echo json_encode(['success' => true]);
        }
        else {
            echo json_encode(['error' => 'Failed to update record']);
        }
        $stmt->close();
        exit;
    }
}

// DELETE - Delete records (admin only)
if ($method === 'DELETE') {
    $type = $_GET['type'] ?? 'record';
    $id = $_GET['id'] ?? 0;

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden - Admin only']);
        exit;
    }

    if ($type === 'record') {
        $stmt = $conn->prepare("DELETE FROM medical_records WHERE id = ?");
        $stmt->bind_param("i", $id);
    }
    elseif ($type === 'lab_result') {
        $stmt = $conn->prepare("DELETE FROM lab_results WHERE id = ?");
        $stmt->bind_param("i", $id);
    }
    elseif ($type === 'document') {
        $stmt = $conn->prepare("DELETE FROM medical_documents WHERE id = ?");
        $stmt->bind_param("i", $id);
    }
    else {
        echo json_encode(['error' => 'Invalid type']);
        exit;
    }

    if ($stmt->execute()) {
        logAudit($conn, $user['id'], 'DELETE', $type, $id, "Deleted $type with id $id");
        echo json_encode(['success' => true]);
    }
    else {
        echo json_encode(['error' => 'Failed to delete']);
    }
    $stmt->close();
    exit;
}

$conn->close();
echo json_encode(['error' => 'Invalid request']);
ob_end_flush();
exit;
