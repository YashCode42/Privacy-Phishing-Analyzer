<?php
session_start();
header('Content-Type: application/json');

// Destroy user session
if (isset($_SESSION['user_id'])) {
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    unset($_SESSION['user_email']);
    session_destroy();
    
    echo json_encode(['success' => true, 'message' => 'Logout successful!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Already logged out']);
}
?>
