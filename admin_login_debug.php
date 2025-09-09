<?php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Debug information
    $debug = [
        'username_received' => $username,
        'password_received' => $password,
        'database_connected' => isset($pdo) ? 'Yes' : 'No'
    ];
    
    if (empty($username) || empty($password)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Username aur password required',
            'debug' => $debug
        ]);
        exit;
    }
    
    try {
        // Check if admin_users table exists
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'admin_users'");
        $tableExists = $tableCheck->rowCount() > 0;
        $debug['admin_users_table_exists'] = $tableExists ? 'Yes' : 'No';
        
        if (!$tableExists) {
            echo json_encode([
                'success' => false, 
                'message' => 'Admin users table exist nahi karta',
                'debug' => $debug
            ]);
            exit;
        }
        
        // Check admin user
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $debug['user_found'] = $user ? 'Yes' : 'No';
        if ($user) {
            $debug['user_id'] = $user['id'];
            $debug['stored_password_hash'] = substr($user['password'], 0, 20) . '...';
        }
        
        // Password verification
        $passwordValid = false;
        if ($user) {
            $passwordValid = password_verify($password, $user['password']);
            $debug['password_verification'] = $passwordValid ? 'Success' : 'Failed';
        }
        
        if ($user && $passwordValid) {
            $_SESSION['admin'] = $user['id'];
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'debug' => $debug
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid credentials',
                'debug' => $debug
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage(),
            'debug' => $debug
        ]);
    }
    exit;
}

// GET method not allowed
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
