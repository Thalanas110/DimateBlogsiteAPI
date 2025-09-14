<?php

/**
 * Authentication Debug Tool
 * This helps debug why wrong passwords are being accepted
 */

require_once 'config/Database.php';

try {
    echo "=== BlogSite API Authentication Debug Tool ===\n\n";
    
    // Connect to database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        die("Database connection failed!\n");
    }
    
    // Get the admin user from database
    $query = "SELECT username, password FROM users WHERE username = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $user = $stmt->fetch();
    
    if (!$user) {
        die("Admin user not found in database!\n");
    }
    
    echo "User found: " . $user['username'] . "\n";
    echo "Stored hash: " . $user['password'] . "\n\n";
    
    // Test different passwords
    $test_passwords = ['password', 'password1', 'wrongpass', '123456'];
    
    echo "Testing password verification:\n\n";
    
    foreach ($test_passwords as $test_password) {
        $result = password_verify($test_password, $user['password']);
        $status = $result ? '✅ ACCEPTED' : '❌ REJECTED';
        echo "Password '$test_password': $status\n";
        
        if ($test_password !== 'password' && $result) {
            echo "   🚨 SECURITY ISSUE: Wrong password was accepted!\n";
        }
    }
    
    echo "\n=== Hash Information ===\n";
    $hash_info = password_get_info($user['password']);
    echo "Algorithm: " . $hash_info['algoName'] . "\n";
    echo "Algorithm ID: " . $hash_info['algo'] . "\n";
    print_r($hash_info['options']);
    
    echo "\n=== Generating New Hash ===\n";
    $new_hash = password_hash('password', PASSWORD_DEFAULT);
    echo "New hash: $new_hash\n";
    echo "Verification test: " . (password_verify('password', $new_hash) ? '✅ SUCCESS' : '❌ FAILED') . "\n";
    echo "Wrong password test: " . (password_verify('password1', $new_hash) ? '❌ ACCEPTED (BAD)' : '✅ REJECTED (GOOD)') . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

?>