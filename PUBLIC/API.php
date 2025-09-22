<?php
require_once '../config/bootstrap.php';

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: " . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Authentification API
$api_auth = new ApiAuth($db);
if (!$api_auth->authenticate()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit();
}

// Router API
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri_parts = explode('/', trim($request_uri, '/'));
array_shift($uri_parts); // Remove 'api'

$resource = $uri_parts[0] ?? '';
$id = $uri_parts[1] ?? null;

switch ($resource) {
    case 'students':
        $controller = new ApiStudentController($db, $api_auth);
        break;
    case 'teachers':
        $controller = new ApiTeacherController($db, $api_auth);
        break;
    case 'classes':
        $controller = new ApiClassController($db, $api_auth);
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Resource not found']);
        exit();
}

$method = $_SERVER['REQUEST_METHOD'];
switch ($method) {
    case 'GET':
        if ($id) {
            $controller->show($id);
        } else {
            $controller->index();
        }
        break;
    case 'POST':
        $controller->create();
        break;
    case 'PUT':
        if ($id) {
            $controller->update($id);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID required']);
        }
        break;
    case 'DELETE':
        if ($id) {
            $controller->delete($id);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID required']);
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
?>