<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$api_info = [
    'name' => 'BlogSite API',
    'version' => '1.0.0',
    'description' => 'A comprehensive RESTful API for a blog website built with PHP using object-oriented programming principles.',
    'author' => 'BlogSite API Team',
    'documentation' => 'See README.md for complete documentation',
    'endpoints' => [
        'users' => '/api/users.php',
        'posts' => '/api/posts.php', 
        'categories' => '/api/categories.php',
        'comments' => '/api/comments.php'
    ],
    'features' => [
        'Object-Oriented PHP',
        'SQL Injection Protection',
        'RESTful API Design',
        'User Management', 
        'Content Management',
        'Comment System',
        'Search Functionality',
        'Pagination Support',
        'Input Validation',
        'Error Handling'
    ],
    'database_status' => 'checking...'
];

// Check database connection
try {
    require_once 'config/Database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        $api_info['database_status'] = 'connected';
        
        // Get some basic stats
        try {
            $stmt = $db->query("SELECT COUNT(*) as count FROM users");
            $user_count = $stmt->fetch()['count'];
            
            $stmt = $db->query("SELECT COUNT(*) as count FROM posts WHERE status = 'published'");
            $post_count = $stmt->fetch()['count'];
            
            $stmt = $db->query("SELECT COUNT(*) as count FROM categories");
            $category_count = $stmt->fetch()['count'];
            
            $stmt = $db->query("SELECT COUNT(*) as count FROM comments WHERE status = 'approved'");
            $comment_count = $stmt->fetch()['count'];
            
            $api_info['stats'] = [
                'users' => (int)$user_count,
                'published_posts' => (int)$post_count,
                'categories' => (int)$category_count,
                'approved_comments' => (int)$comment_count
            ];
        } catch (Exception $e) {
            $api_info['stats'] = 'unable to fetch stats';
        }
        
        $database->closeConnection();
    } else {
        $api_info['database_status'] = 'connection failed';
    }
} catch (Exception $e) {
    $api_info['database_status'] = 'error: ' . $e->getMessage();
}

$response = [
    'success' => true,
    'message' => 'BlogSite API is running',
    'data' => $api_info,
    'timestamp' => date('Y-m-d H:i:s'),
    'timezone' => date_default_timezone_get()
];

echo json_encode($response, JSON_PRETTY_PRINT);

?>