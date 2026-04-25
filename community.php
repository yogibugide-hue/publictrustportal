<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';
require_once __DIR__ . '/backend/helpers/functions.php';

// Get filter parameters
$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$whereConditions = ["status = 'published'"];
$params = [];

if ($category !== 'all') {
    $whereConditions[] = "category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $whereConditions[] = "(title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get total posts count
$countSql = "SELECT COUNT(*) as total FROM community_posts WHERE $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalPosts = $countStmt->fetch()['total'];
$totalPages = ceil($totalPosts / $limit);

// Get posts with user info
$sql = "SELECT cp.*, u.name as author_name, u.avatar, u.role as author_role,
        (SELECT COUNT(*) FROM post_likes WHERE post_id = cp.id) as like_count,
        (SELECT COUNT(*) FROM comments WHERE issue_id = cp.id AND parent_id IS NULL) as comment_count
        FROM community_posts cp
        JOIN users u ON cp.user_id = u.id
        WHERE $whereClause
        ORDER BY cp.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get popular posts (most liked)
$popularSql = "SELECT cp.*, u.name as author_name,
               (SELECT COUNT(*) FROM post_likes WHERE post_id = cp.id) as like_count
               FROM community_posts cp
               JOIN users u ON cp.user_id = u.id
               WHERE cp.status = 'published'
               ORDER BY like_count DESC, cp.created_at DESC
               LIMIT 5";
$popularPosts = $pdo->query($popularSql)->fetchAll();

// Get categories with count
$categorySql = "SELECT category, COUNT(*) as count 
                FROM community_posts 
                WHERE status = 'published'
                GROUP BY category";
$categories = $pdo->query($categorySql)->fetchAll();

// Get top contributors
$contributorsSql = "SELECT u.id, u.name, u.avatar, COUNT(cp.id) as post_count
                    FROM users u
                    JOIN community_posts cp ON u.id = cp.user_id
                    WHERE cp.status = 'published'
                    GROUP BY u.id
                    ORDER BY post_count DESC
                    LIMIT 5";
$contributors = $pdo->query($contributorsSql)->fetchAll();

// Handle new post submission
$postSuccess = '';
$postError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isLoggedIn()) {
        $postError = 'Please login to create a post';
    } else {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $postCategory = $_POST['category'] ?? '';
        $tags = $_POST['tags'] ?? '';
        
        if (empty($title)) {
            $postError = 'Title is required';
        } elseif (strlen($title) < 5) {
            $postError = 'Title must be at least 5 characters';
        } elseif (empty($content)) {
            $postError = 'Content is required';
        } elseif (strlen($content) < 20) {
            $postError = 'Content must be at least 20 characters';
        } elseif (empty($postCategory)) {
            $postError = 'Category is required';
        } else {
            $insertSql = "INSERT INTO community_posts (user_id, title, content, category, tags, status, created_at) 
                          VALUES (?, ?, ?, ?, ?, 'published', NOW())";
            $insertStmt = $pdo->prepare($insertSql);
            
            if ($insertStmt->execute([$_SESSION['user_id'], $title, $content, $postCategory, $tags])) {
                $postSuccess = 'Your post has been published successfully!';
                // Clear form
                $_POST = [];
            } else {
                $postError = 'Failed to create post. Please try again.';
            }
        }
    }
}

// Handle like/unlike via AJAX (for JavaScript)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_post_id']) && isLoggedIn()) {
    $postId = (int)$_POST['like_post_id'];
    
    // Check if already liked
    $checkSql = "SELECT id FROM post_likes WHERE user_id = ? AND post_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$_SESSION['user_id'], $postId]);
    
    if ($checkStmt->fetch()) {
        // Unlike
        $deleteSql = "DELETE FROM post_likes WHERE user_id = ? AND post_id = ?";
        $deleteStmt = $pdo->prepare($deleteSql);
        $deleteStmt->execute([$_SESSION['user_id'], $postId]);
        $liked = false;
    } else {
        // Like
        $insertSql = "INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([$_SESSION['user_id'], $postId]);
        $liked = true;
    }
    
    // Get new like count
    $countSql = "SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([$postId]);
    $likeCount = $countStmt->fetch()['count'];
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'liked' => $liked, 'like_count' => $likeCount]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Join our community discussions on police reform. Share your experiences, ideas, and connect with others working for change.">
    <title>Community - Police Reform Initiative</title>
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
        
        .community-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6rem 2rem 3rem;
            text-align: center;
        }
        
        .community-header h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .community-header p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .community-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 2rem;
        }
        
        /* Main Content */
        .create-post-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .create-post-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .create-post-btn {
            flex: 1;
            padding: 0.75rem 1rem;
            background: #f0f2f5;
            border: none;
            border-radius: 25px;
            text-align: left;
            color: #666;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .create-post-btn:hover {
            background: #e4e6e9;
        }
        
        .post-form {
            display: none;
            margin-top: 1rem;
        }
        
        .post-form.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group input, 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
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
        
        .btn-primary:hover, .btn-secondary:hover {
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 8px;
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
        
        /* Post Card */
        .post-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .post-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .post-author {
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
            margin-bottom: 0.25rem;
        }
        
        .author-info .post-date {
            font-size: 0.75rem;
            color: #999;
        }
        
        .category-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .category-discussion { background: #e3f2fd; color: #1976d2; }
        .category-experience { background: #f3e5f5; color: #7b1fa2; }
        .category-suggestion { background: #e8f5e9; color: #388e3c; }
        .category-news { background: #fff3e0; color: #f57c00; }
        .category-question { background: #ffebee; color: #d32f2f; }
        
        .post-title {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            color: #333;
        }
        
        .post-title a {
            color: #333;
            text-decoration: none;
        }
        
        .post-title a:hover {
            color: #667eea;
        }
        
        .post-content {
            color: #666;
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        
        .post-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .tag {
            background: #f0f2f5;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            color: #666;
        }
        
        .post-stats {
            display: flex;
            gap: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .stat-item:hover {
            color: #667eea;
        }
        
        .stat-item.liked {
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
        
        .search-form {
            display: flex;
            gap: 0.5rem;
        }
        
        .search-input {
            flex: 1;
            padding: 0.6rem;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .category-list {
            list-style: none;
        }
        
        .category-list li {
            margin-bottom: 0.75rem;
        }
        
        .category-list a {
            display: flex;
            justify-content: space-between;
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }
        
        .category-list a:hover,
        .category-list a.active {
            color: #667eea;
        }
        
        .category-count {
            color: #999;
            font-size: 0.85rem;
        }
        
        .popular-post-item {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .popular-post-item:last-child {
            border-bottom: none;
        }
        
        .popular-post-title {
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .popular-post-title a {
            text-decoration: none;
            color: #333;
        }
        
        .popular-post-title a:hover {
            color: #667eea;
        }
        
        .popular-post-meta {
            font-size: 0.75rem;
            color: #999;
        }
        
        .contributor-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .contributor-avatar {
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
        
        .contributor-info {
            flex: 1;
        }
        
        .contributor-name {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .contributor-stats {
            font-size: 0.75rem;
            color: #999;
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
            border-radius: 5px;
            text-decoration: none;
            color: #666;
            transition: all 0.3s;
        }
        
        .page-link:hover,
        .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
        }
        
        @media (max-width: 968px) {
            .community-layout {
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
        }
        
        .footer {
            background: #2d3436;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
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
            <a href="reforms.php">Reforms</a>
            <a href="community.php" class="active">Community</a>
            <?php if(isLoggedIn()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </nav>
    
    <section class="community-header">
        <h1>Community Discussions</h1>
        <p>Connect with others, share your experiences, and be part of the conversation on police reform</p>
    </section>
    
    <div class="container">
        <div class="community-layout">
            <!-- Main Content -->
            <div>
                <!-- Create Post Card -->
                <div class="create-post-card">
                    <div class="create-post-header">
                        <div class="user-avatar">
                            <?php if(isLoggedIn()): ?>
                                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                            <?php else: ?>
                                ?
                            <?php endif; ?>
                        </div>
                        <button class="create-post-btn" onclick="togglePostForm()">
                            <?php echo isLoggedIn() ? 'Share your thoughts...' : 'Login to join the discussion'; ?>
                        </button>
                    </div>
                    
                    <div id="postForm" class="post-form">
                        <?php if($postSuccess): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($postSuccess); ?></div>
                        <?php endif; ?>
                        <?php if($postError): ?>
                            <div class="alert alert-error"><?php echo htmlspecialchars($postError); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="create_post">
                            <div class="form-group">
                                <input type="text" name="title" placeholder="Post title" required>
                            </div>
                            <div class="form-group">
                                <textarea name="content" placeholder="Share your thoughts, experiences, or questions..." required></textarea>
                            </div>
                            <div class="form-group">
                                <select name="category">
                                    <option value="">Select category</option>
                                    <option value="discussion">💬 Discussion</option>
                                    <option value="experience">📝 Personal Experience</option>
                                    <option value="suggestion">💡 Suggestion</option>
                                    <option value="news">📰 News & Updates</option>
                                    <option value="question">❓ Question</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <input type="text" name="tags" placeholder="Tags (comma separated)">
                            </div>
                            <button type="submit" class="btn btn-primary">Publish Post</button>
                            <button type="button" class="btn btn-secondary" onclick="togglePostForm()">Cancel</button>
                        </form>
                    </div>
                </div>
                
                <!-- Posts List -->
                <?php if(empty($posts)): ?>
                    <div class="post-card" style="text-align: center; padding: 3rem;">
                        <p>No posts found. Be the first to start a discussion!</p>
                    </div>
                <?php else: ?>
                    <?php foreach($posts as $post): ?>
                        <div class="post-card" data-post-id="<?php echo $post['id']; ?>">
                            <div class="post-header">
                                <div class="post-author">
                                    <div class="author-avatar">
                                        <?php echo strtoupper(substr($post['author_name'], 0, 1)); ?>
                                    </div>
                                    <div class="author-info">
                                        <h4><?php echo htmlspecialchars($post['author_name']); ?></h4>
                                        <div class="post-date">
                                            <?php echo timeAgo($post['created_at']); ?>
                                            <?php if($post['author_role'] === 'admin'): ?>
                                                <span style="color: #667eea;"> • Admin</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="category-badge category-<?php echo $post['category']; ?>">
                                    <?php echo ucfirst($post['category']); ?>
                                </div>
                            </div>
                            
                            <h3 class="post-title">
                                <a href="post.php?id=<?php echo $post['id']; ?>">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                            </h3>
                            
                            <div class="post-content">
                                <?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 300))); ?>
                                <?php if(strlen($post['content']) > 300): ?>
                                    <a href="post.php?id=<?php echo $post['id']; ?>" style="color: #667eea;">... read more</a>
                                <?php endif; ?>
                            </div>
                            
                            <?php if(!empty($post['tags'])): ?>
                                <div class="post-tags">
                                    <?php foreach(explode(',', $post['tags']) as $tag): ?>
                                        <span class="tag">#<?php echo trim(htmlspecialchars($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="post-stats">
                                <div class="stat-item like-btn" data-post-id="<?php echo $post['id']; ?>">
                                    <span>❤️</span>
                                    <span class="like-count"><?php echo $post['like_count']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span>💬</span>
                                    <span><?php echo $post['comment_count']; ?> comments</span>
                                </div>
                                <div class="stat-item">
                                    <span>👁️</span>
                                    <span><?php echo $post['views'] ?? 0; ?> views</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Pagination -->
                    <?php if($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="page-link">Previous</a>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if($i == $page): ?>
                                    <span class="page-link active"><?php echo $i; ?></span>
                                <?php elseif($i >= $page-2 && $i <= $page+2): ?>
                                    <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="page-link"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $totalPages): ?>
                                <a href="?page=<?php echo $page+1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="page-link">Next</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div>
                <!-- Search -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">Search</h3>
                    <form method="GET" action="" class="search-form">
                        <input type="text" name="search" placeholder="Search discussions..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                        <button type="submit" class="btn btn-primary">🔍</button>
                    </form>
                </div>
                
                <!-- Categories -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">Categories</h3>
                    <ul class="category-list">
                        <li>
                            <a href="?category=all" class="<?php echo $category === 'all' ? 'active' : ''; ?>">
                                All Discussions
                                <span class="category-count">(<?php echo array_sum(array_column($categories, 'count')); ?>)</span>
                            </a>
                        </li>
                        <?php foreach($categories as $cat): ?>
                            <li>
                                <a href="?category=<?php echo $cat['category']; ?>" class="<?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                                    <?php echo ucfirst($cat['category']); ?>
                                    <span class="category-count">(<?php echo $cat['count']; ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Popular Posts -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">🔥 Popular Posts</h3>
                    <?php foreach($popularPosts as $post): ?>
                        <div class="popular-post-item">
                            <div class="popular-post-title">
                                <a href="post.php?id=<?php echo $post['id']; ?>">
                                    <?php echo htmlspecialchars(substr($post['title'], 0, 40)); ?>
                                </a>
                            </div>
                            <div class="popular-post-meta">
                                By <?php echo htmlspecialchars($post['author_name']); ?> • 
                                <?php echo $post['like_count']; ?> likes
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Top Contributors -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">🏆 Top Contributors</h3>
                    <?php foreach($contributors as $contributor): ?>
                        <div class="contributor-item">
                            <div class="contributor-avatar">
                                <?php echo strtoupper(substr($contributor['name'], 0, 1)); ?>
                            </div>
                            <div class="contributor-info">
                                <div class="contributor-name"><?php echo htmlspecialchars($contributor['name']); ?></div>
                                <div class="contributor-stats"><?php echo $contributor['post_count']; ?> posts</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Community Guidelines -->
                <div class="sidebar-card">
                    <h3 class="sidebar-title">📋 Community Guidelines</h3>
                    <ul style="list-style: none; margin-top: 1rem;">
                        <li style="margin-bottom: 0.5rem;">✓ Be respectful and constructive</li>
                        <li style="margin-bottom: 0.5rem;">✓ No hate speech or harassment</li>
                        <li style="margin-bottom: 0.5rem;">✓ Share accurate information</li>
                        <li style="margin-bottom: 0.5rem;">✓ Protect privacy of others</li>
                        <li style="margin-bottom: 0.5rem;">✓ Report inappropriate content</li>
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
        // Toggle post form
        function togglePostForm() {
            const form = document.getElementById('postForm');
            form.classList.toggle('active');
        }
        
        // Like functionality
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                <?php if(!isLoggedIn()): ?>
                    window.location.href = 'login.php';
                    return;
                <?php endif; ?>
                
                const postId = this.dataset.postId;
                const likeCountSpan = this.querySelector('.like-count');
                
                try {
                    const formData = new FormData();
                    formData.append('like_post_id', postId);
                    
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        likeCountSpan.textContent = data.like_count;
                        if (data.liked) {
                            this.classList.add('liked');
                        } else {
                            this.classList.remove('liked');
                        }
                    }
                } catch (error) {
                    console.error('Error:', error);
                }
            });
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
        
        // Smooth scroll to post form if there's an error
        <?php if($postError): ?>
            document.getElementById('postForm').classList.add('active');
            document.querySelector('.create-post-card').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    </script>
</body>
</html>