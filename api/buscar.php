<?php
require_once __DIR__ . '/../config/api_config.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/MototaxiManager.php';

ApiConfig::enableCORS();

try {
    // Autenticar con token
    $auth = new AuthMiddleware();
    $token = $auth->authenticate();
    
    // Obtener parámetros
    $numeroAsignado = $_GET['numero'] ?? '';
    
    if (empty($numeroAsignado)) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => 'Parámetro "numero" requerido. Ej: ?numero=MT-001'
        ]);
        exit;
    }
    
    // Buscar mototaxi en el sistema principal
    $mototaxiManager = new MototaxiManager();
    $result = $mototaxiManager->buscarPorNumero($numeroAsignado);
    
    // Agregar información de la solicitud
    $result['request'] = [
        'numero_buscado' => $numeroAsignado,
        'timestamp' => date('Y-m-d H:i:s'),
        'token_used' => substr($token, 0, 10) . '...'
    ];
    
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error interno del servidor: ' . $e->getMessage()
    ]);
}
?>