<?php
class ApiAuth {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function authenticate() {
        // Vérifier la présence du token d'API
        $api_key = $this->getApiKey();
        
        if (!$api_key) {
            return false;
        }
        
        // Vérifier la validité du token
        $query = "SELECT u.* FROM users u 
                  INNER JOIN api_tokens t ON u.id = t.user_id 
                  WHERE t.token = :token AND t.expires_at > NOW() AND u.is_active = true";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':token', $api_key, PDO::PARAM_STR);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if ($user) {
            // Mettre à jour la date du dernier accès
            $update_query = "UPDATE api_tokens SET last_used = NOW() WHERE token = :token";
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindValue(':token', $api_key, PDO::PARAM_STR);
            $update_stmt->execute();
            
            // Stocker les informations de l'utilisateur
            $this->user = $user;
            return true;
        }
        
        return false;
    }
    
    private function getApiKey() {
        // Vérifier dans le header Authorization
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
            if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
                return $matches[1];
            }
        }
        
        // Vérifier dans les paramètres de requête
        if (isset($_GET['api_key'])) {
            return $_GET['api_key'];
        }
        
        return false;
    }
    
    public function getUser() {
        return $this->user;
    }
    
    public function generateToken($user_id, $name, $expires_in = 3600) {
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + $expires_in);
        
        $query = "INSERT INTO api_tokens (user_id, name, token, expires_at, created_at) 
                  VALUES (:user_id, :name, :token, :expires_at, NOW())";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':token', $token, PDO::PARAM_STR);
        $stmt->bindValue(':expires_at', $expires_at, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            return $token;
        }
        
        return false;
    }
}
?>