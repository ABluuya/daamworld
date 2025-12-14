<?php
/**
 * Password Setup Script
 * Run this once after importing the database to set correct passwords
 * DELETE THIS FILE AFTER USE!
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';

// New passwords to set
$users = [
    [
        'email' => 'admin@daamworld.travel',
        'password' => 'admin123'
    ],
    [
        'email' => 'editor@daamworld.travel', 
        'password' => 'editor123'
    ]
];

echo "<h2>Password Setup</h2>";

try {
    $db = db();
    
    foreach ($users as $user) {
        $hash = password_hash($user['password'], PASSWORD_DEFAULT);
        
        $sql = "UPDATE users SET password_hash = ? WHERE email = ?";
        $result = $db->query($sql, [$hash, $user['email']]);
        
        echo "<p>✅ <strong>{$user['email']}</strong> - Password updated!</p>";
        echo "<p style='color:#666;font-size:12px'>Hash: {$hash}</p>";
    }
    
    echo "<hr>";
    echo "<h3>🔐 Login Credentials:</h3>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Role</th><th>Email</th><th>Password</th></tr>";
    echo "<tr><td>Admin</td><td>admin@daamworld.travel</td><td>admin123</td></tr>";
    echo "<tr><td>Editor</td><td>editor@daamworld.travel</td><td>editor123</td></tr>";
    echo "</table>";
    
    echo "<br><p style='color:red;font-weight:bold'>⚠️ IMPORTANT: Delete this file after use!</p>";
    echo "<p>Delete: <code>/setup_passwords.php</code></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

