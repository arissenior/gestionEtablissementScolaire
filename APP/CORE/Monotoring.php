<?php
class Monitoring {
    private $db;
    private $log_path;
    
    public function __construct($db, $log_path = null) {
        $this->db = $db;
        $this->log_path = $log_path ?? __DIR__ . '/../../logs/';
        
        if (!is_dir($this->log_path)) {
            mkdir($this->log_path, 0755, true);
        }
    }
    
    public function logRequest($request_data = []) {
        $default_data = [
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'referer' => $_SERVER['HTTP_REFERER'] ?? '',
            'timestamp' => time(),
            'execution_time' => 0,
            'memory_usage' => memory_get_usage(true),
            'peak_memory_usage' => memory_get_peak_usage(true)
        ];
        
        $log_data = array_merge($default_data, $request_data);
        
        // Enregistrer dans la base de données
        $this->logToDatabase($log_data);
        
        // Enregistrer dans un fichier
        $this->logToFile($log_data);
    }
    
    private function logToDatabase($data) {
        try {
            $query = "INSERT INTO request_logs 
                     (method, uri, ip, user_agent, referer, execution_time, memory_usage, peak_memory_usage, created_at) 
                     VALUES 
                     (:method, :uri, :ip, :user_agent, :referer, :execution_time, :memory_usage, :peak_memory_usage, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':method' => $data['method'],
                ':uri' => substr($data['uri'], 0, 500),
                ':ip' => $data['ip'],
                ':user_agent' => substr($data['user_agent'], 0, 500),
                ':referer' => substr($data['referer'], 0, 500),
                ':execution_time' => $data['execution_time'],
                ':memory_usage' => $data['memory_usage'],
                ':peak_memory_usage' => $data['peak_memory_usage']
            ]);
        } catch (Exception $e) {
            // En cas d'erreur, logguer dans un fichier
            error_log("Failed to log to database: " . $e->getMessage());
        }
    }
    
    private function logToFile($data) {
        $log_file = $this->log_path . 'requests_' . date('Y-m-d') . '.log';
        $log_line = json_encode($data) . PHP_EOL;
        
        file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
    }
    
    public function logSecurityEvent($event_type, $description, $user_id = null, $severity = 'medium') {
        $data = [
            'event_type' => $event_type,
            'description' => $description,
            'user_id' => $user_id,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'severity' => $severity,
            'timestamp' => time()
        ];
        
        // Enregistrer dans la base de données
        try {
            $query = "INSERT INTO security_logs 
                     (event_type, description, user_id, ip, user_agent, severity, created_at) 
                     VALUES 
                     (:event_type, :description, :user_id, :ip, :user_agent, :severity, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':event_type' => $data['event_type'],
                ':description' => $data['description'],
                ':user_id' => $data['user_id'],
                ':ip' => $data['ip'],
                ':user_agent' => $data['user_agent'],
                ':severity' => $data['severity']
            ]);
        } catch (Exception $e) {
            error_log("Failed to log security event: " . $e->getMessage());
        }
        
        // Enregistrer dans un fichier
        $log_file = $this->log_path . 'security_' . date('Y-m-d') . '.log';
        $log_line = json_encode($data) . PHP_EOL;
        
        file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
        
        // Alerter en cas d'événement critique
        if ($severity === 'high') {
            $this->sendSecurityAlert($data);
        }
    }
    
    private function sendSecurityAlert($data) {
        // Implémenter l'envoi d'alertes (email, SMS, etc.)
        // Cette méthode peut être étendue selon les besoins
        
        $subject = "ALERTE SÉCURITÉ: {$data['event_type']}";
        $message = "Une alerte de sécurité a été déclenchée:\n\n";
        $message .= "Type: {$data['event_type']}\n";
        $message .= "Description: {$data['description']}\n";
        $message .= "IP: {$data['ip']}\n";
        $message .= "User Agent: {$data['user_agent']}\n";
        $message .= "Date: " . date('Y-m-d H:i:s', $data['timestamp']) . "\n";
        
        // Exemple d'envoi par email
        // mail('admin@example.com', $subject, $message);
        
        error_log("SECURITY ALERT: " . $message);
    }
    
    public function getPerformanceStats($period = 'day') {
        $query = "SELECT 
                     DATE(created_at) as date,
                     COUNT(*) as total_requests,
                     AVG(execution_time) as avg_execution_time,
                     MAX(execution_time) as max_execution_time,
                     AVG(memory_usage) as avg_memory_usage,
                     MAX(peak_memory_usage) as max_memory_usage
                  FROM request_logs 
                  WHERE created_at >= :start_date
                  GROUP BY DATE(created_at)
                  ORDER BY date DESC";
        
        $start_date = date('Y-m-d', strtotime("-1 {$period}"));
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':start_date', $start_date, PDO::PARAM_STR);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public function getSecurityEvents($severity = null, $limit = 100) {
        $query = "SELECT * FROM security_logs ";
        $params = [];
        
        if ($severity) {
            $query .= "WHERE severity = :severity ";
            $params[':severity'] = $severity;
        }
        
        $query .= "ORDER BY created_at DESC LIMIT :limit";
        $params[':limit'] = $limit;
        
        $stmt = $this->db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>