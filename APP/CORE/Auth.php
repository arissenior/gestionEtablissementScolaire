<?php
class Auth {
    private $db;
    private $session_timeout = 1800; // 30 minutes

    public function __construct($db) {
        $this->db = $db;
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'],
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        session_start();
        
        // Régénération périodique de l'ID de session
        if (!isset($_SESSION['last_regeneration'])) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        } else if (time() - $_SESSION['last_regeneration'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }

    public function login($email, $password) {
        // Validation des entrées
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $query = "SELECT id, password, role, is_active FROM users WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password']) && $user['is_active']) {
            // Mot de passe correct, création de la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Mise à jour du dernier login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = :id";
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindValue(':id', $user['id'], PDO::PARAM_INT);
            $update_stmt->execute();
            
            return true;
        }
        
        return false;
    }

    public function isLoggedIn() {
        if (!isset($_SESSION['user_id'], $_SESSION['login_time'])) {
            return false;
        }
        
        // Vérification du timeout de session
        if (time() - $_SESSION['login_time'] > $this->session_timeout) {
            $this->logout();
            return false;
        }
        
        // Actualisation du temps de session à chaque activité
        $_SESSION['login_time'] = time();
        
        return true;
    }

    public function logout() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }

    public function hasRole($role) {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }
}
?>