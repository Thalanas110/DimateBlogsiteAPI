<?php

/**
 * Database Password Fix Script
 * This script fixes the password hashes in the database
 */

require_once 'config/Database.php';

try {
    echo "=== BlogSite API Database Password Fix ===\n\n";
    
    // Connect to database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        die("Database connection failed!\n");
    }
    
    echo "✅ Database connected successfully\n\n";
    
    // Generate proper password hashes
    $users = [
        'admin' => 'password',
        'john_doe' => 'password',
        'jane_smith' => 'password'
    ];
    
    echo "Updating password hashes...\n\n";
    
    foreach ($users as $username => $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "UPDATE users SET password = ? WHERE username = ?";
        $stmt = $db->prepare($query);
        $result = $stmt->execute([$hash, $username]);
        
        if ($result) {
            echo "✅ Updated password for user: $username\n";
            
            // Verify the hash works
            if (password_verify($password, $hash)) {
                echo "   ✅ Hash verification: SUCCESS\n";
            } else {
                echo "   ❌ Hash verification: FAILED\n";
            }
            
            // Test wrong password
            if (!password_verify($password . '1', $hash)) {
                echo "   ✅ Wrong password rejection: SUCCESS\n";
            } else {
                echo "   ❌ Wrong password rejection: FAILED - THIS IS THE BUG!\n";
            }
        } else {
            echo "❌ Failed to update password for user: $username\n";
        }
        
        echo "\n";
    }
    
    echo "=== Password Update Complete ===\n";
    echo "You can now test authentication with:\n";
    echo "- Username: admin, Password: password ✅\n";
    echo "- Username: admin, Password: password1 ❌ (should fail)\n\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

?>