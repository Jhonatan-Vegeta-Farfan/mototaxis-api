<?php
require_once __DIR__ . '/../config/api_config.php';

class TokenManager {
    private $db;
    
    public function __construct() {
        $this->db = ApiConfig::getTokenDB();
    }
    
    public function validateToken($token) {
        try {
            $stmt = $this->db->prepare("SELECT token FROM token_api WHERE token = ?");
            $stmt->execute([$token]);
            $result = $stmt->fetch();
            
            return $result !== false;
        } catch (PDOException $e) {
            error_log("Error validando token '{$token}': " . $e->getMessage());
            return false;
        }
    }
    
    public function getAllTokens() {
        try {
            $stmt = $this->db->prepare("SELECT token FROM token_api ORDER BY token");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo tokens: " . $e->getMessage());
            return [];
        }
    }
}
?>