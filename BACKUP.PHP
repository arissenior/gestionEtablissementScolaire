<?php
require_once __DIR__ . '/../config/bootstrap.php';

class BackupManager {
    private $db;
    private $backup_path;
    private $retention_days;
    
    public function __construct($db, $backup_path, $retention_days = 30) {
        $this->db = $db;
        $this->backup_path = $backup_path;
        $this->retention_days = $retention_days;
        
        if (!is_dir($this->backup_path)) {
            mkdir($this->backup_path, 0755, true);
        }
    }
    
    public function createBackup() {
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "backup_{$timestamp}.sql";
        $filepath = $this->backup_path . '/' . $filename;
        
        // Récupérer la configuration de la base de données
        $config = include __DIR__ . '/../config/database.php';
        
        // Commande pg_dump
        $command = "PGPASSWORD='{$config['password']}' pg_dump -h {$config['host']} -U {$config['username']} -d {$config['dbname']} -F c -f {$filepath} 2>&1";
        
        // Exécuter la commande
        exec($command, $output, $return_var);
        
        if ($return_var !== 0) {
            error_log("Backup failed: " . implode("\n", $output));
            return false;
        }
        
        // Compression
        $compressed_file = $filepath . '.gz';
        $gz = gzopen($compressed_file, 'w9');
        gzwrite($gz, file_get_contents($filepath));
        gzclose($gz);
        
        // Supprimer le fichier non compressé
        unlink($filepath);
        
        // Nettoyer les anciens backups
        $this->cleanupOldBackups();
        
        return $compressed_file;
    }
    
    private function cleanupOldBackups() {
        $files = glob($this->backup_path . '/backup_*.sql.gz');
        $now = time();
        
        foreach ($files as $file) {
            if (is_file($file)) {
                // Vérifier l'âge du fichier
                if ($now - filemtime($file) >= $this->retention_days * 24 * 3600) {
                    unlink($file);
                }
            }
        }
    }
    
    public function restoreBackup($filename) {
        $filepath = $this->backup_path . '/' . $filename;
        
        if (!file_exists($filepath)) {
            throw new Exception("Backup file not found: {$filename}");
        }
        
        // Décompression
        $gz = gzopen($filepath, 'r');
        $sql_file = str_replace('.gz', '', $filepath);
        $out = fopen($sql_file, 'wb');
        
        while (!gzeof($gz)) {
            fwrite($out, gzread($gz, 4096));
        }
        
        fclose($out);
        gzclose($gz);
        
        // Récupérer la configuration de la base de données
        $config = include __DIR__ . '/../config/database.php';
        
        // Commande pg_restore
        $command = "PGPASSWORD='{$config['password']}' pg_restore -h {$config['host']} -U {$config['username']} -d {$config['dbname']} -c {$sql_file} 2>&1";
        
        // Exécuter la commande
        exec($command, $output, $return_var);
        
        // Supprimer le fichier décompressé
        unlink($sql_file);
        
        if ($return_var !== 0) {
            error_log("Restore failed: " . implode("\n", $output));
            return false;
        }
        
        return true;
    }
    
    public function listBackups() {
        $files = glob($this->backup_path . '/backup_*.sql.gz');
        $backups = [];
        
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'modified' => filemtime($file)
            ];
        }
        
        // Trier par date (plus récent d'abord)
        usort($backups, function($a, $b) {
            return $b['modified'] - $a['modified'];
        });
        
        return $backups;
    }
}

// Exécution du backup si le script est appelé directement
if (php_sapi_name() === 'cli') {
    $backup_manager = new BackupManager($db, __DIR__ . '/../backups', 30);
    $result = $backup_manager->createBackup();
    
    if ($result) {
        echo "Backup created successfully: " . basename($result) . "\n";
    } else {
        echo "Backup failed\n";
        exit(1);
    }
}
?>