<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUrl = isset($_POST['url']) ? $_POST['url'] : '';
    if (empty($inputUrl)) {
        echo json_encode(['success' => false, 'message' => 'URL required']);
        exit;
    }

    // Risk patterns fetch karo (type = 'url') with risk_level
    $stmt = $pdo->prepare("SELECT pattern, description, risk_level FROM risk_patterns WHERE type = 'url'");
    $stmt->execute();
    $patterns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $found = [];
    foreach ($patterns as $pat) {
        if (stripos($inputUrl, $pat['pattern']) !== false) {
            $found[] = [
                'pattern' => $pat['pattern'],
                'description' => $pat['description'],
                'risk_level' => $pat['risk_level']
            ];
        }
    }

    // Log bhi karo
    $logStmt = $pdo->prepare("INSERT INTO analysis_logs (input, result, type) VALUES (?, ?, 'phishing')");
    $logStmt->execute([
        $inputUrl,
        json_encode($found)
    ]);

    echo json_encode([
        'success' => true,
        'matches' => $found,
        'count' => count($found)
    ]);
    exit;
}

// Agar GET ya dusra method ho
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);