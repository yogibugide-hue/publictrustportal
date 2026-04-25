<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';

// Get team members from database (if you have a team table)
$teamStmt = $pdo->query("
    SELECT * FROM users 
    WHERE role IN ('admin', 'advocate') 
    AND is_verified = 1 
    LIMIT 6
");
$teamMembers = $teamStmt->fetchAll();

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'citizen' AND is_verified = 1) as citizens,
        (SELECT COUNT(*) FROM issues) as total_issues,
        (SELECT COUNT(*) FROM issues WHERE status = 'resolved') as resolved_issues,
        (SELECT COUNT(*) FROM community_posts) as community_posts,
        (SELECT COUNT(*) FROM reports WHERE status = 'submitted') as reports_filed
");
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Learn about the Police Reform Initiative - Our mission, vision, and commitment to creating accountable, transparent, and community-focused policing">
    <meta name="keywords" content="police reform, police accountability, community policing, criminal justice reform">
    <title>About Us - Police Reform Initiative</title>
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
            background: #f5f5f5;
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
        
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8rem 2rem 4rem;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease;
        }
        
        .hero p {
            font-size: 1.2rem;
            max-width: 800px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease 0.2s both;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 4rem 2rem;
        }
        
        .mission-section {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .mission-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-top: 2rem;
        }
        
        .mission-card {
            text-align: center;
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 15px;
            transition: transform 0.3s;
        }
        
        .mission-card:hover {
            transform: translateY(-5px);
        }
        
        .mission-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .mission-card h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #333;
        }
        
        .section-title:after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background: #667eea;
            margin: 1rem auto;
            border-radius: 2px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .stat-box {
            background: white;
            padding: 2rem;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .value-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        
        .value-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .value-card h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .team-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            text-align: center;
        }
        
        .team-card:hover {
            transform: translateY(-5px);
        }
        
        .team-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 2rem auto 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }
        
        .team-card h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .team-role {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .team-bio {
            padding: 0 1.5rem 1.5rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .timeline {
            position: relative;
            padding: 2rem 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 100%;
            background: #667eea;
        }
        
        .timeline-item {
            margin-bottom: 3rem;
            position: relative;
        }
        
        .timeline-content {
            width: calc(50% - 3rem);
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            position: relative;
        }
        
        .timeline-item:nth-child(odd) .timeline-content {
            margin-left: auto;
        }
        
        .timeline-year {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .timeline-dot {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            background: #667eea;
            border-radius: 50%;
            z-index: 1;
        }
        
        .timeline-item:nth-child(odd) .timeline-dot {
            left: calc(50% - 8px);
        }
        
        .timeline-item:nth-child(even) .timeline-dot {
            right: calc(50% - 8px);
        }
        
        @media (max-width: 768px) {
            .timeline::before {
                left: 20px;
            }
            
            .timeline-content {
                width: calc(100% - 3rem);
                margin-left: 3rem !important;
            }
            
            .timeline-dot {
                left: 12px !important;
            }
            
            .mission-grid {
                grid-template-columns: 1fr;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
        }
        
        .cta-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-top: 3rem;
        }
        
        .cta-section h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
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
        
        .footer {
            background: #2d3436;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            background: #e0e7ff;
            color: #667eea;
            border-radius: 5px;
            font-size: 0.75rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="logo">Police Reform Initiative</a>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="about.php" class="active">About</a>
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
        <h1>About Police Reform Initiative</h1>
        <p>Working together to build accountable, transparent, and community-focused policing for all</p>
    </section>
    
    <div class="container">
        <!-- Mission & Vision Section -->
        <div class="mission-section">
            <div class="mission-grid">
                <div class="mission-card">
                    <div class="mission-icon">🎯</div>
                    <h3>Our Mission</h3>
                    <p>To advocate for comprehensive police reform through community engagement, policy research, and grassroots activism. We strive to create a justice system that serves and protects all members of society equally.</p>
                </div>
                <div class="mission-card">
                    <div class="mission-icon">👁️</div>
                    <h3>Our Vision</h3>
                    <p>A future where policing is accountable, transparent, and community-centered, where every interaction between law enforcement and citizens is based on mutual respect and trust.</p>
                </div>
            </div>
        </div>
        
        <!-- Statistics Section -->
        <h2 class="section-title">Our Impact</h2>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($stats['citizens'] ?? 0); ?></div>
                <div class="stat-label">Active Citizens</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($stats['total_issues'] ?? 0); ?></div>
                <div class="stat-label">Issues Reported</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($stats['resolved_issues'] ?? 0); ?></div>
                <div class="stat-label">Issues Resolved</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($stats['community_posts'] ?? 0); ?></div>
                <div class="stat-label">Community Posts</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($stats['reports_filed'] ?? 0); ?></div>
                <div class="stat-label">Reports Filed</div>
            </div>
        </div>
        
        <!-- Core Values -->
        <h2 class="section-title">Our Core Values</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">⚖️</div>
                <h3>Accountability</h3>
                <p>Holding law enforcement agencies accountable for their actions and ensuring transparency in policing practices.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🤝</div>
                <h3>Community Partnership</h3>
                <p>Building strong partnerships between communities and law enforcement to foster trust and collaboration.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">📊</div>
                <h3>Data-Driven Reform</h3>
                <p>Using research and data to identify problems and implement evidence-based solutions.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🗣️</div>
                <h3>Voice & Inclusion</h3>
                <p>Ensuring all community members have a voice in shaping policing policies and practices.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">📚</div>
                <h3>Education & Training</h3>
                <p>Promoting enhanced training and education for law enforcement officers.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🔄</div>
                <h3>Continuous Improvement</h3>
                <p>Commitment to ongoing assessment and improvement of policing practices.</p>
            </div>
        </div>
        
        <!-- Our Journey Timeline -->
        <h2 class="section-title">Our Journey</h2>
        <div class="timeline">
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2020</div>
                    <h3>The Beginning</h3>
                    <p>Founded in response to growing calls for police reform, bringing together community leaders, advocates, and researchers.</p>
                    <span class="badge">Founded</span>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2021</div>
                    <h3>First Policy Report</h3>
                    <p>Published our first comprehensive policy report on police accountability and reform recommendations.</p>
                    <span class="badge">Research</span>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2022</div>
                    <h3>Community Engagement Program</h3>
                    <p>Launched community dialogue sessions across 20 cities, reaching over 5,000 citizens.</p>
                    <span class="badge">Outreach</span>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2023</div>
                    <h3>Digital Platform Launch</h3>
                    <p>Introduced our online reporting system, making it easier for citizens to report issues and track progress.</p>
                    <span class="badge">Technology</span>
                </div>
                <div class="timeline-dot"></div>
            </div>
            
            <div class="timeline-item">
                <div class="timeline-content">
                    <div class="timeline-year">2024</div>
                    <h3>National Expansion</h3>
                    <p>Expanded our reach to 50 states, partnering with local organizations for maximum impact.</p>
                    <span class="badge">Growth</span>
                </div>
                <div class="timeline-dot"></div>
            </div>
        </div>
        
        <!-- Team Section -->
        <h2 class="section-title">Our Leadership Team</h2>
        <div class="team-grid">
            <?php if(empty($teamMembers)): ?>
                <div class="team-card">
                    <div class="team-avatar">👤</div>
                    <h3>Dr. Sarah Johnson</h3>
                    <div class="team-role">Executive Director</div>
                    <div class="team-bio">Former civil rights attorney with 15+ years of experience in police reform advocacy.</div>
                </div>
                <div class="team-card">
                    <div class="team-avatar">👤</div>
                    <h3>Marcus Thompson</h3>
                    <div class="team-role">Policy Director</div>
                    <div class="team-bio">Researcher and policy expert specializing in criminal justice reform.</div>
                </div>
                <div class="team-card">
                    <div class="team-avatar">👤</div>
                    <h3>Elena Rodriguez</h3>
                    <div class="team-role">Community Engagement Lead</div>
                    <div class="team-bio">Community organizer with decade of experience in grassroots movements.</div>
                </div>
            <?php else: ?>
                <?php foreach($teamMembers as $member): ?>
                    <div class="team-card">
                        <div class="team-avatar">
                            <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                        </div>
                        <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                        <div class="team-role"><?php echo ucfirst($member['role']); ?></div>
                        <div class="team-bio"><?php echo htmlspecialchars($member['bio'] ?? 'Dedicated to police reform and community justice.'); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Partners Section -->
        <h2 class="section-title">Our Partners</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin: 2rem 0; text-align: center;">
            <div style="background: white; padding: 2rem; border-radius: 10px;">
                <h3 style="color: #667eea;">ACLU</h3>
                <p>American Civil Liberties Union</p>
            </div>
            <div style="background: white; padding: 2rem; border-radius: 10px;">
                <h3 style="color: #667eea;">NAACP</h3>
                <p>Legal Defense Fund</p>
            </div>
            <div style="background: white; padding: 2rem; border-radius: 10px;">
                <h3 style="color: #667eea;">The Leadership Conference</h3>
                <p>Civil & Human Rights</p>
            </div>
            <div style="background: white; padding: 2rem; border-radius: 10px;">
                <h3 style="color: #667eea;">Brennan Center</h3>
                <p>Justice Program</p>
            </div>
        </div>
        
        <!-- Call to Action -->
        <div class="cta-section">
            <h2>Join Our Movement</h2>
            <p>Together, we can create lasting change in policing and build safer communities for everyone.</p>
            <div style="margin-top: 2rem;">
                <a href="register.php" class="btn btn-primary">Join Now</a>
                <a href="contact.php" class="btn btn-outline">Contact Us</a>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2024 Police Reform Initiative. All rights reserved.</p>
        <p style="margin-top: 0.5rem;">Together we can build a better future</p>
    </footer>
    
    <script>
        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe elements for animation
        document.querySelectorAll('.stat-box, .value-card, .team-card, .mission-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
        
        // Counter animation for statistics
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target.toLocaleString();
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current).toLocaleString();
                }
            }, 20);
        }
        
        // Start counter animation when stats come into view
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const numbers = entry.target.querySelectorAll('.stat-number');
                    numbers.forEach(num => {
                        const target = parseInt(num.textContent.replace(/,/g, ''));
                        if (!isNaN(target)) {
                            animateCounter(num, target);
                        }
                    });
                    statsObserver.unobserve(entry.target);
                }
            });
        });
        
        const statsGrid = document.querySelector('.stats-grid');
        if (statsGrid) {
            statsObserver.observe(statsGrid);
        }
    </script>
</body>
</html>