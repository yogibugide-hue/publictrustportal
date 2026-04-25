<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/models/Issue.php';

$issueModel = new Issue($pdo);
$recentIssues = $issueModel->getAll([], 6, 0);

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM issues) as total_issues,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM community_posts) as total_posts
");
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Police Reform Initiative - Home</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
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
        
        .nav-links a:hover {
            color: #667eea;
        }
        
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8rem 2rem 4rem;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0 0.5rem;
            transition: transform 0.2s;
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 4rem 2rem;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
            margin-top: -3rem;
            margin-bottom: 4rem;
        }
        
        .stat-box {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
            font-size: 2rem;
        }
        
        .issues-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .issue-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .issue-card:hover {
            transform: translateY(-5px);
        }
        
        .issue-card h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .issue-meta {
            color: #999;
            font-size: 0.85rem;
            margin-top: 1rem;
        }
        
        .footer {
            background: #2d3436;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .nav-links {
                display: none;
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
            <?php if(isLoggedIn()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </nav>
    
    <section class="hero">
        <h1>Together for Police Reform</h1>
        <p>Join the movement to create accountable, transparent, and community-focused policing</p>
        <div>
            <a href="issues.php" class="btn btn-primary">Report an Issue</a>
            <a href="register.php" class="btn btn-outline">Join the Movement</a>
        </div>
    </section>
    
    <div class="container">
        <div class="stats">
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['total_issues']; ?></div>
                <div>Issues Reported</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div>Active Members</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['total_posts']; ?></div>
                <div>Community Posts</div>
            </div>
        </div>
        
        <h2 class="section-title">Recent Issues</h2>
        <div class="issues-grid">
            <?php foreach($recentIssues as $issue): ?>
                <div class="issue-card">
                    <h3><?php echo htmlspecialchars($issue['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($issue['description'], 0, 120)); ?>...</p>
                    <div class="issue-meta">
                        By <?php echo htmlspecialchars($issue['author_name']); ?> | 
                        <?php echo date('M d, Y', strtotime($issue['created_at'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center;">
            <a href="issues.php" class="btn btn-primary">View All Issues</a>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2024 Police Reform Initiative. All rights reserved.</p>
        <p>Together we can build a better future</p>
    </footer>
</body>
</html>