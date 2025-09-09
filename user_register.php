<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name required hai';
    }
    
    if (empty($email)) {
        $errors[] = 'Email required hai';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email address dalein';
    }
    
    if (empty($dob)) {
        $errors[] = 'Date of Birth required hai';
    }
    
    if (empty($password)) {
        $errors[] = 'Password required hai';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password minimum 6 characters ka hona chahiye';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords match nahi kar rahe';
    }

    // Check if email already exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Ye email already registered hai';
        }
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
        exit;
    }

    // Hash password and insert user
    try {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, dob, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $dob, $hashed_password]);
        
        echo json_encode(['success' => true, 'message' => 'Registration successful! Ab aap login kar sakte hain.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
    }
    exit;
}

// GET method not allowed
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
