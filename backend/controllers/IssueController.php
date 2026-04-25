<?php
require_once __DIR__ . '/../models/Issue.php';
require_once __DIR__ . '/../models/Comment.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class IssueController {
    private $issueModel;
    private $commentModel;
    private $authMiddleware;
    
    public function __construct($pdo) {
        $this->issueModel = new Issue($pdo);
        $this->commentModel = new Comment($pdo);
        $this->authMiddleware = new AuthMiddleware();
    }
    
    public function getAll() {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        
        $filters = [];
        if (isset($_GET['status'])) $filters['status'] = $_GET['status'];
        if (isset($_GET['category'])) $filters['category'] = $_GET['category'];
        if (isset($_GET['search'])) $filters['search'] = $_GET['search'];
        
        $issues = $this->issueModel->getAll($filters, $limit, $offset);
        $total = $this->issueModel->getTotalCount($filters);
        
        $this->jsonResponse([
            'success' => true,
            'data' => $issues,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    public function getById($id) {
        $issue = $this->issueModel->getById($id);
        
        if (!$issue) {
            $this->jsonResponse(['error' => 'Issue not found'], 404);
            return;
        }
        
        $comments = $this->commentModel->getByIssueId($id);
        
        $this->jsonResponse([
            'success' => true,
            'issue' => $issue,
            'comments' => $comments
        ]);
    }
    
    public function create() {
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
            'description' => 'required|min:20',
            'category' => 'required'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $result = $this->issueModel->create($_SESSION['user_id'], $data);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Issue created successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to create issue'], 500);
        }
    }
    
    public function vote($issueId) {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $voteType = $data['vote_type'] ?? $_POST['vote_type'] ?? null;
        
        if (!in_array($voteType, ['upvote', 'downvote'])) {
            $this->jsonResponse(['error' => 'Invalid vote type'], 400);
            return;
        }
        
        $result = $this->issueModel->vote($_SESSION['user_id'], $issueId, $voteType);
        
        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Vote recorded']);
        } else {
            $this->jsonResponse(['error' => 'Failed to vote'], 500);
        }
    }
    
    public function addComment($issueId) {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $content = $data['content'] ?? $_POST['content'] ?? null;
        
        if (empty($content)) {
            $this->jsonResponse(['error' => 'Comment content is required'], 400);
            return;
        }
        
        $result = $this->commentModel->create([
            'user_id' => $_SESSION['user_id'],
            'issue_id' => $issueId,
            'content' => $content,
            'parent_id' => $data['parent_id'] ?? null
        ]);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Comment added successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to add comment'], 500);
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