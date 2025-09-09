<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Text aur URL dono accept karenge
    $inputText = isset($_POST['text']) ? trim($_POST['text']) : '';
    $inputUrl = isset($_POST['url']) ? trim($_POST['url']) : '';

    // Agar URL diya gaya hai to uska HTML fetch karke text nikaalo
    if (!empty($inputUrl) && filter_var($inputUrl, FILTER_VALIDATE_URL)) {
        $html = fetchUrl($inputUrl);
        $inputText = extractVisibleText($html);
    }

    if (empty($inputText)) {
        echo json_encode(['success' => false, 'message' => 'Text ya valid URL required']);
        exit;
    }

    // Risk patterns fetch karo (type = 'keyword') with risk_level
    $stmt = $pdo->prepare("SELECT pattern, description, risk_level FROM risk_patterns WHERE type = 'keyword'");
    $stmt->execute();
    $patterns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $found = [];
    foreach ($patterns as $pat) {
        if (stripos($inputText, $pat['pattern']) !== false) {
            $found[] = [
                'pattern' => $pat['pattern'],
                'description' => $pat['description'],
                'risk_level' => $pat['risk_level']
            ];
        }
    }

    // Store policy submission
    $userName = isset($_POST['user_name']) ? $_POST['user_name'] : 'Guest User';
    $userEmail = isset($_POST['user_email']) ? $_POST['user_email'] : 'guest@example.com';
    $policyType = isset($_POST['policy_type']) ? $_POST['policy_type'] : (!empty($inputUrl) ? 'url_policy' : 'privacy_policy');

    // Calculate total score
    $totalScore = 0;
    foreach ($found as $risk) {
        $totalScore += $risk['risk_level'];
    }
    $avgScore = count($found) > 0 ? min($totalScore / count($found), 100) : 0;

    // Determine risk level
    $riskLevel = 'safe';
    if ($avgScore >= 100) $riskLevel = 'high';
    elseif ($avgScore >= 70) $riskLevel = 'medium';
    elseif ($avgScore >= 30) $riskLevel = 'low';

    // Insert policy submission
    $submissionStmt = $pdo->prepare("INSERT INTO policy_submissions (user_name, user_email, policy_text, policy_type, total_score, risk_level, analysis_status) VALUES (?, ?, ?, ?, ?, ?, 'completed')");
    $submissionStmt->execute([$userName, $userEmail, $inputText, $policyType, round($avgScore), $riskLevel]);
    $submissionId = $pdo->lastInsertId();

    // Store detected risks
    foreach ($found as $risk) {
        $riskStmt = $pdo->prepare("INSERT INTO detected_risks (policy_submission_id, pattern_text, risk_type, risk_level, description) VALUES (?, ?, ?, ?, ?)");
        $riskStmt->execute([$submissionId, $risk['pattern'], 'keyword', $risk['risk_level'], $risk['description']]);
    }

    // Generate and store report
    $reportNumber = 'RPT-' . date('Ymd') . '-' . str_pad($submissionId, 4, '0', STR_PAD_LEFT);
    $riskSummary = count($found) > 0 ? "Found " . count($found) . " risky patterns with average score " . round($avgScore) . "%" : "No risky patterns found";
    $recommendations = $avgScore > 70 ? "High risk detected. Review and modify policy content." : "Policy appears safe with current analysis.";

    $reportStmt = $pdo->prepare("INSERT INTO user_reports (policy_submission_id, report_number, overall_score, risk_summary, recommendations) VALUES (?, ?, ?, ?, ?)");
    $reportStmt->execute([$submissionId, $reportNumber, round($avgScore), $riskSummary, $recommendations]);

    // Log bhi karo
    $logStmt = $pdo->prepare("INSERT INTO analysis_logs (input, result, type) VALUES (?, ?, 'policy')");
    $logStmt->execute([
        !empty($inputUrl) ? $inputUrl : $inputText,
        json_encode($found)
    ]);

    echo json_encode([
        'success' => true,
        'matches' => $found,
        'count' => count($found),
        'report_id' => $pdo->lastInsertId()
    ]);
    exit;
}

// Agar GET ya dusra method ho
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);

/* -------- Helper functions for URL analysis -------- */
function fetchUrl(string $url, int $timeout = 15): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'PolicyAnalyzerBot/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    return $resp ?: '';
}

function extractVisibleText(string $html): string {
    libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));

    $remove = ['script','style','noscript','iframe','header','footer'];
    foreach ($remove as $tag) {
        $nodes = $doc->getElementsByTagName($tag);
        for ($i = $nodes->length - 1; $i >= 0; $i--) {
            $node = $nodes->item($i);
            if ($node) $node->parentNode->removeChild($node);
        }
    }

    $body = $doc->getElementsByTagName('body')->item(0);
    $text = $body ? $body->textContent : $doc->textContent;
    return preg_replace('/\s+/', ' ', trim($text));
}
