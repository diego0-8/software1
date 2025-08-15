<?php 
class GestionModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getGestionByAsesorAndCliente($asesorId, $clienteId) {
        $sql = "SELECT hg.* FROM historial_gestion hg JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id WHERE ac.asesor_id = ? AND ac.cliente_id = ? ORDER BY hg.fecha_gestion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $clienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGestionByAsesor($asesorId) {
        $sql = "SELECT hg.*, c.nombre as cliente_nombre, c.id as cliente_id FROM historial_gestion hg JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id JOIN clientes c ON ac.cliente_id = c.id WHERE ac.asesor_id = ? ORDER BY hg.fecha_gestion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createGestion($asignacionId, $tipo, $comentarios, $resultado = null, $monto = null, $duracion = null, $edad = null, $numPersonas = null, $valorCotizacion = null, $whatsappEnviado = null) {
        $sql = "INSERT INTO historial_gestion (asignacion_id, fecha_gestion, tipo_gestion, comentarios, resultado, monto_venta, duracion_llamada, edad, num_personas, valor_cotizacion, whatsapp_enviado) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$asignacionId, $tipo, $comentarios, $resultado, $monto, $duracion, $edad, $numPersonas, $valorCotizacion, $whatsappEnviado]);
    }

    public function updateAsignacionStatus($asignacionId, $estado) {
        $sql = "UPDATE asignaciones_clientes SET estado = ? WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$estado, $asignacionId]);
    }

    // MÉTODOS COMPLETOS PARA EL DASHBOARD DEL ASESOR
    
    public function getMetricasDashboard($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    COUNT(*) as total_llamadas,
                    COUNT(CASE WHEN hg.resultado IS NOT NULL THEN 1 END) as contactos_efectivos,
                    COUNT(CASE WHEN hg.resultado IN ('Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada') THEN 1 END) as ventas_exitosas,
                    COUNT(CASE WHEN hg.resultado IN ('Rechazo por Precio', 'Rechazo por Competencia', 'No Interesado', 'No Califica', 'Necesita Pensarlo') THEN 1 END) as ventas_fallidas,
                    COUNT(CASE WHEN hg.resultado IN ('No Contesta', 'Número Equivocado', 'Buzón de Voz', 'Número Fuera de Servicio', 'Cliente Ocupado') THEN 1 END) as contactos_no_efectivos,
                    COUNT(CASE WHEN hg.resultado = 'Agenda Llamada de Seguimiento' THEN 1 END) as seguimientos_agendados,
                    COUNT(CASE WHEN hg.resultado IN ('Problema Técnico', 'Error en la Base de Datos', 'Cliente Molesto/Insultos') THEN 1 END) as errores_gestion,
                    AVG(hg.duracion_llamada) as tiempo_promedio_conversacion,
                    SUM(hg.monto_venta) as total_ventas_monto,
                    AVG(CASE WHEN hg.monto_venta > 0 THEN hg.monto_venta END) as promedio_venta,
                    COUNT(CASE WHEN hg.duracion_llamada > 0 THEN 1 END) as llamadas_con_duracion
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Calcular métricas adicionales
        $resultado['tasa_conversion'] = $resultado['total_llamadas'] > 0 ? 
            round(($resultado['ventas_exitosas'] / $resultado['total_llamadas']) * 100, 2) : 0;
        
        $resultado['tasa_contacto_efectivo'] = $resultado['total_llamadas'] > 0 ? 
            round(($resultado['contactos_efectivos'] / $resultado['total_llamadas']) * 100, 2) : 0;
        
        $resultado['tiempo_promedio_conversacion'] = $resultado['tiempo_promedio_conversacion'] !== null ? 
            round($resultado['tiempo_promedio_conversacion'], 2) : 0;
        $resultado['promedio_venta'] = $resultado['promedio_venta'] !== null ? 
            round($resultado['promedio_venta'], 2) : 0;
        
        return $resultado;
    }

    public function getTipificacionesPorResultado($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    hg.resultado,
                    COUNT(*) as cantidad,
                    AVG(hg.duracion_llamada) as tiempo_promedio,
                    SUM(hg.monto_venta) as total_monto
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ? AND hg.resultado IS NOT NULL
                GROUP BY hg.resultado
                ORDER BY cantidad DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLlamadasPorDia($asesorId, $periodo = 'semana') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    DATE(hg.fecha_gestion) as fecha,
                    COUNT(*) as total_llamadas,
                    COUNT(CASE WHEN hg.resultado IS NOT NULL THEN 1 END) as contactos_efectivos,
                    COUNT(CASE WHEN hg.resultado IN ('Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada') THEN 1 END) as ventas_exitosas,
                    AVG(hg.duracion_llamada) as tiempo_promedio
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ?
                GROUP BY DATE(hg.fecha_gestion)
                ORDER BY fecha DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getClientesConSeguimiento($asesorId) {
        $sql = "SELECT 
                    c.id, c.nombre, c.cedula, c.telefono, c.celular2,
                    hg.proxima_fecha, hg.resultado, hg.fecha_gestion
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                JOIN clientes c ON ac.cliente_id = c.id 
                WHERE ac.asesor_id = ? AND hg.proxima_fecha IS NOT NULL 
                AND hg.proxima_fecha > NOW()
                ORDER BY hg.proxima_fecha ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUltimasGestiones($asesorId, $limite = 5) {
        $sql = "SELECT 
                    hg.*, c.nombre as cliente_nombre, c.cedula, c.telefono, c.celular2
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                JOIN clientes c ON ac.cliente_id = c.id 
                WHERE ac.asesor_id = ? 
                ORDER BY hg.fecha_gestion DESC
                LIMIT " . $limite;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstadisticasPorTipoVenta($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    hg.resultado,
                    COUNT(*) as cantidad,
                    AVG(hg.monto_venta) as monto_promedio,
                    SUM(hg.monto_venta) as monto_total,
                    AVG(hg.duracion_llamada) as tiempo_promedio
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ? 
                AND hg.resultado IN ('Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada')
                GROUP BY hg.resultado
                ORDER BY cantidad DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstadisticasPorRechazo($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    hg.resultado,
                    COUNT(*) as cantidad,
                    AVG(hg.duracion_llamada) as tiempo_promedio
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ? 
                AND hg.resultado IN ('Rechazo por Precio', 'Rechazo por Competencia', 'No Interesado', 'No Califica', 'Necesita Pensarlo')
                GROUP BY hg.resultado
                ORDER BY cantidad DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEstadisticasContactosNoEfectivos($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    hg.resultado,
                    COUNT(*) as cantidad,
                    AVG(hg.duracion_llamada) as tiempo_promedio
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ? 
                AND hg.resultado IN ('No Contesta', 'Número Equivocado', 'Buzón de Voz', 'Número Fuera de Servicio', 'Cliente Ocupado')
                GROUP BY hg.resultado
                ORDER BY cantidad DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductividadPorHora($asesorId, $periodo = 'dia') {
        $fechaInicio = $this->getFechaInicio($periodo);
        
        $sql = "SELECT 
                    HOUR(hg.fecha_gestion) as hora,
                    COUNT(*) as total_llamadas,
                    COUNT(CASE WHEN hg.resultado IS NOT NULL THEN 1 END) as contactos_efectivos,
                    AVG(hg.duracion_llamada) as tiempo_promedio
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                WHERE ac.asesor_id = ? AND hg.fecha_gestion >= ?
                GROUP BY HOUR(hg.fecha_gestion)
                ORDER BY hora ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGestionByClienteAndAsesor($clienteId, $asesorId) {
        $sql = "SELECT hg.*, c.nombre as cliente_nombre, c.cedula, c.telefono, c.celular2,
                       u.nombre_completo as asesor_nombre
                FROM historial_gestion hg 
                JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id 
                JOIN clientes c ON ac.cliente_id = c.id 
                LEFT JOIN usuarios u ON ac.asesor_id = u.id 
                WHERE c.id = ? AND ac.asesor_id = ? 
                ORDER BY hg.fecha_gestion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$clienteId, $asesorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene gestiones de un asesor en un rango de fechas específico
     */
    public function getGestionByAsesorAndFechas($asesorId, $fechaInicio, $fechaFin) {
        $sql = "SELECT g.*, c.nombre as cliente_nombre, c.cedula, c.telefono, c.celular2
                FROM gestiones g 
                JOIN clientes c ON g.cliente_id = c.id 
                WHERE g.asesor_id = ? 
                AND DATE(g.fecha_gestion) BETWEEN ? AND ?
                ORDER BY g.fecha_gestion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $fechaInicio, $fechaFin]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene gestiones filtradas para el coordinador con múltiples criterios
     */
    public function getGestionFiltrada($coordinadorId, $fechaInicio, $fechaFin, $asesorId = null, $resultado = null, $tipoGestion = null) {
        $sql = "SELECT g.*, c.nombre as cliente_nombre, c.cedula, c.telefono, c.celular2,
                       u.nombre_completo as asesor_nombre
                FROM gestiones g 
                JOIN clientes c ON g.cliente_id = c.id 
                JOIN usuarios u ON g.asesor_id = u.id 
                JOIN cargas_excel ce ON c.carga_excel_id = ce.id
                WHERE ce.usuario_coordinador_id = ? 
                AND DATE(g.fecha_gestion) BETWEEN ? AND ?";
        
        $params = [$coordinadorId, $fechaInicio, $fechaFin];
        
        if ($asesorId) {
            $sql .= " AND g.asesor_id = ?";
            $params[] = $asesorId;
        }
        
        if ($resultado) {
            $sql .= " AND g.resultado = ?";
            $params[] = $resultado;
        }
        
        if ($tipoGestion) {
            $sql .= " AND g.tipo_gestion = ?";
            $params[] = $tipoGestion;
        }
        
        $sql .= " ORDER BY g.fecha_gestion DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Crea una nueva gestión en la tabla historial_gestion
     * CORREGIDO para coincidir con la estructura real de la tabla
     */
    public function crearGestion($gestionData) {
        try {
            // Validar que los campos obligatorios estén presentes
            if (empty($gestionData['asignacion_id']) || empty($gestionData['tipo_gestion']) || empty($gestionData['comentarios'])) {
                throw new Exception("Campos obligatorios faltantes para crear la gestión");
            }
            
            // Usar solo las columnas que realmente existen en la tabla
            $sql = "INSERT INTO historial_gestion (
                        asignacion_id, fecha_gestion, tipo_gestion, comentarios, resultado,
                        monto_venta, duracion_llamada, edad, num_personas, 
                        valor_cotizacion, whatsapp_enviado
                    ) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->pdo->prepare($sql);
            
            // Preparar los parámetros en el orden correcto
            $params = [
                $gestionData['asignacion_id'],
                $gestionData['tipo_gestion'],
                $gestionData['comentarios'],
                $gestionData['resultado'] ?? $gestionData['tipo_gestion'],
                $gestionData['monto_venta'] ?? null,
                $gestionData['duracion_llamada'] ?? null,
                $gestionData['edad'] ?? null,
                $gestionData['num_personas'] ?? null,
                $gestionData['valor_cotizacion'] ?? null,
                $gestionData['whatsapp_enviado'] ?? null
            ];
            
            // Ejecutar la consulta
            $success = $stmt->execute($params);
            
            if (!$success) {
                throw new Exception("Error al ejecutar la consulta SQL");
            }
            
            return $this->pdo->lastInsertId();
            
        } catch (Exception $e) {
            error_log("Error en crearGestion: " . $e->getMessage());
            error_log("Datos recibidos: " . json_encode($gestionData));
            throw $e;
        }
    }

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
    }

    /**
     * Obtiene el total de llamadas realizadas por un asesor
     */
    public function getTotalLlamadasByAsesor($asesorId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM historial_gestion hg
                                    JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id
                                    WHERE ac.asesor_id = ?");
        $stmt->execute([$asesorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    /**
     * Obtiene el total de ventas realizadas por un asesor
     */
    public function getTotalVentasByAsesor($asesorId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM historial_gestion hg
                                    JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id
                                    WHERE ac.asesor_id = ? AND hg.resultado IN ('Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada')");
        $stmt->execute([$asesorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    /**
     * Obtiene el total de gestiones por resultado específico
     */
    public function getTotalGestionesByResultado($asesorId, $resultado) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM historial_gestion hg
                                    JOIN asignaciones_clientes ac ON hg.asignacion_id = ac.id
                                    WHERE ac.asesor_id = ? AND hg.resultado = ?");
        $stmt->execute([$asesorId, $resultado]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    /**
     * Obtiene la fecha de inicio según el período seleccionado
     */
    private function getFechaInicio($periodo) {
        switch ($periodo) {
            case 'dia':
                return date('Y-m-d 00:00:00');
            case 'semana':
                return date('Y-m-d 00:00:00', strtotime('-7 days'));
            case 'mes':
                return date('Y-m-d 00:00:00', strtotime('-30 days'));
            default:
                return date('Y-m-d 00:00:00');
        }
    }
}
?>
