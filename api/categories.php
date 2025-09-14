<?php

require_once '../config/Database.php';
require_once '../controllers/CategoryController.php';

try {
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
        exit();
    }
    
    // Initialize controller and handle request
    $controller = new CategoryController($db);
    $controller->handleRequest();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
} finally {
    // Close database connection
    if (isset($database)) {
        $database->closeConnection();
    }
}

?>