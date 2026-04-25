<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php'; // ✅ ADD THIS
require_once __DIR__ . '/../controllers/IssueController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$issueController = new IssueController($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$path = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));

if ($method === 'GET' && empty($path[0])) {
    $issueController->getAll();
} elseif ($method === 'GET' && isset($path[0]) && is_numeric($path[0])) {
    $issueController->getById($path[0]);
} elseif ($method === 'POST' && empty($path[0])) {
    $issueController->create();
} elseif ($method === 'POST' && isset($path[0]) && $path[1] === 'vote') {
    $issueController->vote($path[0]);
} elseif ($method === 'POST' && isset($path[0]) && $path[1] === 'comment') {
    $issueController->addComment($path[0]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}
?>