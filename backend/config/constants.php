<?php

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'police_reform_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Constants
define('APP_NAME', 'Police Reform Initiative');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development');

// URL Constants
define('BASE_URL', 'http://localhost/ptp');
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');
define('UPLOADS_URL', BASE_URL . '/uploads');

// File Paths
define('BASE_PATH', dirname(__DIR__, 2));
define('BACKEND_PATH', BASE_PATH . '/backend');
define('CONTROLLERS_PATH', BACKEND_PATH . '/controllers');
define('MODELS_PATH', BACKEND_PATH . '/models');
define('VIEWS_PATH', BASE_PATH);
define('UPLOADS_PATH', BASE_PATH . '/uploads');

// Upload Directories
define('AVATAR_UPLOAD_PATH', UPLOADS_PATH . '/avatars/');
define('ISSUE_IMAGES_PATH', UPLOADS_PATH . '/issues/');
define('REPORT_ATTACHMENTS_PATH', UPLOADS_PATH . '/reports/');
define('TEMP_UPLOAD_PATH', UPLOADS_PATH . '/temp/');

// Allowed File Types
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOC_TYPES', ['pdf', 'doc', 'docx', 'txt']);
define('ALLOWED_ALL_TYPES', array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOC_TYPES));

// File Size Limits
define('MAX_FILE_SIZE', 5242880);
define('MAX_IMAGE_SIZE', 2097152);
define('MAX_DOC_SIZE', 10485760);

// Session Configuration
define('SESSION_TIMEOUT', 1800);
define('SESSION_NAME', 'police_reform_session');
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', '');
define('SESSION_SECURE', false);
define('SESSION_HTTP_ONLY', true);

// Security Constants
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LIFETIME', 7200);

// Pagination
define('ITEMS_PER_PAGE', 20);
define('ADMIN_ITEMS_PER_PAGE', 50);
define('COMMENTS_PER_PAGE', 25);

// Date Formats
define('DATE_FORMAT', 'M d, Y');
define('TIME_FORMAT', 'h:i A');
define('DATETIME_FORMAT', 'M d, Y h:i A');
define('DB_DATE_FORMAT', 'Y-m-d H:i:s');

// Roles
define('ROLE_CITIZEN', 'citizen');
define('ROLE_ADVOCATE', 'advocate');
define('ROLE_RESEARCHER', 'researcher');
define('ROLE_ADMIN', 'admin');

define('ALLOWED_ROLES', [
    ROLE_CITIZEN,
    ROLE_ADVOCATE,
    ROLE_RESEARCHER,
    ROLE_ADMIN
]);

// Issue Status
define('ISSUE_STATUS_PENDING', 'pending');
define('ISSUE_STATUS_REVIEWING', 'reviewing');
define('ISSUE_STATUS_INVESTIGATING', 'investigating');
define('ISSUE_STATUS_RESOLVED', 'resolved');
define('ISSUE_STATUS_CLOSED', 'closed');

// Priorities
define('PRIORITY_LOW', 'low');
define('PRIORITY_MEDIUM', 'medium');
define('PRIORITY_HIGH', 'high');
define('PRIORITY_URGENT', 'urgent');

// Report Status
define('REPORT_STATUS_DRAFT', 'draft');
define('REPORT_STATUS_SUBMITTED', 'submitted');
define('REPORT_STATUS_REVIEWED', 'reviewed');
define('REPORT_STATUS_ARCHIVED', 'archived');

// Feature Toggles
define('FEATURE_USER_REGISTRATION', true);
define('FEATURE_COMMENTING', true);
define('FEATURE_VOTING', true);

// Limits
define('MAX_TITLE_LENGTH', 255);
define('MAX_DESCRIPTION_LENGTH', 5000);
define('MAX_COMMENT_LENGTH', 1000);

// Logging
define('LOG_LEVEL_ERROR', 'ERROR');
define('LOG_LEVEL_WARNING', 'WARNING');
define('LOG_LEVEL_INFO', 'INFO');
define('LOG_LEVEL_DEBUG', 'DEBUG');

?>