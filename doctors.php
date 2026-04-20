<?php
session_start();
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo file_get_contents('data/doctors.json');
}
elseif ($method === 'POST') {
    if (!isset($_SESSION['user'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $doctors = json_decode(file_get_contents('data/doctors.json'), true);
    $input['id'] = uniqid();
    $doctors[] = $input;
    file_put_contents('data/doctors.json', json_encode($doctors));
    echo json_encode($input);
}
?>
