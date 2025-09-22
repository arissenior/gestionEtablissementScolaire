<?php
class ApiStudentController {
    private $db;
    private $auth;
    private $studentModel;
    
    public function __construct($db, $auth) {
        $this->db = $db;
        $this->auth = $auth;
        $this->studentModel = new Student($db);
    }
    
    public function index() {
        try {
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 20;
            $filters = $_GET['filters'] ?? [];
            
            $students = $this->studentModel->getAllStudents($page, $limit, $filters);
            $total = $this->studentModel->countStudents($filters);
            
            header('HTTP/1.1 200 OK');
            echo json_encode([
                'data' => $students,
                'pagination' => [
                    'page' => (int)$page,
                    'limit' => (int)$limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    public function show($id) {
        try {
            if (!is_numeric($id)) {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['error' => 'Invalid ID']);
                return;
            }
            
            $student = $this->studentModel->getStudentById($id);
            
            if (!$student) {
                header('HTTP/1.1 404 Not Found');
                echo json_encode(['error' => 'Student not found']);
                return;
            }
            
            header('HTTP/1.1 200 OK');
            echo json_encode(['data' => $student]);
        } catch (Exception $e) {
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    public function create() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['error' => 'Invalid JSON']);
                return;
            }
            
            // Validation des données
            $errors = $this->validateStudentData($input);
            
            if (!empty($errors)) {
                header('HTTP/1.1 422 Unprocessable Entity');
                echo json_encode(['errors' => $errors]);
                return;
            }
            
            $id = $this->studentModel->createStudent($input);
            
            header('HTTP/1.1 201 Created');
            echo json_encode([
                'message' => 'Student created successfully',
                'id' => $id
            ]);
        } catch (Exception $e) {
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    public function update($id) {
        try {
            if (!is_numeric($id)) {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['error' => 'Invalid ID']);
                return;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['error' => 'Invalid JSON']);
                return;
            }
            
            // Vérifier si l'étudiant existe
            $existing = $this->studentModel->getStudentById($id);
            if (!$existing) {
                header('HTTP/1.1 404 Not Found');
                echo json_encode(['error' => 'Student not found']);
                return;
            }
            
            // Validation des données
            $errors = $this->validateStudentData($input, false);
            
            if (!empty($errors)) {
                header('HTTP/1.1 422 Unprocessable Entity');
                echo json_encode(['errors' => $errors]);
                return;
            }
            
            $success = $this->studentModel->updateStudent($id, $input);
            
            if ($success) {
                header('HTTP/1.1 200 OK');
                echo json_encode(['message' => 'Student updated successfully']);
            } else {
                header('HTTP/1.1 500 Internal Server Error');
                echo json_encode(['error' => 'Failed to update student']);
            }
        } catch (Exception $e) {
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    public function delete($id) {
        try {
            if (!is_numeric($id)) {
                header('HTTP/1.1 400 Bad Request');
                echo json_encode(['error' => 'Invalid ID']);
                return;
            }
            
            // Vérifier si l'étudiant existe
            $existing = $this->studentModel->getStudentById($id);
            if (!$existing) {
                header('HTTP/1.1 404 Not Found');
                echo json_encode(['error' => 'Student not found']);
                return;
            }
            
            $success = $this->studentModel->deleteStudent($id);
            
            if ($success) {
                header('HTTP/1.1 200 OK');
                echo json_encode(['message' => 'Student deleted successfully']);
            } else {
                header('HTTP/1.1 500 Internal Server Error');
                echo json_encode(['error' => 'Failed to delete student']);
            }
        } catch (Exception $e) {
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    private function validateStudentData($data, $isCreate = true) {
        $errors = [];
        
        if ($isCreate) {
            if (empty($data['first_name'])) {
                $errors[] = 'First name is required';
            } elseif (!Validator::validateName($data['first_name'])) {
                $errors[] = 'First name is invalid';
            }
            
            if (empty($data['last_name'])) {
                $errors[] = 'Last name is required';
            } elseif (!Validator::validateName($data['last_name'])) {
                $errors[] = 'Last name is invalid';
            }
            
            if (empty($data['date_of_birth'])) {
                $errors[] = 'Date of birth is required';
            } elseif (!Validator::validateDate($data['date_of_birth'])) {
                $errors[] = 'Date of birth is invalid';
            }
        } else {
            if (isset($data['first_name']) && !Validator::validateName($data['first_name'])) {
                $errors[] = 'First name is invalid';
            }
            
            if (isset($data['last_name']) && !Validator::validateName($data['last_name'])) {
                $errors[] = 'Last name is invalid';
            }
            
            if (isset($data['date_of_birth']) && !Validator::validateDate($data['date_of_birth'])) {
                $errors[] = 'Date of birth is invalid';
            }
        }
        
        if (isset($data['email']) && !Validator::validateEmail($data['email'])) {
            $errors[] = 'Email is invalid';
        }
        
        return $errors;
    }
}
?>