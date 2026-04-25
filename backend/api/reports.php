<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../controllers/ReportController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$reportController = new ReportController($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$path = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));

if ($method === 'GET' && empty($path[0])) {
    $reportController->getAll();
} elseif ($method === 'GET' && isset($path[0]) && is_numeric($path[0])) {
    $reportController->getById($path[0]);
} elseif ($method === 'POST' && empty($path[0])) {
    $reportController->create();
} elseif ($method === 'PUT' && isset($path[0]) && is_numeric($path[0])) {
    $reportController->update($path[0]);
} elseif ($method === 'DELETE' && isset($path[0]) && is_numeric($path[0])) {
    $reportController->delete($path[0]);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}
?>