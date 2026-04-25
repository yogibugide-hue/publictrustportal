<?php

require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';
require_once __DIR__ . '/backend/helpers/functions.php';
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/models/Issue.php';

// Initialize Issue model
$issueModel = new Issue($pdo);

// Get filter parameters
$category = $_GET['category'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$sort = $_GET['sort'] ?? 'latest';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Build filters array
$filters = [];
if ($category !== 'all') $filters['category'] = $category;
if ($status !== 'all') $filters['status'] = $status;

// Get sorting
$orderBy = match($sort) {
    'popular' => 'upvotes DESC',
    'active' => 'updated_at DESC',
    default => 'created_at DESC'
};

// Get issues with filters
$sql = "SELECT i.*, u.name as author_name, u.avatar,
        (SELECT COUNT(*) FROM comments WHERE issue_id = i.id) as comment_count
        FROM issues i
        JOIN users u ON i.user_id = u.id
        WHERE 1=1";
$params = [];

if ($category !== 'all') {
    $sql .= " AND i.category = ?";
    $params[] = $category;
}

if ($status !== 'all') {
    $sql .= " AND i.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY $orderBy LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll();

// Get total count for pagination
$countSql = "SELECT COUNT(*) as total FROM issues i WHERE 1=1";
$countParams = [];
if ($category !== 'all') {
    $countSql .= " AND i.category = ?";
    $countParams[] = $category;
}
if ($status !== 'all') {
    $countSql .= " AND i.status = ?";
    $countParams[] = $status;
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$totalIssues = $countStmt->fetch()['total'];
$totalPages = ceil($totalIssues / $limit);

// Get categories with counts
$catSql = "SELECT category, COUNT(*) as count FROM issues GROUP BY category";
$categories = $pdo->query($catSql)->fetchAll();

// Get statuses with counts
$statusSql = "SELECT status, COUNT(*) as count FROM issues GROUP BY status";
$statuses = $pdo->query($statusSql)->fetchAll();

// Handle new issue submission
$issueSuccess = '';
$issueError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'report_issue') {
    if (!isLoggedIn()) {
        $issueError = 'Please login to report an issue';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $issueCategory = $_POST['category'] ?? '';
        $location = trim($_POST['location'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        
        // Validation
        $errors = [];
        if (empty($title)) $errors[] = 'Title is required';
        if (strlen($title) < 5) $errors[] = 'Title must be at least 5 characters';
        if (empty($description)) $errors[] = 'Description is required';
        if (strlen($description) < 20) $errors[] = 'Description must be at least 20 characters';
        if (empty($issueCategory)) $errors[] = 'Category is required';
        
        if (empty($errors)) {
            $insertSql = "INSERT INTO issues (user_id, title, description, category, location, priority, status, created_at, updated_at) 
                          VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())";
            $insertStmt = $pdo->prepare($insertSql);
            
            if ($insertStmt->execute([$_SESSION['user_id'], $title, $description, $issueCategory, $location, $priority])) {
                $issueSuccess = 'Your issue has been reported successfully! Our team will review it shortly.';
                // Clear form
                $_POST = [];
            } else {
                $issueError = 'Failed to report issue. Please try again.';
            }
        } else {
            $issueError = implode(', ', $errors);
        }
    }
}

// Handle vote via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_issue_id']) && isLoggedIn()) {
    $issueId = (int)$_POST['vote_issue_id'];
    $voteType = $_POST['vote_type'] ?? 'upvote';
    
    // Check if already voted
    $checkSql = "SELECT * FROM votes WHERE user_id = ? AND issue_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$_SESSION['user_id'], $issueId]);
    $existing = $checkStmt->fetch();
    
    if ($existing) {
        if ($existing['vote_type'] === $voteType) {
            // Remove vote
            $deleteSql = "DELETE FROM votes WHERE id = ?";
            $deleteStmt = $pdo->prepare($deleteSql);
            $deleteStmt->execute([$existing['id']]);
        } else {
            // Change vote
            $updateSql = "UPDATE votes SET vote_type = ? WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$voteType, $existing['id']]);
        }
    } else {
        // New vote
        $insertSql = "INSERT INTO votes (user_id, issue_id, vote_type) VALUES (?, ?, ?)";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([$_SESSION['user_id'], $issueId, $voteType]);
    }
    
    // Update issue vote counts
    $updateIssueSql = "UPDATE issues SET 
                       upvotes = (SELECT COUNT(*) FROM votes WHERE issue_id = ? AND vote_type = 'upvote'),
                       downvotes = (SELECT COUNT(*) FROM votes WHERE issue_id = ? AND vote_type = 'downvote')
                       WHERE id = ?";
    $updateStmt = $pdo->prepare($updateIssueSql);
    $updateStmt->execute([$issueId, $issueId, $issueId]);
    
    // Get updated counts
    $countSql = "SELECT upvotes, downvotes FROM issues WHERE id = ?";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([$issueId]);
    $counts = $countStmt->fetch();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'upvotes' => $counts['upvotes'], 'downvotes' => $counts['downvotes']]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Report and track police-related issues. Join the conversation and help bring accountability to law enforcement.">
    <title>Report Issues - Police Reform Initiative</title>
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
        
        .issues-layout {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
        }
        
        /* Report Issue Card */
        .report-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .report-card h2 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-toggle-form {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .issue-form {
            display: none;
            margin-top: 1.5rem;
        }
        
        .issue-form.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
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
        }
        
        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #e0e7ff;
            color: #667eea;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        /* Filters Bar */
        .filters-bar {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: space-between;
            align-items: center;
        }
        
        .filter-group {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 0.5rem 1rem;
            background: #f0f2f5;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: #666;
        }
        
        .filter-btn.active, .filter-btn:hover {
            background: #667eea;
            color: white;
        }
        
        .sort-select {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        /* Issue Cards */
        .issue-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .issue-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .issue-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .issue-author {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .author-info h4 {
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }
        
        .issue-date {
            font-size: 0.75rem;
            color: #999;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending { background: #ffeaa7; color: #d63031; }
        .status-reviewing { background: #dfe6e9; color: #0984e3; }
        .status-investigating { background: #74b9ff; color: #2d3436; }
        .status-resolved { background: #55efc4; color: #00b894; }
        .status-closed { background: #b2bec3; color: #2d3436; }
        
        .issue-title {
            font-size: 1.2rem;
            margin-bottom: 0.75rem;
        }
        
        .issue-title a {
            text-decoration: none;
            color: #333;
        }
        
        .issue-title a:hover {
            color: #667eea;
        }
        
        .issue-description {
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .issue-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: #999;
        }
        
        .issue-actions {
            display: flex;
            gap: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .vote-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: color 0.3s;
            color: #666;
        }
        
        .vote-btn:hover {
            color: #667eea;
        }
        
        .vote-btn.upvoted { color: #27ae60; }
        .vote-btn.downvoted { color: #e74c3c; }
        
        .comment-btn, .share-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
        }
        
        .comment-btn:hover, .share-btn:hover {
            color: #667eea;
        }
        
        /* Sidebar */
        .sidebar-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .sidebar-title {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #667eea;
            display: inline-block;
        }
        
        .category-list, .status-list {
            list-style: none;
        }
        
        .category-list li, .status-list li {
            margin-bottom: 0.75rem;
        }
        
        .category-list a, .status-list a {
            display: flex;
            justify-content: space-between;
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }
        
        .category-list a:hover, .status-list a:hover,
        .category-list a.active, .status-list a.active {
            color: #667eea;
        }
        
        .count {
            color: #999;
            font-size: 0.85rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-decoration: none;
            color: #666;
            transition: all 0.3s;
        }
        
        .page-link:hover, .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .footer {
            background: #2d3436;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        @media (max-width: 968px) {
            .issues-layout {
                grid-template-columns: 1fr;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-links {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .nav-links a {
                margin: 0 0.75rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="logo">Police Reform Initiative</a>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="issues.php" class="active">Issues</a>
            <a href="reforms.php">Reforms</a>
            <a href="community.php">Community</a>
            <a href="contact.php">Contact</a>
            <?php if(isLoggedIn()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </nav>
    
    <section class="page-header">
        <h1>Report Police-Related Issues</h1>
        <p>Share your concerns, track progress, and help bring accountability to law enforcement</p>
    </section>
    
    <div class="container">
        <div class="issues-layout">
            <!-- Main Content -->
            <div>
                <!-- Report Issue Card -->
                <div class="report-card">
                    <h2>
                        <span>📝</span> 
                        Report an Issue
                        <button class="btn-toggle-form" onclick="toggleIssueForm()">+ New Report</button>
                    </h2>
                    <div id="issueForm" class="issue-form">
                        <?php if($issueSuccess): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($issueSuccess); ?></div>
                        <?php endif; ?>
                        <?php if($issueError): ?>
                            <div class="alert alert-error"><?php echo htmlspecialchars($issueError); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="report_issue">
                            <div class="form-group">
                                <label for="title">Issue Title *</label>
                                <input type="text" id="title" name="title" placeholder="Brief summary of the issue" required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="category">Category *</label>
                                    <select id="category" name="category" required>
                                        <option value="">Select category</option>
                                        <option value="police_conduct">Police Conduct</option>
                                        <option value="excessive_force">Excessive Force</option>
                                        <option value="discrimination">Discrimination</option>
                                        <option value="lack_accountability">Lack of Accountability</option>
                                        <option value="equipment">Equipment Issues</option>
                                        <option value="training">Training Issues</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="priority">Priority Level</label>
                                    <select id="priority" name="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="location">Location (Optional)</label>
                                <input type="text" id="location" name="location" placeholder="City, State, or specific location">
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description *</label>
                                <textarea id="description" name="description" rows="5" 
                                          placeholder="Provide detailed information about the issue..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Report</button>
                            <button type="button" class="btn btn-secondary" onclick="toggleIssueForm()">Cancel</button>
                        </form>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters-bar">
                    <div class="filter-group">
                        <strong>Category:</strong>
                        <a href="?category=all&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                           class="filter-btn <?php echo $category === 'all' ? 'active' : ''; ?>">All</a>
                        <?php foreach($categories as $cat): ?>
                            <a href="?category=<?php echo urlencode($cat['category']); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                               class="filter-btn <?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="filter-group">
                        <strong>Status:</strong>
                        <a href="?status=all&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>" 
                           class="filter-btn <?php echo $status === 'all' ? 'active' : ''; ?>">All</a>
                        <?php foreach($statuses as $stat): ?>
                            <a href="?status=<?php echo urlencode($stat['status']); ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>" 
                               class="filter-btn <?php echo $status === $stat['status'] ? 'active' : ''; ?>">
                                <?php echo ucfirst($stat['status']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <div>
                        <select class="sort-select" onchange="window.location.href=this.value">
                            <option value="?sort=latest&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
                                    <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                            <option value="?sort=popular&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
                                    <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            <option value="?sort=active&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
                                    <?php echo $sort === 'active' ? 'selected' : ''; ?>>Most Active</option>
                        </select>
                    </div>
                </div>
                
                <!-- Issues List -->
                <?php if(empty($issues)): ?>
                    <div class="issue-card" style="text-align: center; padding: 3rem;">
                        <p>No issues reported yet. Be the first to report an issue!</p>
                    </div>
                <?php else: ?>
                    <?php foreach($issues as $issue): ?>
                        <div class="issue-card" data-issue-id="<?php echo $issue['id']; ?>">
                            <div class="issue-header">
                                <div class="issue-author">
                                    <div class="author-avatar">
                                        <?php echo strtoupper(substr($issue['author_name'], 0, 1)); ?>
                                    </div>
                                    <div class="author-info">
                                        <h4><?php echo htmlspecialchars($issue['author_name']); ?></h4>
                                        <div class="issue-date"><?php echo timeAgo($issue['created_at']); ?></div>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $issue['status']; ?>">
                                    <?php echo ucfirst($issue['status']); ?>
                                </span>
                            </div>
                            
                            <h3 class="issue-title">
                                <a href="issue-details.php?id=<?php echo $issue['id']; ?>">
                                    <?php echo htmlspecialchars($issue['title']); ?>
                                </a>
                            </h3>
                            
                            <div class="issue-description">
                                <?php echo nl2br(htmlspecialchars(substr($issue['description'], 0, 200))); ?>
                                <?php if(strlen($issue['description']) > 200): ?>
                                    <a href="issue-details.php?id=<?php echo $issue['id']; ?>" style="color: #667eea;">... read more</a>
                                <?php endif; ?>
                            </div>
                            
                            <div class="issue-meta">
                                <div class="meta-item">📍 <?php echo htmlspecialchars($issue['location'] ?: 'Location not specified'); ?></div>
                                <div class="meta-item">📁 <?php echo ucfirst(str_replace('_', ' ', $issue['category'])); ?></div>
                                <div class="meta-item">⚡ Priority: <?php echo ucfirst($issue['priority']); ?></div>
                            </div>
                            
                            <div class="issue-actions">
                                <div class="vote-btn upvote-btn" data-issue-id="<?php echo $issue['id']; ?>" data-vote="upvote">
                                    <span>👍</span>
                                    <span class="upvote-count"><?php echo $issue['upvotes']; ?></span>
                                </div>
                                <div class="vote-btn downvote-btn" data-issue-id="<?php echo $issue['id']; ?>" data-vote="downvote">
                                    <span>👎</span>
                                    <span class="downvote-count"><?php echo $issue['downvotes']; ?></span>
                                </div>
                                <div class="comment-btn" onclick="window.location.href='issue-details.php?id=<?php echo $issue['id']; ?>#comments'">
                                    <span>💬</span>
                                    <span><?php echo $issue['comment_count']; ?> comments</span>
                                </div>
                                <div class="share-btn" onclick="shareIssue(<?php echo $issue['id']; ?>)">
                                    <span>🔗</span>
                                    <span>Share</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Pagination -->
                    <?php if($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                                   class="page-link">Previous</a>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="page-link active"><?php echo $i; ?></span>
                                <?php elseif($i >= $page-2 && $i <= $page+2): ?>
                                    <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                                       class="page-link"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $totalPages): ?>
                                <a href="?page=<?php echo $page+1; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sort); ?>" 
                                   class="page-link">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div>
                <!-- Categories -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">Categories</h3>
                    <ul class="category-list">
                        <li>
                            <a href="?category=all&status=<?php echo urlencode($status); ?>" 
                               class="<?php echo $category === 'all' ? 'active' : ''; ?>">
                                All Categories
                                <span class="count">(<?php echo array_sum(array_column($categories, 'count')); ?>)</span>
                            </a>
                        </li>
                        <?php foreach($categories as $cat): ?>
                            <li>
                                <a href="?category=<?php echo urlencode($cat['category']); ?>&status=<?php echo urlencode($status); ?>" 
                                   class="<?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?>
                                    <span class="count">(<?php echo $cat['count']; ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Status -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">Status</h3>
                    <ul class="status-list">
                        <li>
                            <a href="?status=all&category=<?php echo urlencode($category); ?>" 
                               class="<?php echo $status === 'all' ? 'active' : ''; ?>">
                                All Status
                                <span class="count">(<?php echo array_sum(array_column($statuses, 'count')); ?>)</span>
                            </a>
                        </li>
                        <?php foreach($statuses as $stat): ?>
                            <li>
                                <a href="?status=<?php echo urlencode($stat['status']); ?>&category=<?php echo urlencode($category); ?>" 
                                   class="<?php echo $status === $stat['status'] ? 'active' : ''; ?>">
                                    <?php echo ucfirst($stat['status']); ?>
                                    <span class="count">(<?php echo $stat['count']; ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Reporting Tips -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">💡 Reporting Tips</h3>
                    <ul style="list-style: none; margin-top: 1rem;">
                        <li style="margin-bottom: 0.75rem;">✓ Be specific and factual</li>
                        <li style="margin-bottom: 0.75rem;">✓ Include dates and locations</li>
                        <li style="margin-bottom: 0.75rem;">✓ Provide evidence if available</li>
                        <li style="margin-bottom: 0.75rem;">✓ Respect privacy of others</li>
                        <li style="margin-bottom: 0.75rem;">✓ Avoid inflammatory language</li>
                    </ul>
                </div>
                
                <!-- Resources -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">📚 Resources</h3>
                    <ul style="list-style: none; margin-top: 1rem;">
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Know Your Rights Guide</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">How to File a Complaint</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Legal Assistance Directory</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Victim Support Services</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </