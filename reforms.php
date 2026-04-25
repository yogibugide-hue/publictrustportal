<?php

require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';
require_once __DIR__ . '/backend/helpers/functions.php';
require_once __DIR__ . '/backend/config/database.php';


// Get filter parameters
$category = $_GET['category'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 9;
$offset = ($page - 1) * $limit;

// Build query for reform proposals
$whereConditions = ["1=1"];
$params = [];

if ($category !== 'all') {
    $whereConditions[] = "category = ?";
    $params[] = $category;
}

if ($status !== 'all') {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

$whereClause = implode(' AND ', $whereConditions);

// Get total reforms count
$countSql = "SELECT COUNT(*) as total FROM reform_proposals WHERE $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalReforms = $countStmt->fetch()['total'];
$totalPages = ceil($totalReforms / $limit);

// Get reforms
$sql = "SELECT r.*, u.name as proposer_name, u.avatar,
        (SELECT COUNT(*) FROM reform_supporters WHERE reform_id = r.id) as supporter_count,
        (SELECT COUNT(*) FROM reform_comments WHERE reform_id = r.id) as comment_count
        FROM reform_proposals r
        JOIN users u ON r.user_id = u.id
        WHERE $whereClause
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reforms = $stmt->fetchAll();

// Get categories with counts
$catSql = "SELECT category, COUNT(*) as count FROM reform_proposals GROUP BY category";
$categories = $pdo->query($catSql)->fetchAll();

// Get statuses with counts
$statusSql = "SELECT status, COUNT(*) as count FROM reform_proposals GROUP BY status";
$statuses = $pdo->query($statusSql)->fetchAll();

// Get featured reforms (most supported)
$featuredSql = "SELECT r.*, u.name as proposer_name,
                (SELECT COUNT(*) FROM reform_supporters WHERE reform_id = r.id) as supporter_count
                FROM reform_proposals r
                JOIN users u ON r.user_id = u.id
                WHERE r.status = 'active'
                ORDER BY supporter_count DESC
                LIMIT 3";
$featuredReforms = $pdo->query($featuredSql)->fetchAll();

// Get success stories (implemented reforms)
$successSql = "SELECT r.*, u.name as proposer_name,
                (SELECT COUNT(*) FROM reform_supporters WHERE reform_id = r.id) as supporter_count
                FROM reform_proposals r
                JOIN users u ON r.user_id = u.id
                WHERE r.status = 'implemented'
                ORDER BY r.implemented_date DESC
                LIMIT 3";
$successStories = $pdo->query($successSql)->fetchAll();

// Handle new reform proposal submission
$proposalSuccess = '';
$proposalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'propose_reform') {
    if (!isLoggedIn()) {
        $proposalError = 'Please login to propose a reform';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $reformCategory = $_POST['category'] ?? '';
        $expected_impact = trim($_POST['expected_impact'] ?? '');
        $implementation_steps = trim($_POST['implementation_steps'] ?? '');
        $resources_needed = trim($_POST['resources_needed'] ?? '');
        
        // Validation
        $errors = [];
        if (empty($title)) $errors[] = 'Title is required';
        if (strlen($title) < 10) $errors[] = 'Title must be at least 10 characters';
        if (empty($description)) $errors[] = 'Description is required';
        if (strlen($description) < 50) $errors[] = 'Description must be at least 50 characters';
        if (empty($reformCategory)) $errors[] = 'Category is required';
        
        if (empty($errors)) {
            $insertSql = "INSERT INTO reform_proposals (user_id, title, description, category, expected_impact, 
                          implementation_steps, resources_needed, status, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $insertStmt = $pdo->prepare($insertSql);
            
            if ($insertStmt->execute([$_SESSION['user_id'], $title, $description, $reformCategory, 
                                      $expected_impact, $implementation_steps, $resources_needed])) {
                $proposalSuccess = 'Your reform proposal has been submitted successfully! Our team will review it.';
                // Clear form
                $_POST = [];
            } else {
                $proposalError = 'Failed to submit proposal. Please try again.';
            }
        } else {
            $proposalError = implode(', ', $errors);
        }
    }
}

// Handle support via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['support_reform_id']) && isLoggedIn()) {
    $reformId = (int)$_POST['support_reform_id'];
    
    // Check if already supported
    $checkSql = "SELECT id FROM reform_supporters WHERE user_id = ? AND reform_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$_SESSION['user_id'], $reformId]);
    
    if ($checkStmt->fetch()) {
        // Remove support
        $deleteSql = "DELETE FROM reform_supporters WHERE user_id = ? AND reform_id = ?";
        $deleteStmt = $pdo->prepare($deleteSql);
        $deleteStmt->execute([$_SESSION['user_id'], $reformId]);
        $supported = false;
    } else {
        // Add support
        $insertSql = "INSERT INTO reform_supporters (user_id, reform_id, created_at) VALUES (?, ?, NOW())";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([$_SESSION['user_id'], $reformId]);
        $supported = true;
    }
    
    // Get updated count
    $countSql = "SELECT COUNT(*) as count FROM reform_supporters WHERE reform_id = ?";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([$reformId]);
    $supportCount = $countStmt->fetch()['count'];
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'supported' => $supported, 'support_count' => $supportCount]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore and support police reform proposals. Join the movement for meaningful change in law enforcement policies and practices.">
    <title>Police Reforms - Police Reform Initiative</title>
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
            max-width: 800px;
            margin: 0 auto;
        }
        
        .container {
            max-width: 1400px;
            margin: -2rem auto 0;
            padding: 0 2rem;
        }
        
        /* Stats Banner */
        .stats-banner {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .stat-item {
            text-align: center;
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
        
        .reforms-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 2rem;
        }
        
        /* Proposal Form */
        .proposal-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .proposal-card h2 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .btn-toggle-form {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            margin-left: 1rem;
        }
        
        .proposal-form {
            display: none;
            margin-top: 1.5rem;
        }
        
        .proposal-form.active {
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
        
        /* Filters */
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
        
        /* Reform Cards */
        .reform-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .reform-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .reform-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .reform-author {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .author-avatar {
            width: 45px;
            height: 45px;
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
        
        .reform-date {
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
        .status-active { background: #55efc4; color: #00b894; }
        .status-implemented { background: #a29bfe; color: #6c5ce7; }
        .status-rejected { background: #ff7675; color: #d63031; }
        
        .reform-title {
            font-size: 1.2rem;
            margin-bottom: 0.75rem;
        }
        
        .reform-title a {
            text-decoration: none;
            color: #333;
        }
        
        .reform-title a:hover {
            color: #667eea;
        }
        
        .reform-description {
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        
        .reform-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: #999;
        }
        
        .reform-actions {
            display: flex;
            gap: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .support-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: color 0.3s;
            color: #666;
            padding: 0.5rem 1rem;
            background: #f0f2f5;
            border-radius: 25px;
        }
        
        .support-btn:hover {
            background: #e0e7ff;
            color: #667eea;
        }
        
        .support-btn.supported {
            background: #667eea;
            color: white;
        }
        
        .comment-btn, .share-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
            padding: 0.5rem 1rem;
            background: #f0f2f5;
            border-radius: 25px;
        }
        
        .comment-btn:hover, .share-btn:hover {
            background: #e0e7ff;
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
        
        .featured-item, .success-item {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .featured-item:last-child, .success-item:last-child {
            border-bottom: none;
        }
        
        .featured-title, .success-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .featured-title a, .success-title a {
            text-decoration: none;
            color: #333;
        }
        
        .featured-title a:hover, .success-title a:hover {
            color: #667eea;
        }
        
        .featured-meta, .success-meta {
            font-size: 0.75rem;
            color: #999;
        }
        
        .support-count {
            color: #667eea;
            font-weight: 600;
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
            .reforms-layout {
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
            
            .stats-banner {
                grid-template-columns: repeat(2, 1fr);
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
            <a href="issues.php">Issues</a>
            <a href="reforms.php" class="active">Reforms</a>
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
        <h1>Police Reform Proposals</h1>
        <p>Explore, support, and propose meaningful reforms for accountable and community-centered policing</p>
    </section>
    
    <div class="container">
        <!-- Statistics Banner -->
        <div class="stats-banner">
            <div class="stat-item">
                <div class="stat-number"><?php echo $totalReforms; ?></div>
                <div class="stat-label">Total Proposals</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php 
                    $activeStmt = $pdo->query("SELECT COUNT(*) as count FROM reform_proposals WHERE status = 'active'");
                    echo $activeStmt->fetch()['count'];
                ?></div>
                <div class="stat-label">Active Reforms</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php 
                    $implStmt = $pdo->query("SELECT COUNT(*) as count FROM reform_proposals WHERE status = 'implemented'");
                    echo $implStmt->fetch()['count'];
                ?></div>
                <div class="stat-label">Implemented</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php 
                    $suppStmt = $pdo->query("SELECT COUNT(*) as count FROM reform_supporters");
                    echo $suppStmt->fetch()['count'];
                ?></div>
                <div class="stat-label">Total Supporters</div>
            </div>
        </div>
        
        <div class="reforms-layout">
            <!-- Main Content -->
            <div>
                <!-- Propose Reform Card -->
                <div class="proposal-card">
                    <h2>
                        <span>💡</span> 
                        Propose a Reform
                        <button class="btn-toggle-form" onclick="toggleProposalForm()">+ New Proposal</button>
                    </h2>
                    <div id="proposalForm" class="proposal-form">
                        <?php if($proposalSuccess): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($proposalSuccess); ?></div>
                        <?php endif; ?>
                        <?php if($proposalError): ?>
                            <div class="alert alert-error"><?php echo htmlspecialchars($proposalError); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="propose_reform">
                            <div class="form-group">
                                <label for="title">Proposal Title *</label>
                                <input type="text" id="title" name="title" placeholder="Clear, concise title for your reform proposal" required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="category">Category *</label>
                                    <select id="category" name="category" required>
                                        <option value="">Select category</option>
                                        <option value="accountability">Accountability & Oversight</option>
                                        <option value="training">Training & Education</option>
                                        <option value="use_of_force">Use of Force Policies</option>
                                        <option value="body_cameras">Body Cameras & Technology</option>
                                        <option value="community_policing">Community Policing</option>
                                        <option value="mental_health">Mental Health Response</option>
                                        <option value="disciplinary">Disciplinary Procedures</option>
                                        <option value="transparency">Transparency & Data</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description *</label>
                                <textarea id="description" name="description" rows="5" 
                                          placeholder="Detailed description of your reform proposal..." required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="expected_impact">Expected Impact</label>
                                <textarea id="expected_impact" name="expected_impact" rows="3" 
                                          placeholder="What positive changes would this reform bring?"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="implementation_steps">Implementation Steps</label>
                                <textarea id="implementation_steps" name="implementation_steps" rows="3" 
                                          placeholder="How could this reform be implemented?"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="resources_needed">Resources Needed</label>
                                <textarea id="resources_needed" name="resources_needed" rows="2" 
                                          placeholder="What resources would be required?"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Proposal</button>
                            <button type="button" class="btn btn-secondary" onclick="toggleProposalForm()">Cancel</button>
                        </form>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters-bar">
                    <div class="filter-group">
                        <strong>Category:</strong>
                        <a href="?category=all&status=<?php echo urlencode($status); ?>" 
                           class="filter-btn <?php echo $category === 'all' ? 'active' : ''; ?>">All</a>
                        <?php foreach($categories as $cat): ?>
                            <a href="?category=<?php echo urlencode($cat['category']); ?>&status=<?php echo urlencode($status); ?>" 
                               class="filter-btn <?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="filter-group">
                        <strong>Status:</strong>
                        <a href="?status=all&category=<?php echo urlencode($category); ?>" 
                           class="filter-btn <?php echo $status === 'all' ? 'active' : ''; ?>">All</a>
                        <?php foreach($statuses as $stat): ?>
                            <a href="?status=<?php echo urlencode($stat['status']); ?>&category=<?php echo urlencode($category); ?>" 
                               class="filter-btn <?php echo $status === $stat['status'] ? 'active' : ''; ?>">
                                <?php echo ucfirst($stat['status']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Reforms List -->
                <?php if(empty($reforms)): ?>
                    <div class="reform-card" style="text-align: center; padding: 3rem;">
                        <p>No reform proposals found. Be the first to propose a reform!</p>
                    </div>
                <?php else: ?>
                    <?php foreach($reforms as $reform): ?>
                        <div class="reform-card" data-reform-id="<?php echo $reform['id']; ?>">
                            <div class="reform-header">
                                <div class="reform-author">
                                    <div class="author-avatar">
                                        <?php echo strtoupper(substr($reform['proposer_name'], 0, 1)); ?>
                                    </div>
                                    <div class="author-info">
                                        <h4><?php echo htmlspecialchars($reform['proposer_name']); ?></h4>
                                        <div class="reform-date"><?php echo timeAgo($reform['created_at']); ?></div>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $reform['status']; ?>">
                                    <?php echo ucfirst($reform['status']); ?>
                                </span>
                            </div>
                            
                            <h3 class="reform-title">
                                <a href="reform-details.php?id=<?php echo $reform['id']; ?>">
                                    <?php echo htmlspecialchars($reform['title']); ?>
                                </a>
                            </h3>
                            
                            <div class="reform-description">
                                <?php echo nl2br(htmlspecialchars(substr($reform['description'], 0, 200))); ?>
                                <?php if(strlen($reform['description']) > 200): ?>
                                    <a href="reform-details.php?id=<?php echo $reform['id']; ?>" style="color: #667eea;">... read more</a>
                                <?php endif; ?>
                            </div>
                            
                            <div class="reform-meta">
                                <span>📁 <?php echo ucfirst(str_replace('_', ' ', $reform['category'])); ?></span>
                                <?php if($reform['implemented_date']): ?>
                                    <span>✅ Implemented: <?php echo date('M Y', strtotime($reform['implemented_date'])); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="reform-actions">
                                <div class="support-btn" data-reform-id="<?php echo $reform['id']; ?>">
                                    <span>🤝</span>
                                    <span class="support-count"><?php echo $reform['supporter_count']; ?></span>
                                    <span>Supporters</span>
                                </div>
                                <div class="comment-btn" onclick="window.location.href='reform-details.php?id=<?php echo $reform['id']; ?>#comments'">
                                    <span>💬</span>
                                    <span><?php echo $reform['comment_count']; ?> comments</span>
                                </div>
                                <div class="share-btn" onclick="shareReform(<?php echo $reform['id']; ?>)">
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
                                <a href="?page=<?php echo $page-1; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
                                   class="page-link">Previous</a>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="page-link active"><?php echo $i; ?></span>
                                <?php elseif($i >= $page-2 && $i <= $page+2): ?>
                                    <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
                                       class="page-link"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $totalPages): ?>
                                <a href="?page=<?php echo $page+1; ?>&category=<?php echo urlencode($category); ?>&status=<?php echo urlencode($status); ?>" 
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
                
                <!-- Featured Reforms -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">⭐ Featured Reforms</h3>
                    <?php foreach($featuredReforms as $reform): ?>
                        <div class="featured-item">
                            <div class="featured-title">
                                <a href="reform-details.php?id=<?php echo $reform['id']; ?>">
                                    <?php echo htmlspecialchars(substr($reform['title'], 0, 50)); ?>
                                </a>
                            </div>
                            <div class="featured-meta">
                                By <?php echo htmlspecialchars($reform['proposer_name']); ?> • 
                                <span class="support-count"><?php echo $reform['supporter_count']; ?> supporters</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Success Stories -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">✅ Success Stories</h3>
                    <?php foreach($successStories as $story): ?>
                        <div class="success-item">
                            <div class="success-title">
                                <a href="reform-details.php?id=<?php echo $story['id']; ?>">
                                    <?php echo htmlspecialchars(substr($story['title'], 0, 50)); ?>
                                </a>
                            </div>
                            <div class="success-meta">
                                Implemented • 
                                <?php echo $story['supporter_count']; ?> supporters
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Reform Resources -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">📚 Resources</h3>
                    <ul style="list-style: none; margin-top: 1rem;">
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Reform Success Guide</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Policy Template Library</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Research & Data</a>
                        </li>
                        <li style="margin-bottom: 0.75rem;">
                            <a href="#" style="color: #667eea; text-decoration: none;">Best Practices</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2024 Police Reform Initiative. All rights reserved.</p>
        <p style="margin-top: 0.5rem;">Together we can build a better future</p>
    </footer>
    
    <script>
        // Toggle proposal form
        function toggleProposalForm() {
            const form = document.getElementById('proposalForm');
            form.classList.toggle('active');
        }
        
        // Support functionality
        document.querySelectorAll('.support-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                <?php if(!isLoggedIn()): ?>
                    window.location.href = 'login.php';
                    return;
                <?php endif; ?>
                
                const reformId = this.dataset.reformId;
                const supportCountSpan = this.querySelector('.support-count');
                
                try {
                    const formData = new FormData();
                    formData.append('support_reform_id', reformId);
                    
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        supportCountSpan.textContent = data.support_count;
                        if (data.supported) {
                            this.classList.add('supported');
                        } else {
                            this.classList.remove('supported');
                        }
                    }
                } catch (error) {
                    console.error('Error:', error);
                }
            });
        });
        
        // Share function
        function shareReform(reformId) {
            const url = window.location.origin + window.location.pathname + '?id=' + reformId;
            if (navigator.share) {
                navigator.share({
                    title: 'Police Reform Proposal',
                    text: 'Check out this reform proposal',
                    url: url
                });
            } else {
                prompt('Copy this link to share:', url);
            }
        }
        
        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
        
        // Scroll to form if error
        <?php if($proposalError): ?>
            document.getElementById('proposalForm').classList.add('active');
            document.querySelector('.proposal-card').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    </script>
</body>
</html>