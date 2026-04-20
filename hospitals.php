<?php
session_start();
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // All users can view hospitals (no session required for GET)
    echo file_get_contents('data/hospitals.json');
}
elseif ($method === 'POST') {
    // Only admin can add hospitals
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
    $hospitals = json_decode(file_get_contents('data/hospitals.json'), true);
    $input['id'] = uniqid();
    $hospitals[] = $input;
    file_put_contents('data/hospitals.json', json_encode($hospitals));
    echo json_encode($input);
}
?>
