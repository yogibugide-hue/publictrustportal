<?php
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class ReportController {
    private $reportModel;
    private $authMiddleware;
    
    public function __construct($pdo) {
        $this->reportModel = new Report($pdo);
        $this->authMiddleware = new AuthMiddleware();
    }
    
    public function getAll() {
        $this->authMiddleware->handle();
        
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        
        $reports = $this->reportModel->getByUser($_SESSION['user_id'], $limit, $offset);
        $total = $this->reportModel->getUserReportCount($_SESSION['user_id']);
        
        $this->jsonResponse([
            'success' => true,
            'data' => $reports,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    public function getById($id) {
        $this->authMiddleware->handle();
        
        $report = $this->reportModel->getById($id);
        
        if (!$report) {
            $this->jsonResponse(['error' => 'Report not found'], 404);
            return;
        }
        
        if ($report['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin') {
            $this->jsonResponse(['error' => 'Unauthorized'], 403);
            return;
        }
        
        $this->jsonResponse(['success' => true, 'report' => $report]);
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
            'content' => 'required|min:50',
            'type' => 'required'
        ]);
        
        if ($validator->fails()) {
            $this->jsonResponse(['errors' => $validator->errors()], 400);
            return;
        }
        
        $data['user_id'] = $_SESSION['user_id'];
        $result = $this->reportModel->create($data);
        
        if ($result) {
            $this->jsonResponse([
                'success' => true,
                'message' => 'Report submitted successfully'
            ], 201);
        } else {
            $this->jsonResponse(['error' => 'Failed to submit report'], 500);
        }
    }
    
    public function update($id) {
        $this->authMiddleware->handle();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
            return;
        }
        
        $report = $this->reportModel->getById($id);
        
        if (!$report) {
            $this->jsonResponse(['error' => 'Report not found'], 404);
            return;
        }
        
        if ($report['user_id'] != $_SESSION['user_id']) {
            $this->jsonResponse(['error' => 'Unauthorized'], 403);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $this->reportModel->update($id, $data);
        
        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Report updated']);
        } else {
            $this->jsonResponse(['error' => 'Failed to update report'], 500);
        }
    }
    
    public function delete($id) {
        $this->authMiddleware->handle();
        
        $report = $this->reportModel->getById($id);
        
        if (!$report) {
            $this->jsonResponse(['error' => 'Report not found'], 404);
            return;
        }
        
        if ($report['user_id'] != $_SESSION['user_id'] && $_SESSION['user_role'] !== 'admin') {
            $this->jsonResponse(['error' => 'Unauthorized'], 403);
            return;
        }
        
        $result = $this->reportModel->delete($id);
        
        if ($result) {
            $this->jsonResponse(['success' => true, 'message' => 'Report deleted']);
        } else {
            $this->jsonResponse(['error' => 'Failed to delete report'], 500);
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