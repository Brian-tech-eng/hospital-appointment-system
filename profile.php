<?php
session_start();

// Debug mode (enable by visiting ?debug=1)
$debug = isset($_GET['debug']) && $_GET['debug'] === '1';

// Simple DB config - adjust to your environment or replace with your config include
$DB_HOST = 'localhost';
$DB_NAME = 'hospital_appointment';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    if ($debug) {
        $pdo = null;
        $dbError = $e->getMessage();
    } else {
        die('DB connection failed: ' . $e->getMessage());
    }
}

// Ensure `profile_picture` column exists in `users` table (adds it if missing)
if (isset($pdo) && $pdo) {
    try {
        $colCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'profile_picture'");
        $colCheck->execute([$DB_NAME]);
        if ($colCheck->fetchColumn() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL");
        }
    } catch (Exception $e) {
        // Non-fatal: continue, but uploads may fail if table structure is incompatible
    }
} else {
    // If no DB connection, note it in message so developer can see when testing.
    $message = isset($message) && $message ? $message : 'No DB connection available.';
}

// Use user from session (set by login.php)
if (empty($_SESSION['user']) && !$debug) {
    header('Location: login.php');
    exit;
}
$sessionUser = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$user_id = $sessionUser ? (int) $sessionUser['id'] : 0;

$message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $profile_pic_path = null;

    // Handle file upload if provided
    if (!empty($_FILES['profile_picture']['name'])) {
        $file = $_FILES['profile_picture'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $check = getimagesize($file['tmp_name']);
            $allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
            if ($check && isset($allowedTypes[$check[2]])) {
                if ($file['size'] <= 2 * 1024 * 1024) { // 2MB limit
                    $ext = $allowedTypes[$check[2]];
                    $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
                    if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
                    $newName = 'user_' . $user_id . '_' . time() . '.' . $ext;
                    $target = $uploadsDir . DIRECTORY_SEPARATOR . $newName;
                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        $profile_pic_path = 'uploads/' . $newName;
                        // Optionally remove old picture after fetch below
                    } else {
                        $message = 'Failed to move uploaded file.';
                    }
                } else {
                    $message = 'Image too large (max 2MB).';
                }
            } else {
                $message = 'Invalid image file. Only JPG, PNG, GIF allowed.';
            }
        } else {
            $message = 'Upload error code: ' . $file['error'];
        }
    }

    // Build update SQL and execute only if DB available
    if (isset($pdo) && $pdo) {
        $sql = 'UPDATE users SET name = :name, email = :email';
        if ($profile_pic_path) $sql .= ', profile_picture = :profile_picture';
        $sql .= ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':email', $email);
        if ($profile_pic_path) $stmt->bindValue(':profile_picture', $profile_pic_path);
        $stmt->bindValue(':id', $user_id, PDO::PARAM_INT);
        if ($stmt->execute()) {
            $message = $message ? $message : 'Profile updated successfully.';
        } else {
            $message = 'Failed to update profile.';
        }
    } else {
        $message = 'Cannot update profile: no DB connection.';
    }
}

// Fetch latest user data (graceful if DB unavailable)
if (isset($pdo) && $pdo) {
    $stmt = $pdo->prepare('SELECT id, name, email, role, profile_picture FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        // Provide a minimal fallback user to avoid template errors
        $user = ['id' => $user_id, 'name' => '(unknown)', 'email' => '', 'role' => '(unknown)', 'profile_picture' => null];
    }
} else {
    $user = ['id' => $user_id, 'name' => '(no DB)', 'email' => '', 'role' => '(no DB)', 'profile_picture' => null];
}

// If no profile picture set, use UI Avatars default
$display_picture = $user['profile_picture'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name'] ?? 'User') . '&background=667eea&color=fff&size=128';

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Profile</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;margin:24px}
        .profile{max-width:720px}
        .avatar{width:160px;height:160px;border-radius:6px;object-fit:cover;border:1px solid #ccc}
        .row{display:flex;gap:16px;align-items:center}
        .msg{padding:8px;background:#eef;border:1px solid #cce;margin:8px 0}
        label{display:block;margin-top:8px}
    </style>
</head>
<body>
<div class="profile">
    <h2>Profile</h2>
    <?php if ($message): ?>
        <div class="msg"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>
    <div class="row">
        <div>
            <img src="<?=htmlspecialchars($display_picture)?>" alt="avatar" class="avatar">
        </div>
        <div style="flex:1">
            <form method="post" enctype="multipart/form-data">
                <label>Name
                    <input type="text" name="name" value="<?=htmlspecialchars($user['name'])?>" required>
                </label>
                <label>Email
                    <input type="email" name="email" value="<?=htmlspecialchars($user['email'])?>" required>
                </label>
                <label>Profile picture (JPG/PNG/GIF, max 2MB)
                    <input type="file" name="profile_picture" accept="image/*">
                </label>
                <div style="margin-top:10px">
                    <button type="submit" name="update_profile">Save changes</button>
                </div>
            </form>
            <p><strong>Role:</strong> <?=htmlspecialchars($user['role'])?></p>
        </div>
    </div>
</div>
<p style="font-size:0.9em;color:#666">Notes: This page saves the picture path in the `profile_picture` field of the `users` table and stores files in the `uploads/` folder. If you want a different DB connection, replace the DB config at the top or include your `config.php`.</p>
</body>
</html>
<?php
// Debug output and logging (only when ?debug=1)
if (isset($debug) && $debug) {
    $debugInfo = [
        'time' => date('c'),
        'db' => isset($dbError) ? 'ERROR: '.$dbError : ($pdo ? 'connected' : 'unknown'),
        'session' => $_SESSION,
        'user_id' => $user_id,
        'user_record' => $user,
        'uploads_writable' => is_writable(__DIR__ . DIRECTORY_SEPARATOR . 'uploads') ? 'yes' : 'no',
    ];

    // Write to log file
    $logsDir = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logsDir)) @mkdir($logsDir, 0755, true);
    $logFile = $logsDir . DIRECTORY_SEPARATOR . 'profile_debug.log';
    $logEntry = "[" . date('Y-m-d H:i:s') . "] " . json_encode($debugInfo) . PHP_EOL;
    @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

    echo "<div style=\"background:#111;color:#bfb;padding:10px;margin:10px 0;font-family:monospace;white-space:pre-wrap\">";
    echo "DEBUG MODE\n\n";
    foreach ($debugInfo as $k => $v) {
        echo htmlspecialchars($k) . ": ";
        if (is_array($v) || is_object($v)) {
            echo htmlspecialchars(print_r($v, true)) . "\n\n";
        } else {
            echo htmlspecialchars((string)$v) . "\n\n";
        }
    }
    echo "Log file: " . htmlspecialchars(str_replace(__DIR__ . DIRECTORY_SEPARATOR, '', $logFile)) . "\n";
    echo "</div>";
}
?>

