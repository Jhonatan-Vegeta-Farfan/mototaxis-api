<?php
require_once __DIR__ . '/../models/TokenManager.php';

class AuthMiddleware {
    private $tokenManager;
    
    public function __construct() {
        $this->tokenManager = new TokenManager();
    }
    
    public function authenticate() {
        $token = ApiConfig::getTokenFromHeaders();
        
        if (!$token) {
            http_response_code(401);
            echo json_encode([
                'success' => false, 
                'message' => 'Token de API no proporcionado. Use el header: X-API-Token',
                'provided_headers' => getallheaders()
            ]);
            exit;
        }
        
        // Limpiar y validar el token
        $token = trim($token);
        
        if (!$this->tokenManager->validateToken($token)) {
            http_response_code(403);
            echo json_encode([
                'success' => false, 
                'message' => 'Token inválido o no autorizado',
                'token_received' => $token
            ]);
            exit;
        }
        
        return $token;
    }
}
?>