<?php
class AuthMiddleware {
    
    public function handle() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse(['error' => 'Unauthorized - Please login'], 401);
            exit();
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            session_destroy();
            $this->jsonResponse(['error' => 'Session expired - Please login again'], 401);
            exit();
        }
        
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    public function requireRole($role) {
        $this->handle();
        
        if ($_SESSION['user_role'] !== $role && $_SESSION['user_role'] !== 'admin') {
            $this->jsonResponse(['error' => 'Forbidden - Insufficient permissions'], 403);
            exit();
        }
        
        return true;
    }
    
    public function requireAdmin() {
        return $this->requireRole('admin');
    }
    
    private function jsonResponse($data, $statusCode) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
?>