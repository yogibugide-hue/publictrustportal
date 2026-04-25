<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class UserController {
    private $userModel;
    private $authMiddleware;
    
    public function __construct($pdo) {
        $this->userModel = new User($pdo);
        $this->authMiddleware = new AuthMiddleware();
    }
    
    // Get all users (admin only)
    public function getAllUsers() {
        $this->authMiddleware->requireAdmin();
        
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? null;
        
        $users = $this->userModel->getAllUsers($search, $limit, $offset);
        $total = $this->userModel->getTotalUsersCount($search);
        
        $this->jsonResponse([
            'success' => true,
            'data' => $users,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    // Get current user profile
    public function getProfile() {
        $this->authMiddleware->handle();
        
        $user = $this->userModel->getUserById($_SESSION['user_id']);
        
        if (!$user) {
            $this->jsonResponse(['error' => 'User not found'], 404);
            return;
        }
        
        $this->jsonResponse([
            'success' => true,
            'user' => $user
        ]);
    }
    
    // Update user profile
    public function updateProfile() {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }
        
        $validator = new Validation();
        $validator->validate($data, [
            'name' => 'min:2|max:100',
            'bio' => 'max:500',
            'email' => 'email'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $updateData = [];
        if (isset($data['name'])) $updateData['name'] = $data['name'];
        if (isset($data['bio'])) $updateData['bio'] = $data['bio'];
        if (isset($data['email'])) $updateData['email'] = $data['email'];
        
        $result = $this->userModel->updateProfile($_SESSION['user_id'], $updateData);
        
        if ($result) {
            if (isset($data['name'])) {
                $_SESSION['user_name'] = $data['name'];
            }
            if (isset($data['email'])) {
                $_SESSION['user_email'] = $data['email'];
            }
            
            $this->jsonResponse([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to update profile'], 500);
        }
    }
    
    // Upload avatar
    public function uploadAvatar() {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonResponse(['error' => 'No file uploaded or upload error'], 400);
            return;
        }
        
        $filename = uploadFile($_FILES['avatar'], 'uploads/avatars/', ['jpg', 'jpeg', 'png', 'gif']);
        
        if ($filename) {
            $result = $this->userModel->updateProfile($_SESSION['user_id'], ['avatar' => $filename]);
            
            if ($result) {
                $this->jsonResponse([
                    'success' => true,
                    'message' => 'Avatar uploaded successfully',
                    'avatar' => BASE_URL . '/uploads/avatars/' . $filename
                ]);
            } else {
                $this->jsonResponse(['error' => 'Failed to save avatar'], 500);
            }
        } else {
            $this->jsonResponse(['error' => 'Invalid file type or file too large'], 400);
        }
    }
    
    // Change password
    public function changePassword() {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }
        
        $validator = new Validation();
        $validator->validate($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:6',
            'confirm_password' => 'required|matches:new_password'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        // Verify current password
        $user = $this->userModel->getUserById($_SESSION['user_id']);
        if (!$user || !password_verify($data['current_password'], $user['password'])) {
            $this->jsonResponse(['error' => 'Current password is incorrect'], 401);
            return;
        }
        
        $result = $this->userModel->changePassword($_SESSION['user_id'], $data['new_password']);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to change password'], 500);
        }
    }
    
    // Get user by ID
    public function getUserById($id) {
        $this->authMiddleware->handle();
        
        if ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_id'] != $id) {
            $this->jsonResponse(['error' => 'Unauthorized'], 403);
            return;
        }
        
        $user = $this->userModel->getUserById($id);
        
        if (!$user) {
            $this->jsonResponse(['error' => 'User not found'], 404);
            return;
        }
        
        // Get user statistics
        $stats = $this->userModel->getUserStats($id);
        
        $this->jsonResponse([
            'success' => true,
            'user' => $user,
            'stats' => $stats
        ]);
    }
    
    // Update user role (admin only)
    public function updateUserRole($id) {
        $this->authMiddleware->requireAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $role = $data['role'] ?? null;
        
        $allowedRoles = ['citizen', 'advocate', 'researcher', 'admin'];
        if (!in_array($role, $allowedRoles)) {
            $this->jsonResponse(['error' => 'Invalid role'], 400);
            return;
        }
        
        $result = $this->userModel->updateUserRole($id, $role);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'User role updated successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to update user role'], 500);
        }
    }
    
    // Delete user (admin only)
    public function deleteUser($id) {
        $this->authMiddleware->requireAdmin();
        
        if ($id == $_SESSION['user_id']) {
            $this->jsonResponse(['error' => 'Cannot delete your own account'], 400);
            return;
        }
        
        $result = $this->userModel->deleteUser($id);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to delete user'], 500);
        }
    }
    
    // Get user activity
    public function getUserActivity($id) {
        $this->authMiddleware->handle();
        
        if ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_id'] != $id) {
            $this->jsonResponse(['error' => 'Unauthorized'], 403);
            return;
        }
        
        $limit = $_GET['limit'] ?? 10;
        $activity = $this->userModel->getUserActivity($id, $limit);
        
        $this->jsonResponse([
            'success' => true,
            'activity' => $activity
        ]);
    }
    
    // Forgot password - send reset link
    public function forgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? $_POST['email'] ?? null;
        
        if (!$email) {
            $this->jsonResponse(['error' => 'Email is required'], 400);
            return;
        }
        
        $result = $this->userModel->sendPasswordResetLink($email);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Password reset link sent to your email'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Email not found'], 404);
        }
    }
    
    // Reset password
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }
        
        $validator = new Validation();
        $validator->validate($data, [
            'token' => 'required',
            'password' => 'required|min:6',
            'confirm_password' => 'required|matches:password'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $result = $this->userModel->resetPassword($data['token'], $data['password']);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Password reset successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Invalid or expired token'], 400);
        }
    }
    
    // Get user notifications
    public function getNotifications() {
        $this->authMiddleware->handle();
        
        $limit = $_GET['limit'] ?? 20;
        $unreadOnly = isset($_GET['unread']) && $_GET['unread'] === 'true';
        
        $notifications = $this->userModel->getNotifications($_SESSION['user_id'], $limit, $unreadOnly);
        $unreadCount = $this->userModel->getUnreadNotificationCount($_SESSION['user_id']);
        
        $this->jsonResponse([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }
    
    // Mark notification as read
    public function markNotificationRead($notificationId) {
        $this->authMiddleware->handle();
        
        $result = $this->userModel->markNotificationRead($_SESSION['user_id'], $notificationId);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to mark notification as read'], 500);
        }
    }
    
    // Mark all notifications as read
    public function markAllNotificationsRead() {
        $this->authMiddleware->handle();
        
        $result = $this->userModel->markAllNotificationsRead($_SESSION['user_id']);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to mark notifications as read'], 500);
        }
    }
    
    // Verify email
    public function verifyEmail() {
        $token = $_GET['token'] ?? null;
        
        if (!$token) {
            $this->jsonResponse(['error' => 'Verification token is required'], 400);
            return;
        }
        
        $result = $this->userModel->verifyEmail($token);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Email verified successfully'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Invalid or expired verification token'], 400);
        }
    }
    
    // Resend verification email
    public function resendVerification() {
        $this->authMiddleware->handle();
        
        $result = $this->userModel->resendVerificationEmail($_SESSION['user_id']);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Verification email sent'
            ]);
        } else {
            $this->jsonResponse(['error' => 'Failed to send verification email'], 500);
        }
    }
    
    // Get user statistics (admin only)
    public function getUserStatistics() {
        $this->authMiddleware->requireAdmin();
        
        $stats = $this->userModel->getUserStatistics();
        
        $this->jsonResponse([
            'success' => true,
            'statistics' => $stats
        ]);
    }
    
    // Search users (admin only)
    public function searchUsers() {
        $this->authMiddleware->requireAdmin();
        
        $query = $_GET['q'] ?? '';
        $limit = $_GET['limit'] ?? 10;
        
        if (strlen($query) < 2) {
            $this->jsonResponse(['error' => 'Search query must be at least 2 characters'], 400);
            return;
        }
        
        $users = $this->userModel->searchUsers($query, $limit);
        
        $this->jsonResponse([
            'success' => true,
            'users' => $users
        ]);
    }
    
    // JSON response helper
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
?>