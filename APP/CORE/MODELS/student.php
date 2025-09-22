<?php
class Student {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }

    public function getAllStudents() {
        $query = "SELECT s.*, c.name as class_name 
                  FROM students s 
                  LEFT JOIN classes c ON s.class_id = c.id 
                  WHERE s.is_active = true 
                  ORDER BY s.last_name, s.first_name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getStudentById($id) {
        $query = "SELECT s.*, c.name as class_name 
                  FROM students s 
                  LEFT JOIN classes c ON s.class_id = c.id 
                  WHERE s.id = :id AND s.is_active = true";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function createStudent($data) {
        $query = "INSERT INTO students 
                  (first_name, last_name, date_of_birth, gender, address, parent_name, parent_phone, class_id, created_at) 
                  VALUES 
                  (:first_name, :last_name, :date_of_birth, :gender, :address, :parent_name, :parent_phone, :class_id, NOW())";
        
        $stmt = $this->db->prepare($query);
        
        // Liaison des valeurs avec validation
        $stmt->bindValue(':first_name', Validator::sanitizeInput($data['first_name']), PDO::PARAM_STR);
        $stmt->bindValue(':last_name', Validator::sanitizeInput($data['last_name']), PDO::PARAM_STR);
        $stmt->bindValue(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
        $stmt->bindValue(':gender', $data['gender'], PDO::PARAM_STR);
        $stmt->bindValue(':address', Validator::sanitizeInput($data['address']), PDO::PARAM_STR);
        $stmt->bindValue(':parent_name', Validator::sanitizeInput($data['parent_name']), PDO::PARAM_STR);
        $stmt->bindValue(':parent_phone', Validator::sanitizeInput($data['parent_phone']), PDO::PARAM_STR);
        $stmt->bindValue(':class_id', $data['class_id'], PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function updateStudent($id, $data) {
        $query = "UPDATE students SET 
                  first_name = :first_name, 
                  last_name = :last_name, 
                  date_of_birth = :date_of_birth, 
                  gender = :gender, 
                  address = :address, 
                  parent_name = :parent_name, 
                  parent_phone = :parent_phone, 
                  class_id = :class_id, 
                  updated_at = NOW() 
                  WHERE id = :id AND is_active = true";
        
        $stmt = $this->db->prepare($query);
        
        // Liaison des valeurs
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':first_name', Validator::sanitizeInput($data['first_name']), PDO::PARAM_STR);
        $stmt->bindValue(':last_name', Validator::sanitizeInput($data['last_name']), PDO::PARAM_STR);
        $stmt->bindValue(':date_of_birth', $data['date_of_birth'], PDO::PARAM_STR);
        $stmt->bindValue(':gender', $data['gender'], PDO::PARAM_STR);
        $stmt->bindValue(':address', Validator::sanitizeInput($data['address']), PDO::PARAM_STR);
        $stmt->bindValue(':parent_name', Validator::sanitizeInput($data['parent_name']), PDO::PARAM_STR);
        $stmt->bindValue(':parent_phone', Validator::sanitizeInput($data['parent_phone']), PDO::PARAM_STR);
        $stmt->bindValue(':class_id', $data['class_id'], PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    public function deleteStudent($id) {
        // Soft delete pour conserver l'historique
        $query = "UPDATE students SET is_active = false, deleted_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
?>