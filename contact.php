<?php
require_once __DIR__ . '/backend/config/database.php';
require_once __DIR__ . '/backend/config/session.php';
require_once __DIR__ . '/backend/config/constants.php';
require_once __DIR__ . '/backend/helpers/functions.php';
require_once __DIR__ . '/backend/helpers/validation.php';

// Initialize variables
$name = '';
$email = '';
$subject = '';
$message = '';
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $inquiry_type = $_POST['inquiry_type'] ?? 'general';
    
    // Validate
    $validator = new Validation();
    $validator->validate(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message], [
        'name' => 'required|min:2|max:100',
        'email' => 'required|email',
        'subject' => 'required|min:5|max:200',
        'message' => 'required|min:20|max:5000'
    ]);
    
    if ($validator->fails()) {
        $errors = $validator->errors();
        $error = implode(', ', array_merge(...array_values($errors)));
    } else {
        // Save to database
        try {
            $sql = "INSERT INTO contact_messages (name, email, subject, message, inquiry_type, ip_address, user_agent, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $name, 
                $email, 
                $subject, 
                $message, 
                $inquiry_type,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            // Send email notification (optional - configure mail settings)
            // sendContactEmail($name, $email, $subject, $message);
            
            $success = 'Thank you for contacting us! We will get back to you within 24-48 hours.';
            
            // Clear form
            $name = $email = $subject = $message = '';
            $inquiry_type = 'general';
            
        } catch (PDOException $e) {
            log_error('Contact form error', ['error' => $e->getMessage()]);
            $error = 'Sorry, there was an error sending your message. Please try again later.';
        }
    }
}

// Get contact statistics (for admin dashboard - optional)
$totalMessages = 0;
$unreadMessages = 0;
if (isLoggedIn() && $_SESSION['user_role'] === 'admin') {
    $countStmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages");
    $totalMessages = $countStmt->fetch()['total'];
    
    $unreadStmt = $pdo->query("SELECT COUNT(*) as unread FROM contact_messages WHERE is_read = 0");
    $unreadMessages = $unreadStmt->fetch()['unread'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact the Police Reform Initiative. Get in touch with us for inquiries, feedback, partnership opportunities, or media requests.">
    <meta name="keywords" content="contact police reform, police reform contact, get involved, partnership">
    <title>Contact Us - Police Reform Initiative</title>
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
            animation: fadeInUp 0.8s ease;
        }
        
        .page-header p {
            font-size: 1.1rem;
            max-width: 600px;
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
            margin: -2rem auto 0;
            padding: 0 2rem;
        }
        
        .contact-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        /* Contact Form */
        .contact-form-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .contact-form-card h2 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }
        
        .required {
            color: #e74c3c;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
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
        
        /* Contact Info */
        .contact-info-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .contact-info-card h2 {
            margin-bottom: 1.5rem;
            color: #333;
            font-size: 1.5rem;
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .info-content h3 {
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .info-content p {
            color: #666;
            line-height: 1.5;
        }
        
        .info-content a {
            color: #667eea;
            text-decoration: none;
        }
        
        .info-content a:hover {
            text-decoration: underline;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            background: #f0f2f5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #667eea;
            transition: all 0.3s;
        }
        
        .social-link:hover {
            background: #667eea;
            color: white;
            transform: translateY(-3px);
        }
        
        /* Map Section */
        .map-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .map-section h2 {
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            height: 400px;
        }
        
        .map-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }
        
        /* FAQ Section */
        .faq-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .faq-section h2 {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .faq-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .faq-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .faq-question {
            font-weight: 600;
            color: #667eea;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .faq-answer {
            color: #666;
            font-size: 0.95rem;
        }
        
        /* Admin Stats Bar */
        .admin-stats {
            background: white;
            border-radius: 15px;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-badge {
            background: #667eea;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
        }
        
        .footer {
            background: #2d3436;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        @media (max-width: 768px) {
            .contact-wrapper {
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
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Loading animation */
        .btn-loading {
            position: relative;
            pointer-events: none;
            opacity: 0.7;
        }
        
        .btn-loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid white;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
            <a href="community.php">Community</a>
            <a href="contact.php" class="active">Contact</a>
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
        <h1>Get in Touch</h1>
        <p>Have questions, feedback, or want to partner with us? We'd love to hear from you.</p>
    </section>
    
    <div class="container">
        <!-- Admin Stats (visible only to admin) -->
        <?php if(isLoggedIn() && $_SESSION['user_role'] === 'admin'): ?>
            <div class="admin-stats">
                <span>📬 Contact Dashboard</span>
                <div>
                    <span class="stat-badge">Total Messages: <?php echo $totalMessages; ?></span>
                    <span class="stat-badge" style="margin-left: 0.5rem;">Unread: <?php echo $unreadMessages; ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="contact-wrapper">
            <!-- Contact Form -->
            <div class="contact-form-card">
                <h2>Send us a Message</h2>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="contactForm">
                    <div class="form-group">
                        <label for="name">Full Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="inquiry_type">Inquiry Type</label>
                        <select id="inquiry_type" name="inquiry_type">
                            <option value="general" <?php echo $inquiry_type === 'general' ? 'selected' : ''; ?>>General Inquiry</option>
                            <option value="feedback" <?php echo $inquiry_type === 'feedback' ? 'selected' : ''; ?>>Feedback</option>
                            <option value="partnership" <?php echo $inquiry_type === 'partnership' ? 'selected' : ''; ?>>Partnership Opportunity</option>
                            <option value="media" <?php echo $inquiry_type === 'media' ? 'selected' : ''; ?>>Media Request</option>
                            <option value="volunteer" <?php echo $inquiry_type === 'volunteer' ? 'selected' : ''; ?>>Volunteer</option>
                            <option value="report" <?php echo $inquiry_type === 'report' ? 'selected' : ''; ?>>Report Issue</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject <span class="required">*</span></label>
                        <input type="text" id="subject" name="subject" value="<?php echo htmlspecialchars($subject); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message <span class="required">*</span></label>
                        <textarea id="message" name="message" required><?php echo htmlspecialchars($message); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" id="submitBtn">Send Message</button>
                </form>
            </div>
            
            <!-- Contact Information -->
            <div class="contact-info-card">
                <h2>Contact Information</h2>
                
                <div class="info-item">
                    <div class="info-icon">📍</div>
                    <div class="info-content">
                        <h3>Our Office</h3>
                        <p>123 Reform Street<br>Suite 400<br>Washington, DC 20001<br>United States</p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">📧</div>
                    <div class="info-content">
                        <h3>Email Us</h3>
                        <p><a href="mailto:info@police-reform.org">info@police-reform.org</a><br>
                        <a href="mailto:press@police-reform.org">press@police-reform.org</a><br>
                        <a href="mailto:partners@police-reform.org">partners@police-reform.org</a></p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">📞</div>
                    <div class="info-content">
                        <h3>Call Us</h3>
                        <p>Main: <a href="tel:+15551234567">+1 (555) 123-4567</a><br>
                        Toll-Free: <a href="tel:+18005551234">1-800-555-1234</a><br>
                        Fax: +1 (555) 123-4568</p>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">🕒</div>
                    <div class="info-content">
                        <h3>Office Hours</h3>
                        <p>Monday - Friday: 9:00 AM - 6:00 PM EST<br>
                        Saturday: 10:00 AM - 2:00 PM EST<br>
                        Sunday: Closed</p>
                    </div>
                </div>
                
                <div class="social-links">
                    <a href="#" class="social-link">📘</a>
                    <a href="#" class="social-link">🐦</a>
                    <a href="#" class="social-link">📷</a>
                    <a href="#" class="social-link">🔗</a>
                    <a href="#" class="social-link">📺</a>
                </div>
            </div>
        </div>
        
        <!-- Map Section -->
        <div class="map-section">
            <h2>Find Us</h2>
            <div class="map-container">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3105.150293577556!2d-77.0368706846498!3d38.89795745362082!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89b7b7c2b2b2b2b2%3A0x4b4b4b4b4b4b4b4b!2sWashington%2C%20DC!5e0!3m2!1sen!2sus!4v1644260000000!5m2!1sen!2sus" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>
        
        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question">How quickly will I receive a response?</div>
                    <div class="faq-answer">We typically respond within 24-48 business hours. For urgent matters, please call our office directly.</div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">Can I report an incident anonymously?</div>
                    <div class="faq-answer">Yes, you can report issues anonymously through our Issues page. Your identity will be protected.</div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">How can I partner with your organization?</div>
                    <div class="faq-answer">Please select "Partnership Opportunity" from the inquiry type dropdown and our partnership team will reach out.</div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">Do you offer speaking engagements?</div>
                    <div class="faq-answer">Yes, our team members are available for speaking engagements. Please contact us with details about your event.</div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">How can I volunteer?</div>
                    <div class="faq-answer">Select "Volunteer" as your inquiry type, and our volunteer coordinator will contact you with opportunities.</div>
                </div>
                <div class="faq-item">
                    <div class="faq-question">Is my information kept private?</div>
                    <div class="faq-answer">Yes, we take your privacy seriously. Your information is never shared with third parties without your consent.</div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2024 Police Reform Initiative. All rights reserved.</p>
        <p style="margin-top: 0.5rem;">Together we can build a better future</p>
    </footer>
    
    <script>
        // Form validation and submission handling
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.classList.add('btn-loading');
            submitBtn.disabled = true;
            
            // Basic client-side validation
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value.trim();
            const message = document.getElementById('message').value.trim();
            
            if (!name || !email || !subject || !message) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'error');
                submitBtn.classList.remove('btn-loading');
                submitBtn.disabled = false;
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                showAlert('Please enter a valid email address.', 'error');
                submitBtn.classList.remove('btn-loading');
                submitBtn.disabled = false;
                return;
            }
            
            if (message.length < 20) {
                e.preventDefault();
                showAlert('Message must be at least 20 characters long.', 'error');
                submitBtn.classList.remove('btn-loading');
                submitBtn.disabled = false;
                return;
            }
        });
        
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
            alertDiv.innerHTML = message;
            
            const formCard = document.querySelector('.contact-form-card');
            const form = document.getElementById('contactForm');
            formCard.insertBefore(alertDiv, form);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
        
        // Character counter for message
        const messageField = document.getElementById('message');
        if (messageField) {
            const counter = document.createElement('small');
            counter.style.display = 'block';
            counter.style.textAlign = 'right';
            counter.style.color = '#999';
            counter.style.marginTop = '0.25rem';
            messageField.parentNode.appendChild(counter);
            
            function updateCounter() {
                const length = messageField.value.length;
                counter.textContent = `${length}/5000 characters`;
                if (length > 5000) {
                    counter.style.color = '#e74c3c';
                } else if (length > 4500) {
                    counter.style.color = '#f39c12';
                } else {
                    counter.style.color = '#999';
                }
            }
            
            messageField.addEventListener('input', updateCounter);
            updateCounter();
        }
        
        // Pre-fill form if user is logged in
        <?php if(isLoggedIn() && empty($name) && empty($email)): ?>
            <?php
            $userStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
            $userStmt->execute([$_SESSION['user_id']]);
            $user = $userStmt->fetch();
            if ($user): ?>
                document.getElementById('name').value = '<?php echo addslashes($user['name']); ?>';
                document.getElementById('email').value = '<?php echo addslashes($user['email']); ?>';
            <?php endif; ?>
        <?php endif; ?>
    </script>
</body>
</html>