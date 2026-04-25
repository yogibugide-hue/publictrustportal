<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';
require_once __DIR__ . '/backend/helpers/functions.php';
require_once __DIR__ . '/backend/helpers/validation.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit();
}

// Get user's reports
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$status = $_GET['status'] ?? 'all';

// Build query for user's reports
$whereConditions = ["user_id = ?"];
$params = [$_SESSION['user_id']];

if ($status !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

$whereClause = implode(' AND ', $whereConditions);

// Get total reports count
$countSql = "SELECT COUNT(*) as total FROM reports WHERE $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalReports = $countStmt->fetch()['total'];
$totalPages = ceil($totalReports / $limit);

// Get user's reports
$sql = "SELECT * FROM reports WHERE $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Get report statistics
$statsSql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
                SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
                SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
             FROM reports WHERE user_id = ?";
$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute([$_SESSION['user_id']]);
$stats = $statsStmt->fetch();

// Handle new report submission
$reportSuccess = '';
$reportError = '';
$showForm = isset($_GET['action']) && $_GET['action'] === 'new';

// Handle report view
$viewReport = null;
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $reportId = (int)$_GET['view'];
    $viewSql = "SELECT * FROM reports WHERE id = ? AND user_id = ?";
    $viewStmt = $pdo->prepare($viewSql);
    $viewStmt->execute([$reportId, $_SESSION['user_id']]);
    $viewReport = $viewStmt->fetch();
    
    if (!$viewReport) {
        header('Location: report.php');
        exit();
    }
}

// Handle edit report
$editReport = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $reportId = (int)$_GET['edit'];
    $editSql = "SELECT * FROM reports WHERE id = ? AND user_id = ?";
    $editStmt = $pdo->prepare($editSql);
    $editStmt->execute([$reportId, $_SESSION['user_id']]);
    $editReport = $editStmt->fetch();
    if ($editReport) {
        $showForm = true;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch($_POST['action']) {
            case 'save_report':
                $title = trim($_POST['title'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $reportType = $_POST['report_type'] ?? '';
                $incident_date = $_POST['incident_date'] ?? '';
                $location = trim($_POST['location'] ?? '');
                $anonymous = isset($_POST['anonymous']) ? 1 : 0;
                $reportStatus = $_POST['save_as'] ?? 'draft';
                
                // Validation
                $errors = [];
                if (empty($title)) $errors[] = 'Title is required';
                if (strlen($title) < 5) $errors[] = 'Title must be at least 5 characters';
                if (empty($content)) $errors[] = 'Report content is required';
                if (strlen($content) < 50) $errors[] = 'Report content must be at least 50 characters';
                if (empty($reportType)) $errors[] = 'Report type is required';
                
                if (empty($errors)) {
                    $insertSql = "INSERT INTO reports (user_id, title, content, type, incident_date, location, anonymous, status, created_at) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $insertStmt = $pdo->prepare($insertSql);
                    
                    if ($insertStmt->execute([$_SESSION['user_id'], $title, $content, $reportType, $incident_date, $location, $anonymous, $reportStatus])) {
                        $reportId = $pdo->lastInsertId();
                        if ($reportStatus === 'draft') {
                            header("Location: report.php?draft_saved=1");
                        } else {
                            header("Location: report.php?view=$reportId&success=1");
                        }
                        exit();
                    } else {
                        $reportError = 'Failed to save report. Please try again.';
                    }
                } else {
                    $reportError = implode(', ', $errors);
                }
                break;
                
            case 'update_report':
                $reportId = (int)$_POST['report_id'];
                $title = trim($_POST['title'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $reportType = $_POST['report_type'] ?? '';
                $incident_date = $_POST['incident_date'] ?? '';
                $location = trim($_POST['location'] ?? '');
                $anonymous = isset($_POST['anonymous']) ? 1 : 0;
                $reportStatus = $_POST['save_as'] ?? 'draft';
                
                // Verify ownership
                $checkSql = "SELECT id FROM reports WHERE id = ? AND user_id = ?";
                $checkStmt = $pdo->prepare($checkSql);
                $checkStmt->execute([$reportId, $_SESSION['user_id']]);
                
                if ($checkStmt->fetch()) {
                    $updateSql = "UPDATE reports SET title = ?, content = ?, type = ?, incident_date = ?, 
                                  location = ?, anonymous = ?, status = ?, updated_at = NOW() WHERE id = ?";
                    $updateStmt = $pdo->prepare($updateSql);
                    
                    if ($updateStmt->execute([$title, $content, $reportType, $incident_date, $location, $anonymous, $reportStatus, $reportId])) {
                        if ($reportStatus === 'draft') {
                            header("Location: report.php?draft_updated=1");
                        } else {
                            header("Location: report.php?view=$reportId&updated=1");
                        }
                        exit();
                    } else {
                        $reportError = 'Failed to update report.';
                    }
                } else {
                    $reportError = 'Unauthorized action.';
                }
                break;
                
            case 'delete_report':
                $reportId = (int)$_POST['report_id'];
                $checkSql = "SELECT id FROM reports WHERE id = ? AND user_id = ?";
                $checkStmt = $pdo->prepare($checkSql);
                $checkStmt->execute([$reportId, $_SESSION['user_id']]);
                
                if ($checkStmt->fetch()) {
                    $deleteSql = "DELETE FROM reports WHERE id = ?";
                    $deleteStmt = $pdo->prepare($deleteSql);
                    $deleteStmt->execute([$reportId]);
                    header("Location: report.php?deleted=1");
                    exit();
                }
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="File detailed reports about police incidents. Your reports help us advocate for accountability and reform.">
    <title>Incident Reports - Police Reform Initiative</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .navbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            text-decoration: none;
        }
        
        .nav-links a {
            margin-left: 2rem;
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }
        
        .nav-links a:hover, .nav-links a.active {
            color: #667eea;
        }
        
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8rem 2rem 4rem;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .page-header p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .container {
            max-width: 1400px;
            margin: -2rem auto 0;
            padding: 0 2rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        /* Report Layout */
        .reports-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        /* Report Form */
        .report-form-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .report-form-card h2 {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }
        
        .form-group input, 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input {
            width: auto;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #e0e7ff;
            color: #667eea;
        }
        
        .btn-danger {
            background: #fee;
            color: #e74c3c;
        }
        
        .btn-primary:hover, .btn-secondary:hover {
            transform: translateY(-2px);
        }
        
        .btn-danger:hover {
            background: #e74c3c;
            color: white;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        /* Filters */
        .filters-bar {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap