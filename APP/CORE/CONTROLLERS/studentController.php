<?php
class StudentController {
    private $db;
    private $studentModel;
    private $auth;
    
    public function __construct($db, $auth) {
        $this->db = $db;
        $this->auth = $auth;
        $this->studentModel = new Student($db);
    }
    
    public function index() {
        // Vérification de l'authentification et des autorisations
        if (!$this->auth->isLoggedIn() || !$this->auth->hasRole('admin')) {
            header('HTTP/1.1 403 Forbidden');
            echo "Accès refusé";
            exit();
        }
        
        $students = $this->studentModel->getAllStudents();
        require_once '../app/views/students/index.php';
    }
    
    public function show($id) {
        if (!$this->auth->isLoggedIn()) {
            header('Location: /login');
            exit();
        }
        
        $student = $this->studentModel->getStudentById($id);
        
        if (!$student) {
            header('HTTP/1.1 404 Not Found');
            echo "Élève non trouvé";
            exit();
        }
        
        require_once '../app/views/students/show.php';
    }
    
    public function create() {
        if (!$this->auth->isLoggedIn() || !$this->auth->hasRole('admin')) {
            header('HTTP/1.1 403 Forbidden');
            echo "Accès refusé";
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validation CSRF
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                header('HTTP/1.1 403 Forbidden');
                echo "Token CSRF invalide";
                exit();
            }
            
            // Validation des données
            $errors = [];
            
            if (!Validator::validateName($_POST['first_name'])) {
                $errors[] = "Le prénom n'est pas valide";
            }
            
            if (!Validator::validateName($_POST['last_name'])) {
                $errors[] = "Le nom n'est pas valide";
            }
            
            if (!Validator::validateDate($_POST['date_of_birth'])) {
                $errors[] = "La date de naissance n'est pas valide";
            }
            
            if (empty($errors)) {
                $success = $this->studentModel->createStudent($_POST);
                
                if ($success) {
                    header('Location: /students?success=created');
                    exit();
                } else {
                    $errors[] = "Erreur lors de la création de l'élève";
                }
            }
        }
        
        // Génération du token CSRF
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        require_once '../app/views/students/create.php';
    }
}
?>