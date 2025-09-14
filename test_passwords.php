<?php
// Quick password hash generator
echo "Password 'password' hashed:\n";
echo password_hash('password', PASSWORD_DEFAULT) . "\n\n";

echo "Password 'password1' hashed:\n"; 
echo password_hash('password1', PASSWORD_DEFAULT) . "\n\n";

// Test verification
$hash = password_hash('password', PASSWORD_DEFAULT);
echo "Verification test:\n";
echo "password vs hash: " . (password_verify('password', $hash) ? 'MATCH' : 'NO MATCH') . "\n";
echo "password1 vs hash: " . (password_verify('password1', $hash) ? 'MATCH' : 'NO MATCH') . "\n";
?>