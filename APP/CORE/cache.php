<?php
class Cache {
    private $driver;
    private $config;
    
    public function __construct($driver = 'file', $config = []) {
        $this->config = $config;
        
        switch ($driver) {
            case 'redis':
                $this->driver = new RedisCache($config);
                break;
            case 'memcached':
                $this->driver = new MemcachedCache($config);
                break;
            case 'file':
            default:
                $this->driver = new FileCache($config);
                break;
        }
    }
    
    public function get($key, $default = null) {
        return $this->driver->get($key, $default);
    }
    
    public function set($key, $value, $ttl = 3600) {
        return $this->driver->set($key, $value, $ttl);
    }
    
    public function delete($key) {
        return $this->driver->delete($key);
    }
    
    public function clear() {
        return $this->driver->clear();
    }
    
    public function has($key) {
        return $this->driver->has($key);
    }
}

class FileCache {
    private $path;
    private $prefix;
    
    public function __construct($config) {
        $this->path = $config['path'] ?? __DIR__ . '/../../cache/';
        $this->prefix = $config['prefix'] ?? 'app_';
        
        if (!is_dir($this->path)) {
            mkdir($this->path, 0755, true);
        }
    }
    
    public function get($key, $default = null) {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return $default;
        }
        
        $data = unserialize(file_get_contents($filename));
        
        if ($data['expiry'] !== null && $data['expiry'] < time()) {
            $this->delete($key);
            return $default;
        }
        
        return $data['value'];
    }
    
    public function set($key, $value, $ttl = 3600) {
        $filename = $this->getFilename($key);
        $expiry = $ttl ? time() + $ttl : null;
        
        $data = [
            'value' => $value,
            'expiry' => $expiry,
            'created' => time()
        ];
        
        return file_put_contents($filename, serialize($data), LOCK_EX) !== false;
    }
    
    public function delete($key) {
        $filename = $this->getFilename($key);
        
        if (file_exists($filename)) {
            return unlink($filename);
        }
        
        return false;
    }
    
    public function clear() {
        $files = glob($this->path . $this->prefix . '*');
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        return true;
    }
    
    public function has($key) {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return false;
        }
        
        $data = unserialize(file_get_contents($filename));
        
        if ($data['expiry'] !== null && $data['expiry'] < time()) {
            $this->delete($key);
            return false;
        }
        
        return true;
    }
    
    private function getFilename($key) {
        $key = md5($key);
        return $this->path . $this->prefix . $key . '.cache';
    }
}

// Exemple d'utilisation dans un modèle
class CachedStudent extends Student {
    private $cache;
    private $cache_ttl = 300; // 5 minutes
    
    public function __construct($db) {
        parent::__construct($db);
        $this->cache = new Cache('file', ['path' => __DIR__ . '/../../cache/']);
    }
    
    public function getAllStudents() {
        $cache_key = 'students_all';
        
        if ($this->cache->has($cache_key)) {
            return $this->cache->get($cache_key);
        }
        
        $result = parent::getAllStudents();
        $this->cache->set($cache_key, $result, $this->cache_ttl);
        
        return $result;
    }
    
    public function getStudentById($id) {
        $cache_key = 'student_' . $id;
        
        if ($this->cache->has($cache_key)) {
            return $this->cache->get($cache_key);
        }
        
        $result = parent::getStudentById($id);
        $this->cache->set($cache_key, $result, $this->cache_ttl);
        
        return $result;
    }
}
?>