<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/models/User.php';
require_once __DIR__ . '/backend/models/Issue.php';

redirectIfNotLoggedIn();

$userModel = new User($pdo);
$issueModel = new Issue($pdo);

$user = $userModel->getUserById($_SESSION['user_id']);
$stats = $userModel->getUserStats($_SESSION['user_id']);
$recentIssues = $issueModel->getIssuesByUser($_SESSION['user_id'], 5);

// Get recent community activity
$activityStmt = $pdo->prepare("
    SELECT 'issue' as type, title, created_at FROM issues WHERE user_id = ?
    UNION ALL
    SELECT 'comment' as type, content as title, created_at FROM comments WHERE user_id = ?
    ORDER BY created_at DESC LIMIT 10
");
$activityStmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$recentActivity = $activityStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Police Reform Initiative</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .navbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
            text-decoration: none;
        }
        
        .nav-links a {
            margin-left: 2rem;
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: #667eea;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .welcome-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .welcome-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-top: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .dashboard-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            margin-bottom: 1rem;
            color: #333;
            font-size: 1.3rem;
        }
        
        .issue-item, .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .issue-item:last-child, .activity-item:last-child {
            border-bottom: none;
        }
        
        .issue-item h3 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .issue-status {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }
        
        .status-pending { background: #ffeaa7; color: #d63031; }
        .status-reviewing { background: #dfe6e9; color: #0984e3; }
        .status-resolved { background: #b2bec3; color: #00b894; }
        
        .quick-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #2d3436;
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }
        
        @media (max-width: 768px) {
            .dashboard-sections {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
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
            <a href="issues.php">Issues</a>
            <a href="reforms.php">Reforms</a>
            <a href="community.php">Community</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
    
    <div class="dashboard-container">
        <div class="welcome-header">
            <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h1>
            <p>Your voice matters in shaping police reform</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Issues Reported</div>
                <div class="stat-number"><?php echo $stats['total_issues']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Comments Made</div>
                <div class="stat-number"><?php echo $stats['total_comments']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Votes Cast</div>
                <div class="stat-number"><?php echo $stats['total_votes']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Community Posts</div>
                <div class="stat-number"><?php echo $stats['total_posts']; ?></div>
            </div>
        </div>
        
        <div class="dashboard-sections">
            <div class="section">
                <h2>Recent Issues</h2>
                <?php if(empty($recentIssues)): ?>
                    <p>No issues reported yet.</p>
                <?php else: ?>
                    <?php foreach($recentIssues as $issue): ?>
                        <div class="issue-item">
                            <h3><?php echo htmlspecialchars($issue['title']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($issue['description'], 0, 100)); ?>...</p>
                            <span class="issue-status status-<?php echo $issue['status']; ?>">
                                <?php echo ucfirst($issue['status']); ?>
                            </span>
                            <small> - <?php echo date('M d, Y', strtotime($issue['created_at'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="section">
                <h2>Recent Activity</h2>
                <?php if(empty($recentActivity)): ?>
                    <p>No recent activity.</p>
                <?php else: ?>
                    <?php foreach($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <strong><?php echo ucfirst($activity['type']); ?>:</strong>
                            <?php echo htmlspecialchars(substr($activity['title'], 0, 80)); ?>
                            <br>
                            <small><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="quick-actions">
            <a href="issues.php" class="btn btn-primary">Report New Issue</a>
            <a href="community.php" class="btn btn-secondary">Join Discussion</a>
            <a href="profile.php" class="btn btn-outline">Edit Profile</a>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2024 Police Reform Initiative. All rights reserved.</p>
    </footer>
</body>
</html>
