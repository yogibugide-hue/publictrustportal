<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/functions.php';

class AuthController {
    private $userModel;
    
    public function __construct($pdo) {
        $this->userModel = new User($pdo);
    }
    
    public function register() {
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
            'name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'confirm_password' => 'required|matches:password'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $result = $this->userModel->register(
            $data['name'],
            $data['email'],
            $data['password'],
            $data['role'] ?? 'citizen'
        );
        
        if ($result['success']) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Registration successful',
                'user_id' => $result['user_id']
            ], 201);
        } else {
            $this->jsonResponse(['error' => $result['error']], 400);
        }
    }
    
    public function login() {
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
            'email' => 'required|email',
            'password' => 'required'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $result = $this->userModel->login($data['email'], $data['password']);
        
        if ($result['success']) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $_SESSION['user_id'],
                    'name' => $_SESSION['user_name'],
                    'email' => $_SESSION['user_email'],
                    'role' => $_SESSION['user_role']
                ]
            ]);
        } else {
            $this->jsonResponse(['error' => $result['error']], 401);
        }
    }
    
    public function logout() {
        session_destroy();
        $this->jsonResponse(['success' => true, 'message' => 'Logged out successfully']);
    }
    
    public function getCurrentUser() {
        if (!isLoggedIn()) {
            $this->jsonResponse(['error' => 'Unauthorized'], 401);
            return;
        }
        
        $user = $this->userModel->getUserById($_SESSION['user_id']);
        $this->jsonResponse(['user' => $user]);
    }
    
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
?>