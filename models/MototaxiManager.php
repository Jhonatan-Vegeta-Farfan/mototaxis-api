<?php
require_once __DIR__ . '/../config/api_config.php';

class MototaxiManager {
    private $db;
    
    public function __construct() {
        $this->db = ApiConfig::getSystemDB();
    }
    
    public function buscarPorNumero($numeroAsignado) {
        try {
            // Primero, descubrir la estructura de la base de datos
            $estructura = $this->descubrirEstructura();
            
            // Buscar usando la estructura descubierta
            return $this->buscarConEstructura($numeroAsignado, $estructura);
            
        } catch (PDOException $e) {
            error_log("Error buscando mototaxi '{$numeroAsignado}': " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error en la base de datos: ' . $e->getMessage()
            ];
        }
    }
    
    private function descubrirEstructura() {
        $estructura = [
            'tabla_principal' => '',
            'campos' => []
        ];
        
        // Lista de posibles tablas principales
        $posiblesTablas = ['mototaxis', 'conductores', 'vehiculos', 'motorizados', 'registros'];
        
        foreach ($posiblesTablas as $tabla) {
            if ($this->tablaExiste($tabla)) {
                $estructura['tabla_principal'] = $tabla;
                $estructura['campos'] = $this->obtenerCamposTabla($tabla);
                break;
            }
        }
        
        return $estructura;
    }
    
    private function tablaExiste($tabla) {
        try {
            $stmt = $this->db->prepare("SELECT 1 FROM $tabla LIMIT 1");
            $stmt->execute();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function obtenerCamposTabla($tabla) {
        try {
            $stmt = $this->db->prepare("DESCRIBE $tabla");
            $stmt->execute();
            $campos = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return $campos;
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function buscarConEstructura($numeroAsignado, $estructura) {
        $tabla = $estructura['tabla_principal'];
        $campos = $estructura['campos'];
        
        if (empty($tabla)) {
            return [
                'success' => false,
                'message' => 'No se encontró la tabla de mototaxis en la base de datos'
            ];
        }
        
        // Construir consulta dinámica basada en los campos disponibles
        $condiciones = [];
        $parametros = [];
        
        // Campos potenciales para búsqueda
        $camposBusqueda = [
            'numero_asignado', 'numero', 'codigo', 'placa', 'matricula',
            'dni', 'documento', 'nombre', 'nombre_completo'
        ];
        
        foreach ($camposBusqueda as $campo) {
            if (in_array($campo, $campos)) {
                $condiciones[] = "$campo = ?";
                $parametros[] = $numeroAsignado;
            }
        }
        
        if (empty($condiciones)) {
            return [
                'success' => false,
                'message' => 'No se encontraron campos de búsqueda adecuados en la tabla'
            ];
        }
        
        $whereClause = implode(' OR ', $condiciones);
        $sql = "SELECT * FROM $tabla WHERE $whereClause LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);
        $result = $stmt->fetch();
        
        if ($result) {
            return [
                'success' => true,
                'data' => $this->formatearDatos($result, $campos)
            ];
        }
        
        return [
            'success' => false,
            'message' => 'No se encontró mototaxi con el número: ' . $numeroAsignado
        ];
    }
    
    private function formatearDatos($datos, $camposDisponibles = []) {
        // Mapear nombres de campos posibles a campos estandarizados
        $mapeoCampos = [
            'numero_asignado' => $this->buscarCampo($datos, ['numero_asignado', 'numero', 'codigo', 'id']),
            'nombre_completo' => $this->buscarCampo($datos, ['nombre_completo', 'nombre', 'conductor', 'propietario', 'chofer']),
            'dni' => $this->buscarCampo($datos, ['dni', 'documento', 'cedula', 'doc_identidad']),
            'direccion' => $this->buscarCampo($datos, ['direccion', 'domicilio', 'residencia', 'dir']),
            'placa_rodaje' => $this->buscarCampo($datos, ['placa_rodaje', 'placa', 'matricula', 'numero_placa']),
            'anio_fabricacion' => $this->buscarCampo($datos, ['anio_fabricacion', 'anio', 'modelo', 'ano_fab']),
            'marca' => $this->buscarCampo($datos, ['marca', 'fabricante', 'marca_vehiculo']),
            'color' => $this->buscarCampo($datos, ['color', 'color_vehiculo']),
            'numero_motor' => $this->buscarCampo($datos, ['numero_motor', 'motor', 'num_motor']),
            'tipo_motor' => $this->buscarCampo($datos, ['tipo_motor', 'motor_tipo', 'tipo_motor']),
            'serie' => $this->buscarCampo($datos, ['serie', 'chasis', 'numero_chasis', 'serie_chasis']),
            'fecha_registro' => $this->buscarCampo($datos, ['fecha_registro', 'fecha_ingreso', 'fecha_alta', 'created_at']),
            'estado_registro' => $this->buscarCampo($datos, ['estado_registro', 'estado', 'status', 'condicion'])
        ];
        
        return [
            'numero_asignado' => $mapeoCampos['numero_asignado'] ?? $datos[key($datos)] ?? 'N/A',
            'nombre_completo' => $mapeoCampos['nombre_completo'] ?? 'No disponible',
            'dni' => $mapeoCampos['dni'] ?? 'No disponible',
            'direccion' => $mapeoCampos['direccion'] ?? 'No especificado',
            'placa_rodaje' => $mapeoCampos['placa_rodaje'] ?? 'No disponible',
            'anio_fabricacion' => $mapeoCampos['anio_fabricacion'] ?? 'No especificado',
            'marca' => $mapeoCampos['marca'] ?? 'No especificado',
            'color' => $mapeoCampos['color'] ?? 'No especificado',
            'numero_motor' => $mapeoCampos['numero_motor'] ?? 'No especificado',
            'tipo_motor' => $mapeoCampos['tipo_motor'] ?? 'No especificado',
            'serie' => $mapeoCampos['serie'] ?? 'No especificado',
            'fecha_registro' => $mapeoCampos['fecha_registro'] ?? date('Y-m-d'),
            'estado_registro' => $mapeoCampos['estado_registro'] ?? 'ACTIVO',
            'empresa' => [
                'razon_social' => 'Mototaxis Huanta',
                'ruc' => '20123456789'
            ],
            // Incluir todos los datos originales para debugging
            'datos_originales' => $datos
        ];
    }
    
    private function buscarCampo($datos, $nombresPosibles) {
        foreach ($nombresPosibles as $nombre) {
            if (isset($datos[$nombre]) && !empty($datos[$nombre])) {
                return $datos[$nombre];
            }
        }
        return null;
    }
    
    // Método para debugging - mostrar estructura de la BD
    public function obtenerInfoEstructura() {
        try {
            $tablas = [];
            $stmt = $this->db->query("SHOW TABLES");
            $tablasResult = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tablasResult as $tabla) {
                $stmt = $this->db->prepare("DESCRIBE $tabla");
                $stmt->execute();
                $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $tablas[$tabla] = $campos;
            }
            
            return [
                'success' => true,
                'estructura' => $tablas
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
?>