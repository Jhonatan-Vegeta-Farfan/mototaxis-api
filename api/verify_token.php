<?php
require_once __DIR__ . '/../config/api_config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

// Habilitar CORS primero
ApiConfig::enableCORS();

// Log para debugging
error_log("=== VERIFY TOKEN REQUEST ===");
error_log("Headers: " . json_encode(getallheaders()));
error_log("GET: " . json_encode($_GET));
error_log("POST: " . json_encode($_POST));

try {
    $auth = new AuthMiddleware();
    $token = $auth->authenticate();
    
    echo json_encode([
        'success' => true, 
        'message' => '✅ Token válido',
        'token' => substr($token, 0, 10) . '...', // Mostrar solo parte por seguridad
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error interno del servidor',
        'error' => $e->getMessage()
    ]);
}
?>