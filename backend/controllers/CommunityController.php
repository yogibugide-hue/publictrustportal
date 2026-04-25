<?php
require_once __DIR__ . '/../models/CommunityPost.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class CommunityController {
    private $postModel;
    private $authMiddleware;
    
    public function __construct($pdo) {
        $this->postModel = new CommunityPost($pdo);
        $this->authMiddleware = new AuthMiddleware();
    }
    
    public function getAllPosts() {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 15;
        $offset = ($page - 1) * $limit;
        
        $category = $_GET['category'] ?? null;
        $search = $_GET['search'] ?? null;
        
        $posts = $this->postModel->getAll($category, $search, $limit, $offset);
        $total = $this->postModel->getTotalCount($category, $search);
        
        $this->jsonResponse([
            'success' => true,
            'data' => $posts,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    public function getPost($id) {
        $post = $this->postModel->getById($id);
        
        if (!$post) {
            $this->jsonResponse(['error' => 'Post not found'], 404);
            return;
        }
        
        $this->jsonResponse(['success' => true, 'post' => $post]);
    }
    
    public function createPost() {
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
            'title' => 'required|min:5|max:255',
            'content' => 'required|min:20',
            'category' => 'required'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $data['user_id'] = $_SESSION['user_id'];
        $result = $this->postModel->create($data);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Post created successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to create post'], 500);
        }
    }
    
    public function likePost($id) {
        $this->authMiddleware->handle();
        
        $result = $this->postModel->like($_SESSION['user_id'], $id);
        
        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Post liked']);
        } else {
            $this->jsonResponse(['error' => 'Failed to like post'], 500);
        }
    }
    
    private function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
?>