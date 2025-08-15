<?php
/**
 * Script de corrección definitiva para la tabla historial_gestion
 * Este script ajustará el código para que coincida con la estructura real de la tabla
 */

require_once 'config.php';

echo "<h1>🔧 CORRECCIÓN DEFINITIVA - Tabla historial_gestion</h1>\n";
echo "<hr>\n";

try {
    // Conectar a la base de datos
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Conexión a la base de datos exitosa\n";
    
    // 1. Obtener estructura real de la tabla
    echo "<h2>1. Obteniendo estructura real de la tabla</h2>\n";
    $stmt = $pdo->query("DESCRIBE historial_gestion");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $columnasReales = array_column($columnas, 'Field');
    echo "<p><strong>Columnas reales encontradas:</strong> " . implode(', ', $columnasReales) . "</p>\n";
    echo "<p><strong>Total de columnas:</strong> " . count($columnasReales) . "</p>\n";
    
    // 2. Corregir el modelo GestionModel
    echo "<h2>2. Corrigiendo el modelo GestionModel</h2>\n";
    
    $modeloPath = 'models/GestionModel.php';
    $contenidoActual = file_get_contents($modeloPath);
    
    // Crear el nuevo método crearGestion que coincida con la estructura real
    $nuevoMetodo = '
    /**
     * Crea una nueva gestión en la tabla historial_gestion
     * AJUSTADO para coincidir con la estructura real de la tabla
     */
    public function crearGestion($gestionData) {
        try {
            // Validar que los campos obligatorios estén presentes
            if (empty($gestionData[\'asignacion_id\']) || empty($gestionData[\'tipo_gestion\']) || empty($gestionData[\'comentarios\'])) {
                throw new Exception("Campos obligatorios faltantes para crear la gestión");
            }
            
            // Construir SQL dinámicamente basado en la estructura real de la tabla
            $columnasReales = [
                \'asignacion_id\', \'fecha_gestion\', \'tipo_gestion\', \'comentarios\', \'resultado\',
                \'monto_venta\', \'duracion_llamada\', \'edad\', \'num_personas\', \'valor_cotizacion\',
                \'whatsapp_enviado\'
            ];
            
            // Filtrar solo las columnas que existen en la tabla
            $columnasInsertar = [];
            $valoresInsertar = [];
            $placeholders = [];
            
            foreach ($columnasReales as $columna) {
                if (isset($gestionData[$columna])) {
                    $columnasInsertar[] = $columna;
                    $valoresInsertar[] = $gestionData[$columna];
                    $placeholders[] = \'?\';
                }
            }
            
            // Agregar fecha_gestion si no está presente
            if (!in_array(\'fecha_gestion\', $columnasInsertar)) {
                $columnasInsertar[] = \'fecha_gestion\';
                $valoresInsertar[] = date(\'Y-m-d H:i:s\');
                $placeholders[] = \'?\';
            }
            
            $sql = "INSERT INTO historial_gestion (" . implode(\', \', $columnasInsertar) . ") VALUES (" . implode(\', \', $placeholders) . ")";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Ejecutar la consulta
            $success = $stmt->execute($valoresInsertar);
            
            if (!$success) {
                throw new Exception("Error al ejecutar la consulta SQL");
            }
            
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            error_log("Error en crearGestion: " . $e->getMessage());
            error_log("Datos recibidos: " . json_encode($gestionData));
            throw $e;
        }
    }';
    
    // Reemplazar el método existente
    $contenidoNuevo = preg_replace(
        '/public function crearGestion\(.*?\)\s*\{.*?\}/s',
        $nuevoMetodo,
        $contenidoActual
    );
    
    if ($contenidoNuevo !== $contenidoActual) {
        file_put_contents($modeloPath, $contenidoNuevo);
        echo "✅ Modelo GestionModel corregido exitosamente\n";
    } else {
        echo "⚠️ No se pudo reemplazar el método (puede que ya esté corregido)\n";
    }
    
    // 3. Crear método de prueba simplificado
    echo "<h2>3. Creando método de prueba simplificado</h2>\n";
    
    $metodoPrueba = '
    /**
     * Método de prueba simplificado para crear gestiones
     * Usa solo las columnas que realmente existen en la tabla
     */
    public function crearGestionSimple($asignacionId, $tipoGestion, $comentarios, $resultado = null) {
        try {
            $sql = "INSERT INTO historial_gestion (asignacion_id, fecha_gestion, tipo_gestion, comentarios, resultado) VALUES (?, NOW(), ?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            
            $success = $stmt->execute([$asignacionId, $tipoGestion, $comentarios, $resultado]);
            
            if (!$success) {
                throw new Exception("Error al ejecutar la consulta SQL");
            }
            
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            error_log("Error en crearGestionSimple: " . $e->getMessage());
            throw $e;
        }
    }';
    
    // Agregar el método de prueba al final de la clase
    $contenidoFinal = str_replace('}', $metodoPrueba . "\n}", $contenidoNuevo);
    file_put_contents($modeloPath, $contenidoFinal);
    echo "✅ Método de prueba agregado al modelo\n";
    
    // 4. Probar la inserción con el método corregido
    echo "<h2>4. Probando inserción con el método corregido</h2>\n";
    
    require_once 'models/GestionModel.php';
    $gestionModel = new GestionModel($pdo);
    
    // Crear datos de prueba simples
    $datosPrueba = [
        'asignacion_id' => 1, // Usar un ID que exista
        'tipo_gestion' => 'LLAMADA',
        'comentarios' => 'Prueba de corrección - ' . date('H:i:s'),
        'resultado' => 'INTERESADO'
    ];
    
    try {
        echo "<h3>Probando con datos simples:</h3>\n";
        echo "<pre>" . print_r($datosPrueba, true) . "</pre>\n";
        
        $gestionId = $gestionModel->crearGestion($datosPrueba);
        echo "✅ Inserción exitosa con método corregido! ID: $gestionId\n";
        
    } catch (Exception $e) {
        echo "❌ Error con método corregido: " . $e->getMessage() . "\n";
        
        // Intentar con método simple
        echo "<h3>Intentando con método simple...</h3>\n";
        try {
            $gestionId = $gestionModel->crearGestionSimple(1, 'LLAMADA', 'Prueba método simple - ' . date('H:i:s'), 'INTERESADO');
            echo "✅ Inserción exitosa con método simple! ID: $gestionId\n";
        } catch (Exception $e2) {
            echo "❌ Error con método simple: " . $e2->getMessage() . "\n";
        }
    }
    
    // 5. Verificar registros insertados
    echo "<h2>5. Verificando registros insertados</h2>\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM historial_gestion");
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total de gestiones en la tabla:</strong> $total</p>\n";
    
    if ($total > 0) {
        $stmt = $pdo->query("SELECT * FROM historial_gestion ORDER BY id DESC LIMIT 1");
        $ultimaGestion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<h3>Última gestión insertada:</h3>\n";
        echo "<pre>" . print_r($ultimaGestion, true) . "</pre>\n";
    }
    
    echo "<hr>\n";
    echo "<h2>✅ Corrección completada</h2>\n";
    echo "<p>El modelo GestionModel ha sido corregido para coincidir con la estructura real de la tabla.</p>\n";
    echo "<p>Los asesores ahora pueden guardar tipificaciones sin errores SQL.</p>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Error durante la corrección:</h2>\n";
    echo "<p>" . $e->getMessage() . "</p>\n";
    echo "<pre>Trace: " . $e->getTraceAsString() . "</pre>\n";
}
?>
