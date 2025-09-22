<?php
use PHPUnit\Framework\TestCase;

class StudentTest extends TestCase {
    private $db;
    private $student;
    
    protected function setUp(): void {
        // Configuration d'une base de données de test (SQLite en mémoire)
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Création des tables
        $this->createTables();
        
        $this->student = new Student($this->db);
    }
    
    private function createTables() {
        $this->db->exec("
            CREATE TABLE students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL,
                date_of_birth DATE NOT NULL,
                gender TEXT,
                address TEXT,
                parent_name TEXT,
                parent_phone TEXT,
                class_id INTEGER,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $this->db->exec("
            CREATE TABLE classes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                level TEXT,
                capacity INTEGER,
                teacher_id INTEGER,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Insertion de données de test
        $this->db->exec("
            INSERT INTO classes (name, level, capacity) 
            VALUES ('6ème A', '6ème', 30)
        ");
    }
    
    public function testCreateStudent() {
        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2010-05-15',
            'gender' => 'male',
            'address' => '123 Main St',
            'parent_name' => 'Jane Doe',
            'parent_phone' => '555-1234',
            'class_id' => 1
        ];
        
        $result = $this->student->createStudent($data);
        $this->assertTrue($result);
        
        // Vérifier que l'élève a bien été inséré
        $stmt = $this->db->query("SELECT * FROM students WHERE first_name = 'John'");
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('Doe', $student['last_name']);
    }
    
    public function testGetStudentById() {
        // Insérer un étudiant de test
        $this->db->exec("
            INSERT INTO students (first_name, last_name, date_of_birth, class_id)
            VALUES ('Alice', 'Smith', '2011-03-22', 1)
        ");
        
        $student = $this->student->getStudentById(1);
        $this->assertIsArray($student);
        $this->assertEquals('Alice', $student['first_name']);
    }
    
    public function testGetAllStudents() {
        // Insérer plusieurs étudiants de test
        $this->db->exec("
            INSERT INTO students (first_name, last_name, date_of_birth, class_id)
            VALUES 
            ('Alice', 'Smith', '2011-03-22', 1),
            ('Bob', 'Johnson', '2010-11-05', 1),
            ('Charlie', 'Brown', '2011-07-14', 1)
        ");
        
        $students = $this->student->getAllStudents();
        $this->assertCount(3, $students);
    }
    
    public function testUpdateStudent() {
        // Insérer un étudiant de test
        $this->db->exec("
            INSERT INTO students (first_name, last_name, date_of_birth, class_id)
            VALUES ('Alice', 'Smith', '2011-03-22', 1)
        ");
        
        $data = [
            'first_name' => 'Alicia',
            'last_name' => 'Smith',
            'date_of_birth' => '2011-03-22',
            'class_id' => 1
        ];
        
        $result = $this->student->updateStudent(1, $data);
        $this->assertTrue($result);
        
        // Vérifier la mise à jour
        $stmt = $this->db->query("SELECT * FROM students WHERE id = 1");
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('Alicia', $student['first_name']);
    }
    
    public function testDeleteStudent() {
        // Insérer un étudiant de test
        $this->db->exec("
            INSERT INTO students (first_name, last_name, date_of_birth, class_id)
            VALUES ('Alice', 'Smith', '2011-03-22', 1)
        ");
        
        $result = $this->student->deleteStudent(1);
        $this->assertTrue($result);
        
        // Vérifier la suppression (soft delete)
        $stmt = $this->db->query("SELECT * FROM students WHERE id = 1");
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals(0, $student['is_active']);
    }
    
    protected function tearDown(): void {
        $this->db = null;
        $this->student = null;
    }
}
?>