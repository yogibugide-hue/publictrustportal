<?php
class GuestMiddleware {
    
    public function handle() {
        if (isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit();
        }
        
        return true;
    }
    
    public function redirectIfAuthenticated($redirectTo = '/dashboard.php') {
        if (isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . $redirectTo);
            exit();
        }
        
        return true;
    }
}
?>