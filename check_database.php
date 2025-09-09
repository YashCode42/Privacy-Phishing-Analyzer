<?php
require_once 'db.php';
header('Content-Type: text/html; charset=utf-8');

echo "<h2>Database Status Check</h2>";

try {
    // Check database connection
    echo "<h3>Database Connection:</h3>";
    echo "Status: Connected ✅<br>";
    echo "Database: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . "<br><br>";
    
    // Check tables
    echo "<h3>Tables Status:</h3>";
    $tables = ['admin_users', 'users', 'risk_patterns', 'analysis_logs'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        echo "$table: " . ($exists ? "✅ Exists" : "❌ Missing") . "<br>";
        
        if ($exists) {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Records: $count<br>";
        }
    }
    
    echo "<br><h3>Admin Users:</h3>";
    try {
        $stmt = $pdo->query("SELECT id, username, created_at FROM admin_users");
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($admins) > 0) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Created</th></tr>";
            foreach ($admins as $admin) {
                echo "<tr>";
                echo "<td>{$admin['id']}</td>";
                echo "<td>{$admin['username']}</td>";
                echo "<td>{$admin['created_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "❌ No admin users found<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error checking admin users: " . $e->getMessage() . "<br>";
    }
    
    echo "<br><h3>Test Admin Login:</h3>";
    echo "Username: yash<br>";
    echo "Password: 123456<br>";
    echo "<a href='admin.html' target='_blank'>Go to Admin Login</a><br>";
    
} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage();
}
?>
