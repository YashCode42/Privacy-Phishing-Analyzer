<?php
require_once 'db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <title>My Analysis Reports</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px #ccc; }
        h1 { color: #2c3e50; text-align: center; margin-bottom: 30px; }
        .report-card { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .report-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .report-number { font-size: 18px; font-weight: bold; color: #007bff; }
        .report-date { color: #6c757d; }
        .risk-score { font-size: 24px; font-weight: bold; padding: 10px; border-radius: 5px; color: white; }
        .score-high { background: #dc3545; }
        .score-medium { background: #fd7e14; }
        .score-low { background: #ffc107; }
        .score-safe { background: #28a745; }
        .download-btn { background: #28a745; color: white; padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .download-btn:hover { background: #218838; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .back-btn:hover { background: #5a6268; }
        .no-reports { text-align: center; color: #6c757d; font-style: italic; padding: 40px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.html" class="back-btn">← Back to Home</a>
        <h1>📊 My Analysis Reports</h1>
        
        <?php
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_email'])) {
                echo '<div class="no-reports">';
                echo '<h3>🔒 Login Required</h3>';
                echo '<p>Reports view karne ke liye aapko login karna hoga.</p>';
                echo '<a href="index.html" class="download-btn">Go to Login</a>';
                echo '</div>';
                exit;
            }
            
            // Get user's reports (only for logged-in users)
            $userEmail = $_SESSION['user_email'];
            $stmt = $pdo->prepare("
                SELECT r.*, ps.user_name, ps.policy_type, ps.submission_date
                FROM user_reports r
                JOIN policy_submissions ps ON r.policy_submission_id = ps.id
                WHERE ps.user_email = ?
                ORDER BY r.analysis_date DESC
            ");
            $stmt->execute([$userEmail]);
            
            $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($reports) > 0) {
                foreach ($reports as $report) {
                    $scoreClass = 'score-safe';
                    if ($report['overall_score'] >= 100) $scoreClass = 'score-high';
                    elseif ($report['overall_score'] >= 70) $scoreClass = 'score-medium';
                    elseif ($report['overall_score'] >= 30) $scoreClass = 'score-low';
                    
                    echo '<div class="report-card">';
                    echo '<div class="report-header">';
                    echo '<div>';
                    echo '<div class="report-number">' . htmlspecialchars($report['report_number']) . '</div>';
                    echo '<div class="report-date">' . date('F j, Y \a\t g:i A', strtotime($report['analysis_date'])) . '</div>';
                    echo '</div>';
                    echo '<div class="risk-score ' . $scoreClass . '">' . $report['overall_score'] . '%</div>';
                    echo '</div>';
                    
                    echo '<p><strong>Policy Type:</strong> ' . ucfirst(str_replace('_', ' ', $report['policy_type'])) . '</p>';
                    echo '<p><strong>Risk Summary:</strong> ' . htmlspecialchars($report['risk_summary']) . '</p>';
                    echo '<p><strong>Recommendations:</strong> ' . htmlspecialchars($report['recommendations']) . '</p>';
                    
                    echo '<div style="margin-top: 15px;">';
                    echo '<a href="download_report.php?report_id=' . $report['id'] . '" class="download-btn" target="_blank">📄 Download Report</a>';
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<div class="no-reports">';
                echo '<h3>No reports found</h3>';
                echo '<p>Analyze a privacy policy to generate your first report!</p>';
                echo '<a href="index.html" class="download-btn">Go to Analysis</a>';
                echo '</div>';
            }
            
        } catch (Exception $e) {
            echo '<div class="error">Error loading reports: ' . $e->getMessage() . '</div>';
        }
        ?>
    </div>
</body>
</html>
