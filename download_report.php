<?php
require_once 'db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_email'])) {
    die('🔒 Login required to download reports. Please login first.');
}

if (!isset($_GET['report_id']) || empty($_GET['report_id'])) {
    die('Report ID required');
}

$reportId = $_GET['report_id'];

try {
    // Get report details and verify user ownership
    $stmt = $pdo->prepare("
        SELECT r.*, ps.user_name, ps.user_email, ps.policy_type, ps.submission_date, ps.total_score
        FROM user_reports r
        JOIN policy_submissions ps ON r.policy_submission_id = ps.id
        WHERE r.id = ? AND ps.user_email = ?
    ");
    $stmt->execute([$reportId, $_SESSION['user_email']]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$report) {
        die('Report not found or you do not have permission to access it.');
    }
    
    // Get detected risks
    $stmt = $pdo->prepare("
        SELECT * FROM detected_risks 
        WHERE policy_submission_id = ? 
        ORDER BY risk_level DESC
    ");
    $stmt->execute([$report['policy_submission_id']]);
    $risks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate HTML report
    $html = generateReportHTML($report, $risks);
    
    // Convert to PDF using TCPDF or similar library
    // For now, we'll create an HTML file that can be printed
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="Report-' . $report['report_number'] . '.html"');
    
    echo $html;
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}

function generateReportHTML($report, $risks) {
    $html = '
    <!DOCTYPE html>
    <html lang="hi">
    <head>
        <meta charset="UTF-8">
        <title>Policy Analysis Report - ' . $report['report_number'] . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
            .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
            .report-info { background: #f5f5f5; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .risk-summary { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .recommendations { background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .risks-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .risks-table th, .risks-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            .risks-table th { background: #f2f2f2; }
            .high-risk { background: #ffebee; }
            .medium-risk { background: #fff3e0; }
            .low-risk { background: #f3e5f5; }
            .safe { background: #e8f5e8; }
            .print-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 20px 0; }
            @media print { .print-btn { display: none; } }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>🔒 Privacy Policy Analysis Report</h1>
            <h2>Report Number: ' . $report['report_number'] . '</h2>
            <p>Generated on: ' . date('F j, Y \a\t g:i A', strtotime($report['analysis_date'])) . '</p>
        </div>
        
        <button class="print-btn" onclick="window.print()">🖨️ Print Report</button>
        
        <div class="report-info">
            <h3>📋 Report Information</h3>
            <p><strong>User Name:</strong> ' . htmlspecialchars($report['user_name']) . '</p>
            <p><strong>User Email:</strong> ' . htmlspecialchars($report['user_email']) . '</p>
            <p><strong>Policy Type:</strong> ' . ucfirst(str_replace('_', ' ', $report['policy_type'])) . '</p>
            <p><strong>Submission Date:</strong> ' . date('F j, Y \a\t g:i A', strtotime($report['submission_date'])) . '</p>
            <p><strong>Overall Risk Score:</strong> <span style="font-size: 18px; font-weight: bold; color: ' . getRiskColor($report['overall_score']) . ';">' . $report['overall_score'] . '%</span></p>
        </div>
        
        <div class="risk-summary">
            <h3>⚠️ Risk Summary</h3>
            <p>' . htmlspecialchars($report['risk_summary']) . '</p>
        </div>
        
        <div class="recommendations">
            <h3>💡 Recommendations</h3>
            <p>' . htmlspecialchars($report['recommendations']) . '</p>
        </div>
        
        <h3>🔍 Detected Risks</h3>';
    
    if (count($risks) > 0) {
        $html .= '
        <table class="risks-table">
            <thead>
                <tr>
                    <th>Pattern</th>
                    <th>Risk Type</th>
                    <th>Risk Level</th>
                    <th>Description</th>
                    <th>Confidence</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($risks as $risk) {
            $riskClass = getRiskClass($risk['risk_level']);
            $html .= '
                <tr class="' . $riskClass . '">
                    <td><strong>' . htmlspecialchars($risk['pattern_text']) . '</strong></td>
                    <td>' . ucfirst($risk['risk_type']) . '</td>
                    <td>' . $risk['risk_level'] . '%</td>
                    <td>' . htmlspecialchars($risk['description'] ?? 'No description') . '</td>
                    <td>' . $risk['confidence_score'] . '%</td>
                </tr>';
        }
        
        $html .= '
            </tbody>
        </table>';
    } else {
        $html .= '<p style="color: green; font-weight: bold;">✅ No risks detected in this policy.</p>';
    }
    
    $html .= '
        <div style="margin-top: 40px; padding: 20px; border-top: 1px solid #ddd; text-align: center; color: #666;">
            <p><strong>Report generated by Privacy Policy & Phishing Analyzer</strong></p>
            <p>This report is for informational purposes only and should not be considered as legal advice.</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

function getRiskColor($score) {
    if ($score >= 100) return '#d32f2f'; // Red
    if ($score >= 70) return '#f57c00'; // Orange
    if ($score >= 30) return '#fbc02d'; // Yellow
    return '#388e3c'; // Green
}

function getRiskClass($score) {
    if ($score >= 100) return 'high-risk';
    if ($score >= 70) return 'medium-risk';
    if ($score >= 30) return 'low-risk';
    return 'safe';
}
?>
