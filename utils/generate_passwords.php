<?php

/**
 * Password Hash Generator for BlogSite API
 * Run this to generate proper password hashes for the sample users
 */

require_once '../includes/auth.php';

echo "=== BlogSite API Password Hash Generator ===\n\n";

$passwords = [
    'admin' => 'password',
    'john_doe' => 'password', 
    'jane_smith' => 'password'
];

echo "Generating secure password hashes...\n\n";

foreach ($passwords as $username => $password) {
    $hash = Auth::hashPassword($password);
    echo "User: $username\n";
    echo "Password: $password\n";
    echo "Hash: $hash\n\n";
    
    // Verify the hash works
    if (Auth::verifyPassword($password, $hash)) {
        echo "✅ Hash verification: SUCCESS\n";
    } else {
        echo "❌ Hash verification: FAILED\n";
    }
    
    // Test wrong password
    if (!Auth::verifyPassword($password . '1', $hash)) {
        echo "✅ Wrong password rejection: SUCCESS\n";
    } else {
        echo "❌ Wrong password rejection: FAILED\n";
    }
    
    echo str_repeat("-", 50) . "\n\n";
}

echo "SQL Update Commands:\n\n";
foreach ($passwords as $username => $password) {
    $hash = Auth::hashPassword($password);
    echo "UPDATE users SET password = '$hash' WHERE username = '$username';\n";
}

echo "\n=== Testing Complete ===\n";

?>