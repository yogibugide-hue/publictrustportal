<?php
/**
 * Report Helper Functions
 * Utility functions for handling reports in the Police Reform Website
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Generate a unique report ID
 */
function generateReportId() {
    return 'RPT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Validate report data before submission
 */
function validateReportData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors['title'] = 'Report title is required';
    } elseif (strlen($data['title']) < 5) {
        $errors['title'] = 'Report title must be at least 5 characters';
    } elseif (strlen($data['title']) > 255) {
        $errors['title'] = 'Report title cannot exceed 255 characters';
    }
    
    if (empty($data['content'])) {
        $errors['content'] = 'Report content is required';
    } elseif (strlen($data['content']) < 50) {
        $errors['content'] = 'Report content must be at least 50 characters';
    } elseif (strlen($data['content']) > 10000) {
        $errors['content'] = 'Report content cannot exceed 10,000 characters';
    }
    
    if (empty($data['type'])) {
        $errors['type'] = 'Report type is required';
    }
    
    $validTypes = ['misconduct', 'excessive_force', 'discrimination', 'corruption', 'other'];
    if (!empty($data['type']) && !in_array($data['type'], $validTypes)) {
        $errors['type'] = 'Invalid report type';
    }
    
    if (!empty($data['incident_date']) && !strtotime($data['incident_date'])) {
        $errors['incident_date'] = 'Invalid incident date format';
    }
    
    if (!empty($data['incident_date']) && strtotime($data['incident_date']) > time()) {
        $errors['incident_date'] = 'Incident date cannot be in the future';
    }
    
    if (!empty($data['location']) && strlen($data['location']) > 255) {
        $errors['location'] = 'Location cannot exceed 255 characters';
    }
    
    return $errors;
}

/**
 * Get report status badge HTML
 */
function getReportStatusBadge($status) {
    $badges = [
        'draft' => '<span class="status-badge status-draft">📝 Draft</span>',
        'submitted' => '<span class="status-badge status-submitted">⏳ Under Review</span>',
        'reviewed' => '<span class="status-badge status-reviewed">✓ Reviewed</span>',
        'archived' => '<span class="status-badge status-archived">📦 Archived</span>'
    ];
    
    return $badges[$status] ?? '<span class="status-badge">' . ucfirst($status) . '</span>';
}

/**
 * Get report type badge HTML
 */
function getReportTypeBadge($type) {
    $badges = [
        'misconduct' => '<span class="type-badge type-misconduct">👮 Police Misconduct</span>',
        'excessive_force' => '<span class="type-badge type-excessive">💪 Excessive Force</span>',
        'discrimination' => '<span class="type-badge type-discrimination">⚖️ Discrimination</span>',
        'corruption' => '<span class="type-badge type-corruption">💰 Corruption</span>',
        'other' => '<span class="type-badge type-other">📋 Other</span>'
    ];
    
    return $badges[$type] ?? '<span class="type-badge">' . ucfirst(str_replace('_', ' ', $type)) . '</span>';
}

/**
 * Get report type label
 */
function getReportTypeLabel($type) {
    $labels = [
        'misconduct' => 'Police Misconduct',
        'excessive_force' => 'Excessive Force',
        'discrimination' => 'Discrimination',
        'corruption' => 'Corruption',
        'other' => 'Other'
    ];
    
    return $labels[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

/**
 * Get report statistics for a user
 */
function getUserReportStats($pdo, $userId) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
                SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived,
                SUM(CASE WHEN type = 'misconduct' THEN 1 ELSE 0 END) as misconduct,
                SUM(CASE WHEN type = 'excessive_force' THEN 1 ELSE 0 END) as excessive_force,
                SUM(CASE WHEN type = 'discrimination' THEN 1 ELSE 0 END) as discrimination,
                SUM(CASE WHEN type = 'corruption' THEN 1 ELSE 0 END) as corruption
            FROM reports WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Get all report statistics (for admin dashboard)
 */
function getAllReportStats($pdo) {
    $sql = "SELECT 
                COUNT(*) as total_reports,
                COUNT(DISTINCT user_id) as total_reporters,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as pending_review,
                SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_reports,
                SUM(CASE WHEN type = 'misconduct' THEN 1 ELSE 0 END) as misconduct_reports,
                SUM(CASE WHEN type = 'excessive_force' THEN 1 ELSE 0 END) as excessive_force_reports,
                SUM(CASE WHEN type = 'discrimination' THEN 1 ELSE 0 END) as discrimination_reports,
                SUM(CASE WHEN anonymous = 1 THEN 1 ELSE 0 END) as anonymous_reports
            FROM reports";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetch();
}

/**
 * Get recent reports
 */
function getRecentReports($pdo, $limit = 10, $status = null) {
    $sql = "SELECT r.*, u.name as reporter_name 
            FROM reports r 
            LEFT JOIN users u ON r.user_id = u.id";
    
    if ($status) {
        $sql .= " WHERE r.status = :status";
        $stmt = $pdo->prepare($sql . " ORDER BY r.created_at DESC LIMIT :limit");
        $stmt->bindParam(':status', $status);
    } else {
        $stmt = $pdo->prepare($sql . " ORDER BY r.created_at DESC LIMIT :limit");
    }
    
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Search reports
 */
function searchReports($pdo, $keyword, $userId = null) {
    $sql = "SELECT * FROM reports WHERE (title LIKE :keyword OR content LIKE :keyword)";
    $params = [':keyword' => "%$keyword%"];
    
    if ($userId) {
        $sql .= " AND user_id = :user_id";
        $params[':user_id'] = $userId;
    }
    
    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Export report to CSV
 */
function exportReportToCsv($reports) {
    $filename = 'reports_export_' . date('Y-m-d') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, ['ID', 'Title', 'Type', 'Status', 'Location', 'Incident Date', 'Created At', 'Content']);
    
    // Add data
    foreach ($reports as $report) {
        fputcsv($output, [
            $report['id'],
            $report['title'],
            getReportTypeLabel($report['type']),
            $report['status'],
            $report['location'],
            $report['incident_date'],
            $report['created_at'],
            strip_tags($report['content'])
        ]);
    }
    
    fclose($output);
    exit();
}

/**
 * Send report confirmation email
 */
function sendReportConfirmation($email, $reportId, $title) {
    $subject = "Report Received: " . $title;
    $message = "
    <html>
    <body>
        <h2>Thank You for Submitting Your Report</h2>
        <p>Dear Reporter,</p>
        <p>We have received your report <strong>" . htmlspecialchars($title) . "</strong> (ID: " . $reportId . ").</p>
        <p>Our team will review your report and may contact you if additional information is needed.</p>
        <p>You can track the status of your report by logging into your account.</p>
        <br>
        <p>Thank you for helping us advocate for police accountability and reform.</p>
        <p><strong>Police Reform Initiative Team</strong></p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: reports@police-reform.org" . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

/**
 * Add note to report (admin function)
 */
function addReportNote($pdo, $reportId, $note, $adminId) {
    $sql = "INSERT INTO report_notes (report_id, admin_id, note, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$reportId, $adminId, $note]);
}

/**
 * Get report notes
 */
function getReportNotes($pdo, $reportId) {
    $sql = "SELECT n.*, u.name as admin_name 
            FROM report_notes n 
            JOIN users u ON n.admin_id = u.id 
            WHERE n.report_id = ? 
            ORDER BY n.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reportId]);
    return $stmt->fetchAll();
}

/**
 * Update report status
 */
function updateReportStatus($pdo, $reportId, $status, $adminId = null) {
    $sql = "UPDATE reports SET status = :status, updated_at = NOW() WHERE id = :id";
    $params = [':status' => $status, ':id' => $reportId];
    
    if ($adminId) {
        $sql .= ", reviewed_by = :admin_id, reviewed_at = NOW()";
        $params[':admin_id'] = $adminId;
    }
    
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

/**
 * Get report by ID with verification
 */
function getReportById($pdo, $reportId, $userId = null) {
    $sql = "SELECT r.*, u.name as reporter_name, u.email as reporter_email 
            FROM reports r 
            LEFT JOIN users u ON r.user_id = u.id 
            WHERE r.id = ?";
    
    if ($userId) {
        $sql .= " AND (r.user_id = ? OR ? IN (SELECT id FROM users WHERE role = 'admin'))";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$reportId, $userId, $userId]);
    } else {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$reportId]);
    }
    
    return $stmt->fetch();
}

/**
 * Delete old draft reports (older than 30 days)
 */
function cleanupOldDrafts($pdo) {
    $sql = "DELETE FROM reports WHERE status = 'draft' AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute();
}

/**
 * Get report type distribution for charts
 */
function getReportTypeDistribution($pdo) {
    $sql = "SELECT type, COUNT(*) as count FROM reports GROUP BY type";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get monthly report trends
 */
function getMonthlyReportTrends($pdo, $months = 6) {
    $sql = "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed
            FROM reports 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$months]);
    return $stmt->fetchAll();
}

/**
 * Validate file attachment for report
 */
function validateReportAttachment($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $maxSize = 5242880; // 5MB
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'error' => 'File upload error'];
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['valid' => false, 'error' => 'Invalid file type. Allowed: JPG, PNG, GIF, PDF'];
    }
    
    if ($file['size'] > $maxSize) {
        return ['valid' => false, 'error' => 'File too large. Maximum size: 5MB'];
    }
    
    return ['valid' => true];
}

/**
 * Upload report attachment
 */
function uploadReportAttachment($file, $reportId) {
    $validation = validateReportAttachment($file);
    if (!$validation['valid']) {
        return $validation;
    }
    
    $uploadDir = UPLOADS_PATH . '/reports/' . $reportId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['valid' => true, 'filename' => $filename, 'path' => $filepath];
    }
    
    return ['valid' => false, 'error' => 'Failed to upload file'];
}

/**
 * Get report attachments
 */
function getReportAttachments($pdo, $reportId) {
    $sql = "SELECT * FROM report_attachments WHERE report_id = ? ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reportId]);
    return $stmt->fetchAll();
}

/**
 * Save report attachment record
 */
function saveReportAttachment($pdo, $reportId, $filename, $originalName, $fileType, $fileSize) {
    $sql = "INSERT INTO report_attachments (report_id, filename, original_name, file_type, file_size, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$reportId, $filename, $originalName, $fileType, $fileSize]);
}

/**
 * Get report timeline events
 */
function getReportTimeline($pdo, $reportId) {
    $timeline = [];
    
    // Get report creation event
    $sql = "SELECT created_at as date, 'created' as type, 'Report Created' as title 
            FROM reports WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reportId]);
    $timeline[] = $stmt->fetch();
    
    // Get status changes
    $sql = "SELECT changed_at as date, 'status_change' as type, 
            CONCAT('Status changed to ', new_status) as title 
            FROM report_status_history WHERE report_id = ? ORDER BY changed_at";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$reportId]);
    $timeline = array_merge($timeline, $stmt->fetchAll());
    
    // Sort by date
    usort($timeline, function($a, $b) {
        return strtotime($a['date']) - strtotime($b['date']);
    });
    
    return $timeline;
}

/**
 * Check if user can edit report
 */
function canEditReport($report, $userId, $userRole) {
    if ($userRole === 'admin') return true;
    return $report['user_id'] == $userId && $report['status'] === 'draft';
}

/**
 * Get report priority based on type and content
 */
function calculateReportPriority($type, $content) {
    $priority = 'medium';
    
    $highPriorityKeywords = ['assault', 'shooting', 'deadly force', 'death', 'kill', 'brutality', 'severe'];
    $lowPriorityKeywords = ['suggestion', 'feedback', 'question', 'clarification'];
    
    $contentLower = strtolower($content);
    
    foreach ($highPriorityKeywords as $keyword) {
        if (strpos($contentLower, $keyword) !== false) {
            $priority = 'high';
            break;
        }
    }
    
    foreach ($lowPriorityKeywords as $keyword) {
        if (strpos($contentLower, $keyword) !== false && $priority !== 'high') {
            $priority = 'low';
            break;
        }
    }
    
    if ($type === 'excessive_force') {
        $priority = 'high';
    }
    
    return $priority;
}
?>