<?php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // List all patterns
    $stmt = $pdo->query("SELECT * FROM risk_patterns");
    $patterns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'patterns' => $patterns]);
    exit;
}

if ($method === 'POST') {
    // Add new pattern
    $data = json_decode(file_get_contents('php://input'), true);
    $pattern = $data['pattern'] ?? '';
    $type = $data['type'] ?? '';
    $description = $data['description'] ?? '';
    $risk_level = $data['risk_level'] ?? 70; // Default medium risk
    if (empty($pattern) || empty($type)) {
        echo json_encode(['success' => false, 'message' => 'Pattern aur type required']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO risk_patterns (pattern, type, description, risk_level) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pattern, $type, $description, $risk_level]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'PUT') {
    // Update pattern
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    $pattern = $data['pattern'] ?? '';
    $type = $data['type'] ?? '';
    $description = $data['description'] ?? '';
    $risk_level = $data['risk_level'] ?? 70;
    if (empty($id) || empty($pattern) || empty($type)) {
        echo json_encode(['success' => false, 'message' => 'ID, pattern aur type required']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE risk_patterns SET pattern=?, type=?, description=?, risk_level=? WHERE id=?");
    $stmt->execute([$pattern, $type, $description, $risk_level, $id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($method === 'DELETE') {
    // Delete pattern
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID required']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM risk_patterns WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Method not allowed']);