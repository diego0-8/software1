<?php  
class UsuarioModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAllUsuarios() {
        $stmt = $this->pdo->query("SELECT * FROM usuarios ORDER BY rol, nombre_completo");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getUsuariosWithFilters($search = '', $rol_filter = '', $estado_filter = '') {
        $sql = "SELECT * FROM usuarios WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (nombre_completo LIKE ? OR usuario LIKE ? OR cedula LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($rol_filter)) {
            $sql .= " AND rol = ?";
            $params[] = $rol_filter;
        }
        
        if (!empty($estado_filter)) {
            $sql .= " AND estado = ?";
            $params[] = $estado_filter;
        }
        
        $sql .= " ORDER BY rol, nombre_completo";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getUsuariosByRol($rol) {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE rol = ? AND estado = 'Activo' ORDER BY nombre_completo");
        $stmt->execute([$rol]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUsuarioById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function authenticateUser($usuario, $contrasena) {
        // NOTA: En un entorno de producción, usa contraseñas hasheadas y password_verify()
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND contrasena = ? AND estado = 'Activo' LIMIT 1");
            $stmt->execute([$usuario, $contrasena]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result;
        } catch (PDOException $e) {
            error_log("Error en autenticación: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verifica si un usuario existe (sin verificar contraseña)
     */
    public function checkUserExists($usuario) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, usuario, estado FROM usuarios WHERE usuario = ? LIMIT 1");
            $stmt->execute([$usuario]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error verificando usuario: " . $e->getMessage());
            return false;
        }
    }

    public function createUsuario($data) {
        $sql = "INSERT INTO usuarios (nombre_completo, cedula, usuario, contrasena, rol) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$data['nombre'], $data['cedula'], $data['usuario'], $data['contrasena'], $data['rol']]);
    }

    public function updateUsuario($id, $data) {
        $sql = "UPDATE usuarios SET nombre_completo = ?, cedula = ?, usuario = ?, rol = ? WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$data['nombre'], $data['cedula'], $data['usuario'], $data['rol'], $id]);
    }

    public function toggleEstadoUsuario($id) {
        $usuario = $this->getUsuarioById($id);
        if ($usuario) {
            $nuevo_estado = ($usuario['estado'] == 'Activo') ? 'Inactivo' : 'Activo';
            $sql = "UPDATE usuarios SET estado = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$nuevo_estado, $id]);
        }
        return false;
    }

    public function getAsesores() {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE rol = 'asesor' AND estado = 'Activo' ORDER BY nombre_completo");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAsesoresByCoordinador($coordinador_id) {
        // Solo obtener asesores que estén formalmente asignados al coordinador
        $sql = "SELECT u.* FROM usuarios u 
                INNER JOIN asignaciones_asesor_coordinador aac ON u.id = aac.asesor_id 
                WHERE aac.coordinador_id = ? AND aac.estado = 'Activa' AND u.estado = 'Activo'
                ORDER BY u.nombre_completo";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$coordinador_id]);
        $asesores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // NO devolver todos los asesores si no hay asignaciones
        // Solo devolver los que estén formalmente asignados
        return $asesores;
    }
    
    /**
     * Obtiene solo los asesores que NO están asignados a ningún coordinador
     */
    public function getAsesoresDisponibles() {
        $sql = "SELECT u.* FROM usuarios u 
                WHERE u.rol = 'asesor' AND u.estado = 'Activo' 
                AND u.id NOT IN (
                    SELECT DISTINCT aac.asesor_id 
                    FROM asignaciones_asesor_coordinador aac 
                    WHERE aac.estado = 'Activa'
                )
                ORDER BY u.nombre_completo";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Asigna un asesor a un coordinador
     */
    public function asignarAsesorACoordinador($asesorId, $coordinadorId) {
        // Verificar si ya existe la asignación
        $sql = "SELECT id FROM asignaciones_asesor_coordinador WHERE asesor_id = ? AND coordinador_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $coordinadorId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Actualizar estado existente
            $sql = "UPDATE asignaciones_asesor_coordinador SET estado = 'Activa', fecha_asignacion = NOW() WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$existing['id']]);
        } else {
            // Crear nueva asignación
            $sql = "INSERT INTO asignaciones_asesor_coordinador (asesor_id, coordinador_id, estado, fecha_asignacion) VALUES (?, ?, 'Activa', NOW())";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$asesorId, $coordinadorId]);
        }
    }
    
    /**
     * Libera un asesor de un coordinador
     */
    public function liberarAsesorDeCoordinador($asesorId, $coordinadorId) {
        $sql = "UPDATE asignaciones_asesor_coordinador SET estado = 'Inactiva' WHERE asesor_id = ? AND coordinador_id = ? AND estado = 'Activa'";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$asesorId, $coordinadorId]);
    }
    
    public function getCoordinadores() {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE rol = 'coordinador' AND estado = 'Activo' ORDER BY nombre_completo");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verifica si un asesor está asignado a un coordinador específico
     */
    public function isAsesorAsignadoACoordinador($asesorId, $coordinadorId) {
        $sql = "SELECT id FROM asignaciones_asesor_coordinador 
                WHERE asesor_id = ? AND coordinador_id = ? AND estado = 'Activa'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$asesorId, $coordinadorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result !== false;
    }
    
    /**
     * Verifica si un coordinador tiene asesores asignados
     */
    public function tieneCoordinadorAsesoresAsignados($coordinadorId) {
        $sql = "SELECT COUNT(*) as total FROM asignaciones_asesor_coordinador 
                WHERE coordinador_id = ? AND estado = 'Activa'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$coordinadorId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] > 0;
    }
}
?>
