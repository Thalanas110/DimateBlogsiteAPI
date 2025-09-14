<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get the request data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

echo json_encode([
    'debug_info' => [
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'request_uri' => $_SERVER['REQUEST_URI'],
        'raw_input' => $json,
        'parsed_data' => $data,
        'action_from_data' => isset($data['action']) ? $data['action'] : 'NOT_SET',
        'has_username' => isset($data['username']),
        'has_password' => isset($data['password'])
    ]
], JSON_PRETTY_PRINT);
?>