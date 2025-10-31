<?php
require_once __DIR__ . '/../config/api_config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/MototaxiManager.php';

ApiConfig::enableCORS();

try {
    // Autenticar con token
    $auth = new AuthMiddleware();
    $token = $auth->authenticate();
    
    $mototaxiManager = new MototaxiManager();
    $result = $mototaxiManager->obtenerInfoEstructura();
    
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>