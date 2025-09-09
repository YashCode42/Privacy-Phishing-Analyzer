<?php
require_once 'db.php';
header('Content-Type: text/html; charset=utf-8');

echo "<h2>Admin User Fix Script</h2>";

try {
    // Create admin_users table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "✅ Admin users table created/verified<br>";
    
    // Check if yash user exists
    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
    $stmt->execute(['yash']);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Create yash admin user with password: 123456
        $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
        $stmt->execute(['yash', $hashedPassword]);
        
        echo "✅ Yash admin user created successfully<br>";
        echo "Username: yash<br>";
        echo "Password: 123456<br>";
    } else {
        // Update existing yash user password
        $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE admin_users SET password = ? WHERE username = ?");
        $stmt->execute([$hashedPassword, 'yash']);
        
        echo "✅ Yash admin user password updated<br>";
        echo "Username: yash<br>";
        echo "Password: 123456<br>";
    }
    
    // Verify admin user
    echo "<br><h3>Verification:</h3>";
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute(['yash']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✅ Admin user found:<br>";
        echo "ID: {$admin['id']}<br>";
        echo "Username: {$admin['username']}<br>";
        echo "Password Hash: " . substr($admin['password'], 0, 20) . "...<br>";
        
        // Test password verification
        if (password_verify('123456', $admin['password'])) {
            echo "✅ Password verification successful<br>";
        } else {
            echo "❌ Password verification failed<br>";
        }
    }
    
    echo "<br><a href='admin.html' target='_blank'>Go to Admin Login</a><br>";
    echo "<a href='check_database.php' target='_blank'>Check Database Status</a><br>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
