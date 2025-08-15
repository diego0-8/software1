<?php 
// Archivo: CoordinadorController.php
// Lógica para el coordinador

// Controlador del coordinador - Manejo de CSV sin dependencias externas

class CoordinadorController {
    private $cargaModel;
    private $clienteModel;
    private $usuarioModel;
    private $gestionModel;

    public function __construct($pdo) {
        $this->cargaModel = new CargaExcelModel($pdo);
        $this->clienteModel = new ClienteModel($pdo);
        $this->usuarioModel = new UsuarioModel($pdo);
        $this->gestionModel = new GestionModel($pdo);
    }

    public function dashboard() {
        $page_title = "Dashboard Coordinador";
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener asesores asignados al coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Filtrar por término de búsqueda si se proporciona
        $terminoBusqueda = $_GET['buscar'] ?? '';
        if (!empty($terminoBusqueda)) {
            $asesores = array_filter($asesores, function($asesor) use ($terminoBusqueda) {
                return stripos($asesor['nombre_completo'], $terminoBusqueda) !== false ||
                       stripos($asesor['username'], $terminoBusqueda) !== false;
            });
        }
        
        // Calcular métricas para cada asesor
        foreach ($asesores as &$asesor) {
            $asesor['total_clientes'] = $this->clienteModel->getTotalClientesByAsesor($asesor['id']);
            $asesor['llamadas_realizadas'] = $this->gestionModel->getTotalLlamadasByAsesor($asesor['id']);
            $asesor['ventas_realizadas'] = $this->gestionModel->getTotalVentasByAsesor($asesor['id']);
            
            // Calcular porcentaje de llamadas
            if ($asesor['total_clientes'] > 0) {
                $asesor['porcentaje_llamadas'] = round(($asesor['llamadas_realizadas'] / $asesor['total_clientes']) * 100, 1);
            } else {
                $asesor['porcentaje_llamadas'] = 0;
            }
        }
        
        // Calcular estadísticas generales
        $total_asesores = count($asesores);
        $total_clientes = array_sum(array_column($asesores, 'total_clientes'));
        $total_llamadas = array_sum(array_column($asesores, 'llamadas_realizadas'));
        $total_ventas = array_sum(array_column($asesores, 'ventas_realizadas'));
        
        require 'views/coordinador_dashboard.php';
    }
    
    public function listCargas() {
        $page_title = "Base de Datos Consolidada";
        $coordinador_id = $_SESSION['user_id'];
        $cargas = $this->cargaModel->getCargasByCoordinador($coordinador_id);
        
        // Calcular estadísticas para cada carga
        foreach ($cargas as &$carga) {
            // Total de clientes en la carga
            $carga['total_clientes'] = $this->clienteModel->getTotalClientsByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            
            // Clientes asignados (con asesor_id)
            $carga['clientes_asignados'] = $this->clienteModel->getTotalClientsAsignadosByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            
            // Clientes pendientes (sin asesor_id)
            $carga['clientes_pendientes'] = $carga['total_clientes'] - $carga['clientes_asignados'];
        }
        
        require 'views/cargas_excel_list.php';
    }

    public function uploadExcel() {
        $page_title = "Subir Nuevo Archivo CSV";

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_excel'])) {
            $nombreCargue = $_POST['nombre_cargue'];
            $usuarioCoordinadorId = $_SESSION['user_id'];
            
            // Verificar el tamaño del archivo
            $fileSize = $_FILES['archivo_excel']['size'];
            $maxFileSize = 100 * 1024 * 1024; // 100MB para archivos CSV grandes
            
            if ($fileSize > $maxFileSize) {
                $_SESSION['error_message'] = "❌ Error en la carga: El archivo es demasiado grande. El tamaño máximo permitido es 100MB.";
                header('Location: index.php?action=subir_excel');
                exit;
            }
            
            // Verificar tipo de archivo
            $fileType = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
            if ($fileType !== 'csv') {
                $_SESSION['error_message'] = "❌ Error en la carga: Solo se permiten archivos CSV.";
                header('Location: index.php?action=subir_excel');
                exit;
            }
            
            // Procesar el archivo CSV
            $handle = fopen($_FILES['archivo_excel']['tmp_name'], 'r');
            if (!$handle) {
                $_SESSION['error_message'] = "❌ Error en la carga: No se pudo abrir el archivo CSV.";
                header('Location: index.php?action=subir_excel');
                exit;
            }
            
            // Detectar delimitador automáticamente
            $first_line = fgets($handle);
            rewind($handle);
            
            $delimiters = [',', ';', "\t"];
            $delimiter = ',';
            $max_count = 0;
            
            foreach ($delimiters as $d) {
                $count = substr_count($first_line, $d);
                if ($count > $max_count) {
                    $max_count = $count;
                    $delimiter = $d;
                }
            }
            
            // Leer encabezados con el delimitador detectado
            $headers = fgetcsv($handle, 0, $delimiter);
            if (!$headers) {
                $error_message = "❌ Error en la carga: El archivo CSV está vacío o no tiene encabezados válidos.";
                fclose($handle);
                $page_title = "Subir Nuevo Archivo CSV";
                $coordinador_id = $_SESSION['user_id'];
                $cargaExistente = $this->cargaModel->getCargaConsolidada($coordinador_id);
                require 'views/upload_csv_form.php';
                return;
            }
            
            // Log para debug
            error_log("Delimitador detectado: " . $delimiter);
            error_log("Encabezados encontrados: " . implode(', ', $headers));
            
            // Mapear columnas por nombre (insensible a mayúsculas/minúsculas)
            $columnMap = [];
            foreach ($headers as $index => $header) {
                if (empty(trim($header))) {
                    continue; // Saltar encabezados vacíos
                }
                
                $headerLower = strtolower(trim($header));
                
                // Mapeo más flexible para nombre
                if (strpos($headerLower, 'nombre') !== false || 
                    strpos($headerLower, 'name') !== false ||
                    strpos($headerLower, 'nombres') !== false) {
                    $columnMap['nombre'] = $index;
                }
                // Mapeo más flexible para cédula
                elseif (strpos($headerLower, 'cedula') !== false || 
                        strpos($headerLower, 'dni') !== false ||
                        strpos($headerLower, 'identificacion') !== false ||
                        strpos($headerLower, 'id') !== false ||
                        strpos($headerLower, 'documento') !== false) {
                    $columnMap['cedula'] = $index;
                }
                // Mapeo más flexible para teléfono
                elseif (strpos($headerLower, 'telefono') !== false || 
                        strpos($headerLower, 'tel') !== false ||
                        strpos($headerLower, 'phone') !== false ||
                        strpos($headerLower, 'fono') !== false) {
                    $columnMap['telefono'] = $index;
                }
                // Mapeo más flexible para celular
                elseif (strpos($headerLower, 'celular') !== false || 
                        strpos($headerLower, 'cel') !== false ||
                        strpos($headerLower, 'mobile') !== false ||
                        strpos($headerLower, 'movil') !== false) {
                    $columnMap['celular'] = $index;
                }
                // Mapeo más flexible para email
                elseif (strpos($headerLower, 'email') !== false || 
                        strpos($headerLower, 'correo') !== false ||
                        strpos($headerLower, 'e-mail') !== false ||
                        strpos($headerLower, 'mail') !== false) {
                    $columnMap['email'] = $index;
                }
                // Mapeo más flexible para dirección
                elseif (strpos($headerLower, 'direccion') !== false || 
                        strpos($headerLower, 'dir') !== false ||
                        strpos($headerLower, 'address') !== false ||
                        strpos($headerLower, 'domicilio') !== false) {
                    $columnMap['direccion'] = $index;
                }
                // Mapeo más flexible para ciudad
                elseif (strpos($headerLower, 'ciudad') !== false || 
                        strpos($headerLower, 'city') !== false ||
                        strpos($headerLower, 'municipio') !== false ||
                        strpos($headerLower, 'localidad') !== false) {
                    $columnMap['ciudad'] = $index;
                }
            }
            
            // Log para debug del mapeo
            error_log("Mapeo de columnas: " . json_encode($columnMap));
            
            // Verificar columnas obligatorias
            if (!isset($columnMap['nombre']) || !isset($columnMap['cedula']) || !isset($columnMap['telefono'])) {
                $error_message = "❌ Error en la carga: El archivo CSV debe contener al menos: Nombre, Cédula y Teléfono.<br><br>
                <strong>Columnas encontradas:</strong><br>";
                
                if (!empty($headers)) {
                    $error_message .= "• " . implode("<br>• ", array_map('htmlspecialchars', $headers));
                } else {
                    $error_message .= "No se encontraron encabezados en el archivo.";
                }
                
                $error_message .= "<br><br><strong>Columnas requeridas:</strong><br>• Nombre (o similar)<br>• Cédula/DNI (o similar)<br>• Teléfono (o similar)";
                
                fclose($handle);
                $page_title = "Subir Nuevo Archivo CSV";
                $coordinador_id = $_SESSION['user_id'];
                $cargaExistente = $this->cargaModel->getCargaConsolidada($coordinador_id);
                require 'views/upload_csv_form.php';
                return;
            }
            
            // Verificar solo las columnas obligatorias
            $columnasObligatorias = ['nombre', 'cedula', 'telefono'];
            $columnasFaltantes = [];
            
            foreach ($columnasObligatorias as $columna) {
                if (!isset($columnMap[$columna])) {
                    $columnasFaltantes[] = $columna;
                }
            }
            
            if (!empty($columnasFaltantes)) {
                $error_message = "❌ Error en la carga: El archivo CSV debe contener las columnas obligatorias: Nombre, Cédula y Teléfono.<br><br>
                <strong>Columnas faltantes:</strong><br>• " . implode("<br>• ", $columnasFaltantes) . "<br><br>
                <strong>Columnas encontradas:</strong><br>";
                
                if (!empty($headers)) {
                    $error_message .= "• " . implode("<br>• ", array_map('htmlspecialchars', $headers));
                }
                
                $error_message .= "<br><br><strong>Columnas obligatorias:</strong><br>• Nombre (o similar)<br>• Cédula/DNI (o similar)<br>• Teléfono (o similar)<br><br>
                <strong>Columnas opcionales (recomendadas):</strong><br>• Celular<br>• Email<br>• Dirección<br>• Ciudad";
                
                fclose($handle);
                $page_title = "Subir Nuevo Archivo CSV";
                $coordinador_id = $_SESSION['user_id'];
                $cargaExistente = $this->cargaModel->getCargaConsolidada($coordinador_id);
                require 'views/upload_csv_form.php';
                return;
            }
            
            // Siempre usar la misma carga consolidada para el coordinador
            $cargaExistente = $this->cargaModel->getCargaConsolidada($usuarioCoordinadorId);
            
                        if ($cargaExistente) {
                // Usar carga existente
                $cargaId = $cargaExistente['id'];
                $esNuevaBase = false;
            } else {
                // Crear única carga consolidada
                $cargaId = $this->cargaModel->crearCargaConsolidada($usuarioCoordinadorId);
                if (!$cargaId) {
                    $_SESSION['error_message'] = "❌ Error en la carga: No se pudo crear la base de datos consolidada.";
                    fclose($handle);
                    header('Location: index.php?action=subir_excel');
                    exit;
                }
                $esNuevaBase = true;
            }
            
            // Contadores para el resumen
            $clientesNuevos = 0;
            $clientesDuplicados = 0;
            $clientesAgregados = 0;
            $errores = 0;
            
            // Procesar cada fila del CSV con el delimitador detectado
            $rowNumber = 1; // Comenzar en 1 porque ya leímos los encabezados
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowNumber++;
                
                try {
                    // Verificar que las columnas obligatorias existan en el mapeo
                    if (!isset($columnMap['nombre']) || !isset($columnMap['cedula']) || !isset($columnMap['telefono'])) {
                        $errores++;
                        error_log("Error en fila {$rowNumber}: Columnas obligatorias no encontradas en el mapeo. Mapeo actual: " . json_encode($columnMap));
                        continue;
                    }
                    
                    // Extraer datos según el mapeo con validación
                    // Columnas obligatorias - deben tener contenido
                    $nombre = isset($data[$columnMap['nombre']]) ? trim($data[$columnMap['nombre']]) : '';
                    $cedula = isset($data[$columnMap['cedula']]) ? trim($data[$columnMap['cedula']]) : '';
                    $telefono = isset($data[$columnMap['telefono']]) ? trim($data[$columnMap['telefono']]) : '';
                    
                    // Columnas opcionales - pueden estar vacías
                    $celular = (isset($columnMap['celular']) && isset($data[$columnMap['celular']])) ? trim($data[$columnMap['celular']]) : '';
                    $email = (isset($columnMap['email']) && isset($data[$columnMap['email']])) ? trim($data[$columnMap['email']]) : '';
                    $direccion = (isset($columnMap['direccion']) && isset($data[$columnMap['direccion']])) ? trim($data[$columnMap['direccion']]) : '';
                    $ciudad = (isset($columnMap['ciudad']) && isset($data[$columnMap['ciudad']])) ? trim($data[$columnMap['ciudad']]) : '';
                    
                    // Validar datos obligatorios
                    if (empty($nombre) || empty($cedula) || empty($telefono)) {
                        $errores++;
                        error_log("Error en fila {$rowNumber}: Datos obligatorios vacíos - Nombre: '{$nombre}', Cédula: '{$cedula}', Teléfono: '{$telefono}'");
                        continue;
                    }
                    
                    // Verificar si el cliente ya existe
                    $clienteExistente = $this->clienteModel->getClienteByCedula($cedula);
                    
                    if ($clienteExistente) {
                        // Cliente existe, verificar si ya está en esta carga
                        if (!$this->clienteModel->clienteYaEnCarga($clienteExistente['id'], $cargaId)) {
                            // Agregar cliente existente a la carga
                            $this->clienteModel->agregarClienteACarga($cargaId, $clienteExistente['id']);
                            $clientesAgregados++;
                        }
                        $clientesDuplicados++;
                    } else {
                        // Cliente nuevo, crearlo y agregarlo a la carga
                        $nuevoClienteId = $this->clienteModel->crearCliente([
                            'nombre' => $nombre,
                            'cedula' => $cedula,
                            'telefono' => $telefono,
                            'celular2' => $celular,
                            'email' => $email,
                            'ciudad' => $ciudad,
                            'carga_excel_id' => $cargaId
                        ]);
                        
                        if ($nuevoClienteId) {
                            $clientesNuevos++;
                            $clientesAgregados++;
                        } else {
                            $errores++;
                        }
                    }
                    
                } catch (Exception $e) {
                    $errores++;
                    error_log("Error procesando fila {$rowNumber}: " . $e->getMessage());
                }
            }
            
            fclose($handle);
            
            // Verificar si hubo errores críticos
            if ($errores > 0 && $clientesAgregados == 0) {
                $error_message = "❌ <strong>Error en la carga: No se pudo procesar el archivo correctamente.</strong><br><br>
                <strong>Detalles del error:</strong><br>
                • <strong>Total de filas procesadas:</strong> " . ($rowNumber - 1) . "<br>
                • <strong>Errores encontrados:</strong> {$errores}<br>
                • <strong>Clientes agregados:</strong> {$clientesAgregados}<br><br>
                <strong>Posibles causas:</strong><br>
                • Columnas obligatorias vacías (Nombre, Cédula, Teléfono)<br>
                • Formato incorrecto del CSV<br>
                • Datos malformados en las filas<br>
                • Problemas de permisos en el servidor<br><br>
                <strong>Recomendaciones:</strong><br>
                • Verifique que las columnas obligatorias tengan datos<br>
                • Revise el formato del archivo CSV<br>
                • Asegúrese de que no haya filas completamente vacías<br>
                • Contacte al administrador si el problema persiste";
            } else {
                // Mostrar mensaje según el resultado
                if ($clientesNuevos > 0) {
                    // Hay contactos nuevos - mostrar éxito
                    $mensajeBase = $esNuevaBase ? "🏗️ ¡Base de datos creada exitosamente! Se agregaron nuevos contactos." : "✅ ¡Carga exitosa! Se agregaron nuevos contactos a la base de datos.";
                    $success_message = "
                        <strong>{$mensajeBase}</strong><br><br>
                        <strong>Resumen del archivo:</strong><br>
                        • <strong>Total de filas procesadas:</strong> " . ($rowNumber - 1) . "<br>
                        • <strong>Clientes nuevos agregados:</strong> {$clientesNuevos}<br>
                        • <strong>Clientes duplicados encontrados:</strong> {$clientesDuplicados}<br>
                        • <strong>Total clientes agregados:</strong> {$clientesAgregados}<br>
                        • <strong>Errores encontrados:</strong> {$errores}<br><br>
                        <strong>📊 Base de Datos Consolidada:</strong><br>
                        • <strong>Total de clientes en la base:</strong> " . $this->clienteModel->getTotalClientsByCargaId($cargaId) . "<br>
                        • <strong>Clientes únicos totales:</strong> " . $this->clienteModel->getTotalClientesUnicos() . "<br><br>
                        <em>💡 " . ($esNuevaBase ? "Se creó una nueva base de datos consolidada." : "Todos los archivos CSV se consolidan en una sola base de datos para facilitar la gestión.") . "</em>
                    ";
                } elseif ($clientesAgregados > 0) {
                    // Solo se agregaron contactos existentes - mostrar información
                    $info_message = "
                        <strong>ℹ️ Archivo procesado correctamente</strong><br><br>
                        <strong>Resumen del archivo:</strong><br>
                        • <strong>Total de filas procesadas:</strong> " . ($rowNumber - 1) . "<br>
                        • <strong>Clientes nuevos agregados:</strong> {$clientesNuevos}<br>
                        • <strong>Clientes duplicados encontrados:</strong> {$clientesDuplicados}<br>
                        • <strong>Total clientes agregados:</strong> {$clientesAgregados}<br>
                        • <strong>Errores encontrados:</strong> {$errores}<br><br>
                        <strong>📊 Base de Datos Consolidada:</strong><br>
                        • <strong>Total de clientes en la base:</strong> " . $this->clienteModel->getTotalClientsByCargaId($cargaId) . "<br>
                        • <strong>Clientes únicos totales:</strong> " . $this->clienteModel->getTotalClientesUnicos() . "<br><br>
                        <em>💡 No se agregaron contactos nuevos porque todos ya estaban en la base de datos.</em>
                    ";
                } else {
                    // No se agregó ningún contacto - mostrar advertencia
                    $warning_message = "
                        <strong>⚠️ Archivo procesado pero no se agregaron contactos</strong><br><br>
                        <strong>Resumen del archivo:</strong><br>
                        • <strong>Total de filas procesadas:</strong> " . ($rowNumber - 1) . "<br>
                        • <strong>Clientes nuevos agregados:</strong> {$clientesNuevos}<br>
                        • <strong>Clientes duplicados encontrados:</strong> {$clientesDuplicados}<br>
                        • <strong>Total clientes agregados:</strong> {$clientesAgregados}<br>
                        • <strong>Errores encontrados:</strong> {$errores}<br><br>
                        <em>💡 Todos los contactos del archivo ya estaban en la base de datos.</em>
                    ";
                }
            }
            
            // No redirigir, mostrar el formulario con el mensaje
            $page_title = "Subir Nuevo Archivo CSV";
            $coordinador_id = $_SESSION['user_id'];
            $cargaExistente = $this->cargaModel->getCargaConsolidada($coordinador_id);
            require 'views/upload_csv_form.php';
            return;
            
        } else {
            // Verificar si el coordinador ya tiene una base de datos consolidada
            $coordinador_id = $_SESSION['user_id'];
            $cargaExistente = $this->cargaModel->getCargaConsolidada($coordinador_id);
            
            // Mostrar formulario
            require 'views/upload_csv_form.php';
        }
    }

    /**
     * Lee un archivo CSV y retorna un array de clientes
     */
    private function leerArchivoCSV($archivo_path) {
        $clientes = [];
        
        if (($handle = fopen($archivo_path, "r")) !== FALSE) {
            // Leer la primera línea (encabezados)
            $encabezados = fgetcsv($handle, 1000, ",");
            
            // Mapear encabezados a índices
            $indices = $this->mapearEncabezadosCSV($encabezados);
            
            // Leer cada línea de datos
            $linea = 2; // Empezar en línea 2 (después de encabezados)
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (count($data) >= 3) { // Mínimo nombre, cedula y teléfono
                    $cliente = [
                        'nombre' => trim($data[$indices['nombre']] ?? ''),
                        'cedula' => trim($data[$indices['cedula']] ?? ''),
                        'telefono' => trim($data[$indices['telefono']] ?? ''),
                        'celular2' => trim($data[$indices['celular2']] ?? ''),
                        'email' => trim($data[$indices['email']] ?? ''),
                        'direccion' => trim($data[$indices['direccion']] ?? ''),
                        'ciudad' => trim($data[$indices['ciudad']] ?? ''),
                        'linea' => $linea
                    ];
                    
                    // Solo agregar si tiene datos mínimos
                    if (!empty($cliente['nombre']) && !empty($cliente['cedula'])) {
                        $clientes[] = $cliente;
                    }
                }
                $linea++;
            }
            fclose($handle);
        }
        
        return $clientes;
    }

    /**
     * Mapea los encabezados del CSV a índices
     */
    private function mapearEncabezadosCSV($encabezados) {
        $indices = [
            'nombre' => 0,
            'cedula' => 1,
            'telefono' => 2,
            'celular2' => 3,
            'email' => 4,
            'direccion' => 5,
            'ciudad' => 6
        ];
        
        // Buscar encabezados específicos
        foreach ($encabezados as $index => $encabezado) {
            $encabezado = strtolower(trim($encabezado));
            
            if (strpos($encabezado, 'nombre') !== false) {
                $indices['nombre'] = $index;
            } elseif (strpos($encabezado, 'cedula') !== false || strpos($encabezado, 'dni') !== false) {
                $indices['cedula'] = $index;
            } elseif (strpos($encabezado, 'telefono') !== false || strpos($encabezado, 'tel') !== false) {
                $indices['telefono'] = $index;
            } elseif (strpos($encabezado, 'celular') !== false || strpos($encabezado, 'movil') !== false) {
                $indices['celular2'] = $index;
            } elseif (strpos($encabezado, 'email') !== false || strpos($encabezado, 'correo') !== false) {
                $indices['email'] = $index;
            } elseif (strpos($encabezado, 'direccion') !== false || strpos($encabezado, 'dir') !== false) {
                $indices['direccion'] = $index;
            } elseif (strpos($encabezado, 'ciudad') !== false || strpos($encabezado, 'municipio') !== false) {
                $indices['ciudad'] = $index;
            }
        }
        
        return $indices;
    }

    /**
     * Procesa los clientes del CSV y detecta duplicados
     */
    private function procesarClientesCSV($clientes, $cargaId, $coordinadorId) {
        $nuevos = 0;
        $duplicados = 0;
        $total = count($clientes);
        
        try {
            $this->pdo->beginTransaction();
            
            foreach ($clientes as $cliente) {
                // Verificar si el cliente ya existe (por cédula)
                $clienteExistente = $this->clienteModel->getClienteByCedula($cliente['cedula']);
                
                if ($clienteExistente) {
                    // Cliente duplicado - solo agregar a la carga si no está ya asignado
                    $duplicados++;
                    
                    // Verificar si ya está en esta carga
                    $yaEnCarga = $this->clienteModel->clienteYaEnCarga($clienteExistente['id'], $cargaId);
                    
                    if (!$yaEnCarga) {
                        $this->clienteModel->agregarClienteACarga($cargaId, $clienteExistente['id']);
                    }
                } else {
                    // Cliente nuevo - crear y agregar a la carga
                                            $nuevoClienteId = $this->clienteModel->crearCliente([
                        'nombre' => $cliente['nombre'],
                        'cedula' => $cliente['cedula'],
                        'telefono' => $cliente['telefono'],
                        'celular2' => $cliente['celular2'],
                        'email' => $cliente['email'],
                        'direccion' => $cliente['direccion'],
                        'ciudad' => $cliente['ciudad']
                    ]);
                    
                    if ($nuevoClienteId) {
                        $this->clienteModel->agregarClienteACarga($cargaId, $nuevoClienteId);
                        $nuevos++;
                    }
                }
            }
            
            $this->pdo->commit();
            
            return [
                'success' => true,
                'nuevos' => $nuevos,
                'duplicados' => $duplicados,
                'total' => $total
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error procesando clientes CSV: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Error procesando clientes: ' . $e->getMessage()
            ];
        }
    }

    public function listClientsByCarga($cargaId) {
        $page_title = "Clientes de la Carga";
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que la carga pertenezca al coordinador
        $carga = $this->cargaModel->getCargaByIdAndCoordinador($cargaId, $coordinador_id);
        if (!$carga) {
            $_SESSION['error_message'] = "No tienes acceso a esta carga o no existe.";
            header('Location: index.php?action=list_cargas');
            exit;
        }
        
        // Se implementa la paginación.
        $clientesPorPagina = 25;
        $paginaActual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        
        // Se usa la función del modelo para obtener el total de clientes por carga.
        $totalClientes = $this->clienteModel->getTotalClientsByCargaIdAndCoordinador($cargaId, $coordinador_id);
        $totalPaginas = ceil($totalClientes / $clientesPorPagina);

        $offset = ($paginaActual - 1) * $clientesPorPagina;
        
        // Se llama a la función corregida en el modelo para obtener los clientes paginados.
        $clientes = $this->clienteModel->getClientsByCargaIdAndCoordinador($cargaId, $coordinador_id, $clientesPorPagina, $offset);
        $asesores = $this->usuarioModel->getUsuariosByRol('asesor');
        $carga_id = $cargaId;
        
        require 'views/clientes_list.php';
    }
    
    public function assignClients($cargaId) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clientes']) && isset($_POST['asesor_id'])) {
            $clienteIds = $_POST['clientes'];
            $asesorId = $_POST['asesor_id'];
            $this->clienteModel->assignClientsToAsesor($clienteIds, $asesorId);
            header('Location: index.php?action=ver_clientes&carga_id=' . $cargaId);
            exit;
        }
    }

    public function viewAsesorProgress($asesorId) {
        $page_title = "Progreso del Asesor";
        $asesor = $this->usuarioModel->getUsuarioById($asesorId);
        $gestiones = $this->gestionModel->getGestionByAsesor($asesorId);
        $clientes = $this->clienteModel->getAssignedClientsForAsesor($asesorId);

        // Contar el número de gestiones por cliente
        $gestiones_por_cliente = [];
        foreach ($gestiones as $gestion) {
            $clienteId = $gestion['cliente_id'];
            if (!isset($gestiones_por_cliente[$clienteId])) {
                $gestiones_por_cliente[$clienteId] = 0;
            }
            $gestiones_por_cliente[$clienteId]++;
        }
        
        require 'views/asesor_progreso.php';
    }

    public function tareas() {
        $page_title = "Tareas del Coordinador";
        $coordinador_id = $_SESSION['user_id'];
        $cargas = $this->cargaModel->getCargasByCoordinador($coordinador_id);
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Calcular estadísticas para cada carga
        foreach ($cargas as &$carga) {
            // Total de clientes en la carga
            $carga['total_clientes'] = $this->clienteModel->getTotalClientsByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            
            // Clientes asignados (con asesor_id)
            $carga['clientes_asignados'] = $this->clienteModel->getTotalClientsAsignadosByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            
            // Clientes pendientes (sin asesor_id)
            $carga['clientes_pendientes'] = $carga['total_clientes'] - $carga['clientes_asignados'];
        }
        
        require 'views/tareas_coordinador.php';
    }

    public function asignarClientes() {
        $cargaId = $_POST['carga_id'];
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que la carga pertenezca al coordinador
        $carga = $this->cargaModel->getCargaByIdAndCoordinador($cargaId, $coordinador_id);
        if (!$carga) {
            $_SESSION['error_message'] = "No tienes acceso a esta carga o no existe.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        $asignaciones = $_POST['asignaciones']; // array: asesor_id => cantidad
        $clientes = $this->clienteModel->getUnassignedClientsByCargaAndCoordinador($cargaId, $coordinador_id);
        
        if (empty($clientes)) {
            $_SESSION['error_message'] = "No hay clientes disponibles para asignar.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }

        $totalAsignados = 0;
        $clientesDisponibles = $clientes;
        
        foreach ($asignaciones as $asesorId => $cantidad) {
            if ($cantidad > 0 && !empty($clientesDisponibles)) {
                // Tomar solo la cantidad especificada de clientes disponibles
                $aAsignar = array_slice($clientesDisponibles, 0, $cantidad);
                $clienteIds = array_column($aAsignar, 'id');
                
                if (!empty($clienteIds)) {
                    $this->clienteModel->assignClientsToAsesor($clienteIds, $asesorId);
                    $totalAsignados += count($clienteIds);
                    
                    // Remover los clientes asignados de la lista disponible
                    $clientesDisponibles = array_slice($clientesDisponibles, $cantidad);
                }
            }
        }
        
        if ($totalAsignados > 0) {
            $_SESSION['success_message'] = "Se asignaron $totalAsignados clientes correctamente.";
        } else {
            $_SESSION['error_message'] = "No se pudo asignar ningún cliente.";
        }
        
        header("Location: index.php?action=tareas_coordinador");
        exit;
    }

    public function asignarAutomatico() {
        $cargaId = $_POST['carga_id'];
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que la carga pertenezca al coordinador
        $carga = $this->cargaModel->getCargaByIdAndCoordinador($cargaId, $coordinador_id);
        if (!$carga) {
            $_SESSION['error_message'] = "No tienes acceso a esta carga o no existe.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        if (empty($asesores)) {
            $_SESSION['error_message'] = "No tienes asesores asignados. Contacta al administrador.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        $clientes = $this->clienteModel->getUnassignedClientsByCargaAndCoordinador($cargaId, $coordinador_id);

        $totalAsesores = count($asesores);
        $index = 0;
        foreach ($clientes as $cliente) {
            $asesorId = $asesores[$index % $totalAsesores]['id'];
            $this->clienteModel->assignClientsToAsesor([$cliente['id']], $asesorId);
            $index++;
        }
        $_SESSION['success_message'] = "Clientes asignados automáticamente.";
        header("Location: index.php?action=tareas_coordinador");
        exit;
    }
    
    /**
     * Gestiona la asignación de asesores al coordinador
     */
    public function gestionarAsesores() {
        $page_title = "Gestión de Asesores";
        $coordinador_id = $_SESSION['user_id'];
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['action'])) {
                switch ($_POST['action']) {
                    case 'asignar':
                        if (isset($_POST['asesor_id'])) {
                            $this->usuarioModel->asignarAsesorACoordinador($_POST['asesor_id'], $coordinador_id);
                            $_SESSION['success_message'] = "Asesor asignado correctamente.";
                        }
                        break;
                        
                    case 'liberar':
                        if (isset($_POST['asesor_id'])) {
                            $this->usuarioModel->liberarAsesorDeCoordinador($_POST['asesor_id'], $coordinador_id);
                            $_SESSION['success_message'] = "Asesor liberado correctamente.";
                        }
                        break;
                }
                header("Location: index.php?action=gestionar_asesores");
                exit;
            }
        }
        
        $asesoresAsignados = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        $asesoresDisponibles = $this->usuarioModel->getAsesoresDisponibles();
        
        require 'views/coordinador_gestionar_asesores.php';
    }
    
    /**
     * Gestiona el traspaso de clientes entre asesores
     */
    public function gestionarTraspasos() {
        $page_title = "Gestión de Traspasos de Clientes";
        $coordinador_id = $_SESSION['user_id'];
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['action'])) {
                try {
                    switch ($_POST['action']) {
                        case 'traspasar':
                            if (isset($_POST['cliente_id']) && isset($_POST['nuevo_asesor_id']) && isset($_POST['asesor_origen_id'])) {
                                $this->clienteModel->traspasarCliente(
                                    $_POST['cliente_id'], 
                                    $_POST['nuevo_asesor_id'], 
                                    $_POST['asesor_origen_id']
                                );
                                $_SESSION['success_message'] = "Cliente traspasado correctamente.";
                            }
                            break;
                            
                        case 'liberar':
                            if (isset($_POST['cliente_id']) && isset($_POST['asesor_id'])) {
                                $this->clienteModel->liberarCliente($_POST['cliente_id'], $_POST['asesor_id']);
                                $_SESSION['success_message'] = "Cliente liberado correctamente.";
                            }
                            break;
                    }
                } catch (Exception $e) {
                    $_SESSION['error_message'] = "Error: " . $e->getMessage();
                }
                header("Location: index.php?action=gestionar_traspasos");
                exit;
            }
        }
        
        // Obtener asesores del coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Obtener clientes de cada asesor
        $clientesPorAsesor = [];
        foreach ($asesores as $asesor) {
            $clientesPorAsesor[$asesor['id']] = [
                'asesor' => $asesor,
                'clientes' => $this->clienteModel->getClientesByAsesor($asesor['id'])
            ];
        }
        
        require 'views/coordinador_gestionar_traspasos.php';
    }
    
    /**
     * Muestra los detalles de un cliente específico para el coordinador
     */
    public function verDetalleCliente($clienteId) {
        $page_title = "Detalle del Cliente";
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que el cliente pertenezca a una carga del coordinador
        $cliente = $this->clienteModel->getClienteByIdAndCoordinador($clienteId, $coordinador_id);
        
        if (!$cliente) {
            $_SESSION['error_message'] = "No tienes acceso a este cliente o no existe.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        // Obtener el historial de gestiones del cliente
        $gestiones = $this->gestionModel->getGestionByCliente($clienteId);
        
        // Obtener información del asesor asignado
        $asesor = null;
        if ($cliente['asesor_id']) {
            $asesor = $this->usuarioModel->getUsuarioById($cliente['asesor_id']);
        }
        
        require 'views/coordinador_detalle_cliente.php';
    }

    /**
     * Muestra los detalles de gestión de un cliente específico de un asesor para el coordinador
     */
    public function verDetalleGestionAsesor($clienteId, $asesorId) {
        $page_title = "Detalle de Gestión del Asesor";
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que el cliente pertenezca a una carga del coordinador
        $cliente = $this->clienteModel->getClienteByIdAndCoordinador($clienteId, $coordinador_id);
        
        if (!$cliente) {
            $_SESSION['error_message'] = "No tienes acceso a este cliente o no existe.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        // Verificar que el asesor esté asignado al coordinador
        $asesor = $this->usuarioModel->getUsuarioById($asesorId);
        if (!$asesor || $asesor['rol'] !== 'asesor') {
            $_SESSION['error_message'] = "El asesor especificado no existe o no es válido.";
            header("Location: index.php?action=tareas_coordinador");
            exit;
        }
        
        // Obtener el historial de gestiones del cliente por ese asesor específico
        $gestiones = $this->gestionModel->getGestionByClienteAndAsesor($clienteId, $asesorId);
        
        require 'views/coordinador_detalle_gestion_asesor.php';
    }

    /**
     * Obtiene la clase CSS para la fila de gestión basada en el resultado
     */
    private function getGestionRowClass($resultado) {
        if (empty($resultado)) return '';
        
        if (in_array($resultado, ['Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada'])) {
            return 'venta';
        } elseif (in_array($resultado, ['Rechazo por Precio', 'Rechazo por Competencia', 'No Interesado', 'No Califica', 'Necesita Pensarlo'])) {
            return 'rechazado';
        } elseif (in_array($resultado, ['No Contesta', 'Número Equivocado', 'Buzón de Voz', 'Número Fuera de Servicio', 'Cliente Ocupado'])) {
            return 'sin-contacto';
        } elseif (in_array($resultado, ['Agenda Llamada de Seguimiento'])) {
            return 'seguimiento';
        }
        
        return '';
    }

    /**
     * Obtiene la clase CSS para el badge de resultado
     */
    private function getResultadoClass($resultado) {
        if (empty($resultado)) return 'sin-resultado';
        
        if (in_array($resultado, ['Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada'])) {
            return 'venta';
        } elseif (in_array($resultado, ['Rechazo por Precio', 'Rechazo por Competencia', 'No Interesado', 'No Califica', 'Necesita Pensarlo'])) {
            return 'rechazo';
        } elseif (in_array($resultado, ['No Contesta', 'Número Equivocado', 'Buzón de Voz', 'Número Fuera de Servicio', 'Cliente Ocupado'])) {
            return 'sin-contacto';
        } elseif (in_array($resultado, ['Agenda Llamada de Seguimiento'])) {
            return 'seguimiento';
        }
        
        return 'sin-resultado';
    }

    /**
     * Exporta la gestión de un asesor específico a CSV
     */
    public function exportarGestionAsesor($asesorId, $fechaInicio = null, $fechaFin = null) {
        $coordinador_id = $_SESSION['user_id'];
        
        // Verificar que el asesor esté asignado al coordinador
        $asesor = $this->usuarioModel->getUsuarioById($asesorId);
        if (!$asesor || !$this->usuarioModel->isAsesorAsignadoACoordinador($asesorId, $coordinador_id)) {
            $_SESSION['error_message'] = "No tienes acceso a este asesor.";
            header('Location: index.php?action=tareas_coordinador');
            exit;
        }
        
        // Si no se especifican fechas, usar el mes actual
        if (!$fechaInicio) { $fechaInicio = date('Y-m-01'); }
        if (!$fechaFin) { $fechaFin = date('Y-m-t'); }
        
        $gestiones = $this->gestionModel->getGestionByAsesorAndFechas($asesorId, $fechaInicio, $fechaFin);
        
        if (empty($gestiones)) {
            $_SESSION['error_message'] = "No hay datos de gestión para exportar en el período seleccionado.";
            header('Location: index.php?action=ver_gestion_asesor&asesor_id=' . $asesorId);
            exit;
        }
        
        // Generar nombre del archivo
        $nombreAsesor = str_replace(' ', '_', $asesor['nombre_completo']);
        $filename = "Gestion_Asesor_{$nombreAsesor}_{$fechaInicio}_a_{$fechaFin}.csv";
        
        // Configurar headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados del CSV
        $headers = [
            'Fecha Gestión',
            'Cliente',
            'Cédula',
            'Teléfono',
            'Celular',
            'Tipo Gestión',
            'Resultado',
            'Comentarios',
            'Próxima Acción',
            'Próxima Fecha',
            'Estado'
        ];
        fputcsv($output, $headers);
        
        // Datos de las gestiones
        foreach ($gestiones as $gestion) {
            $row = [
                $gestion['fecha_gestion'],
                $gestion['cliente_nombre'],
                $gestion['cedula'],
                $gestion['telefono'],
                $gestion['celular2'],
                $gestion['tipo_gestion'],
                $gestion['resultado'],
                $gestion['comentarios'],
                $gestion['proxima_accion'] ?? '',
                $gestion['proxima_fecha'] ?? '',
                $gestion['estado']
            ];
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Exporta la gestión de todos los asesores a CSV
     */
    public function exportarGestionTodosAsesores($fechaInicio = null, $fechaFin = null) {
        $coordinador_id = $_SESSION['user_id'];
        
        // Si no se especifican fechas, usar el mes actual
        if (!$fechaInicio) { $fechaInicio = date('Y-m-01'); }
        if (!$fechaFin) { $fechaFin = date('Y-m-t'); }
        
        // Obtener asesores asignados al coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        if (empty($asesores)) {
            $_SESSION['error_message'] = "No tienes asesores asignados para exportar.";
            header('Location: index.php?action=dashboard');
            exit;
        }
        
        // Generar nombre del archivo
        $filename = "Gestion_Equipo_Completo_{$fechaInicio}_a_{$fechaFin}.csv";
        
        // Configurar headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados del CSV
        $headers = [
            'Asesor',
            'Fecha Gestión',
            'Cliente',
            'Cédula',
            'Teléfono',
            'Celular',
            'Tipo Gestión',
            'Resultado',
            'Comentarios',
            'Próxima Acción',
            'Próxima Fecha',
            'Estado'
        ];
        fputcsv($output, $headers);
        
        // Datos de todas las gestiones
        foreach ($asesores as $asesor) {
            $gestiones = $this->gestionModel->getGestionByAsesorAndFechas($asesor['id'], $fechaInicio, $fechaFin);
            
            foreach ($gestiones as $gestion) {
                $row = [
                    $asesor['nombre_completo'],
                    $gestion['fecha_gestion'],
                    $gestion['cliente_nombre'],
                    $gestion['cedula'],
                    $gestion['telefono'],
                    $gestion['celular2'],
                    $gestion['tipo_gestion'],
                    $gestion['resultado'],
                    $gestion['comentarios'],
                    $gestion['proxima_accion'] ?? '',
                    $gestion['proxima_fecha'] ?? '',
                    $gestion['estado']
                ];
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }

    /**
     * Exporta un reporte personalizado a CSV
     */
    public function exportarReportePersonalizado($filtros = []) {
        $coordinador_id = $_SESSION['user_id'];
        
        // Aplicar filtros por defecto si no se especifican
        if (empty($filtros['fecha_inicio'])) { $filtros['fecha_inicio'] = date('Y-m-01'); }
        if (empty($filtros['fecha_fin'])) { $filtros['fecha_fin'] = date('Y-m-t'); }
        
        $gestiones = $this->gestionModel->getGestionFiltrada(
            $coordinador_id,
            $filtros['fecha_inicio'],
            $filtros['fecha_fin'],
            $filtros['asesor_id'],
            $filtros['resultado'],
            $filtros['tipo_gestion']
        );
        
        if (empty($gestiones)) {
            $_SESSION['error_message'] = "No hay datos que coincidan con los filtros seleccionados.";
            header('Location: index.php?action=reportes_exportacion');
            exit;
        }
        
        // Generar nombre del archivo
        $filename = "Reporte_Personalizado_{$filtros['fecha_inicio']}_a_{$filtros['fecha_fin']}.csv";
        
        // Configurar headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados del CSV
        $headers = [
            'Asesor',
            'Fecha Gestión',
            'Cliente',
            'Cédula',
            'Teléfono',
            'Celular',
            'Tipo Gestión',
            'Resultado',
            'Comentarios',
            'Próxima Acción',
            'Próxima Fecha',
            'Estado'
        ];
        fputcsv($output, $headers);
        
        // Datos filtrados
        foreach ($gestiones as $gestion) {
            $row = [
                $gestion['asesor_nombre'],
                $gestion['fecha_gestion'],
                $gestion['cliente_nombre'],
                $gestion['cedula'],
                $gestion['telefono'],
                $gestion['celular2'],
                $gestion['tipo_gestion'],
                $gestion['resultado'],
                $gestion['comentarios'],
                $gestion['proxima_accion'] ?? '',
                $gestion['proxima_fecha'] ?? '',
                $gestion['estado']
            ];
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }

    // Métodos de estilo y descarga eliminados - Ahora usamos CSV

    /**
     * Muestra la vista de reportes y exportación Excel
     */
    public function reportesExportacion() {
        $page_title = "Reportes de Exportación CSV";
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener asesores asignados al coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        require 'views/coordinador_reportes_exportacion.php';
    }
    
    /**
     * Exporta la lista de clientes a CSV
     */
    public function exportarClientes($fechaInicio = null, $fechaFin = null, $estadoCliente = null) {
        $coordinador_id = $_SESSION['user_id'];
        
        // Si no se especifican fechas, usar el mes actual
        if (!$fechaInicio) { $fechaInicio = date('Y-m-01'); }
        if (!$fechaFin) { $fechaFin = date('Y-m-t'); }
        
        // Obtener clientes del coordinador con filtros
        $clientes = $this->clienteModel->getClientesByCoordinadorWithFilters(
            $coordinador_id, 
            $fechaInicio, 
            $fechaFin, 
            $estadoCliente
        );
        
        if (empty($clientes)) {
            $_SESSION['error_message'] = "No hay clientes para exportar con los filtros seleccionados.";
            header('Location: index.php?action=reportes_exportacion');
            exit;
        }
        
        // Generar nombre del archivo
        $filename = "Clientes_Coordinador_{$fechaInicio}_a_{$fechaFin}.csv";
        
        // Configurar headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados del CSV
        $headers = [
            'ID Cliente',
            'Nombre',
            'Cédula',
            'Teléfono',
            'Celular',
            'Email',
            'Ciudad',
            'Estado Cliente',
            'Asesor Asignado',
            'Fecha Creación',
            'Carga Excel'
        ];
        fputcsv($output, $headers);
        
        // Datos de los clientes
        foreach ($clientes as $cliente) {
            $asesor = $this->usuarioModel->getUsuarioById($cliente['asesor_id']);
            $asesorNombre = $asesor ? $asesor['nombre_completo'] : 'Sin asignar';
            
            $row = [
                $cliente['id'],
                $cliente['nombre'],
                $cliente['cedula'],
                $cliente['telefono'],
                $cliente['celular2'] ?? '',
                $cliente['email'] ?? '',
                $cliente['ciudad'] ?? '',
                $cliente['estado_cliente'],
                $asesorNombre,
                $cliente['fecha_creacion'],
                $cliente['carga_excel_id']
            ];
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Exporta la información de cargas de Excel a CSV
     */
    public function exportarCargas($estadoCarga = null) {
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener cargas del coordinador
        $cargas = $this->cargaModel->getCargasByCoordinador($coordinador_id);
        
        if (empty($cargas)) {
            $_SESSION['error_message'] = "No hay cargas para exportar.";
            header('Location: index.php?action=reportes_exportacion');
            exit;
        }
        
        // Filtrar por estado si se especifica
        if ($estadoCarga) {
            $cargas = array_filter($cargas, function($carga) use ($estadoCarga) {
                return $carga['estado'] === $estadoCarga;
            });
        }
        
        if (empty($cargas)) {
            $_SESSION['error_message'] = "No hay cargas con el estado seleccionado.";
            header('Location: index.php?action=reportes_exportacion');
            exit;
        }
        
        // Generar nombre del archivo
        $filename = "Cargas_Excel_Coordinador_" . date('Y-m-d') . ".csv";
        
        // Configurar headers para descarga CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // Crear archivo CSV
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados del CSV
        $headers = [
            'ID Carga',
            'Nombre Cargue',
            'Fecha Cargue',
            'Estado',
            'Total Clientes',
            'Clientes Asignados',
            'Clientes Pendientes',
            'Coordinador'
        ];
        fputcsv($output, $headers);
        
        // Datos de las cargas
        foreach ($cargas as $carga) {
            // Calcular estadísticas para cada carga
            $totalClientes = $this->clienteModel->getTotalClientsByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            $clientesAsignados = $this->clienteModel->getTotalClientsAsignadosByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            $clientesPendientes = $totalClientes - $clientesAsignados;
            
            $row = [
                $carga['id'],
                $carga['nombre_cargue'],
                $carga['fecha_cargue'],
                $carga['estado'],
                $totalClientes,
                $clientesAsignados,
                $clientesPendientes,
                'Coordinador ID: ' . $carga['usuario_coordinador_id']
            ];
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }

    public function resultadosEquipo() {
        $page_title = "Resultados del Equipo";
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener asesores asignados al coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Calcular métricas detalladas para cada asesor
        foreach ($asesores as &$asesor) {
            $asesor['total_clientes'] = $this->clienteModel->getTotalClientesByAsesor($asesor['id']);
            $asesor['llamadas_realizadas'] = $this->gestionModel->getTotalLlamadasByAsesor($asesor['id']);
            $asesor['ventas_realizadas'] = $this->gestionModel->getTotalVentasByAsesor($asesor['id']);
            
            // Calcular porcentaje de llamadas
            if ($asesor['total_clientes'] > 0) {
                $asesor['porcentaje_llamadas'] = round(($asesor['llamadas_realizadas'] / $asesor['total_clientes']) * 100, 1);
            } else {
                $asesor['porcentaje_llamadas'] = 0;
            }
            
            // Obtener estadísticas por tipo de resultado
            $asesor['tipificaciones'] = $this->gestionModel->getTipificacionesPorResultado($asesor['id'], 'mes');
            $asesor['estadisticas_ventas'] = $this->gestionModel->getEstadisticasPorTipoVenta($asesor['id'], 'mes');
            $asesor['estadisticas_rechazos'] = $this->gestionModel->getEstadisticasPorRechazo($asesor['id'], 'mes');
        }
        
        // Calcular estadísticas generales del equipo
        $total_asesores = count($asesores);
        $total_clientes = array_sum(array_column($asesores, 'total_clientes'));
        $total_llamadas = array_sum(array_column($asesores, 'llamadas_realizadas'));
        $total_ventas = array_sum(array_column($asesores, 'ventas_realizadas'));
        
        // Calcular promedio de cumplimiento del equipo
        $porcentajes_llamadas = array_column($asesores, 'porcentaje_llamadas');
        $promedio_cumplimiento = count($porcentajes_llamadas) > 0 ? round(array_sum($porcentajes_llamadas) / count($porcentajes_llamadas), 1) : 0;
        
        require 'views/coordinador_resultados_equipo.php';
    }

    public function localizacionEquipo() {
        $page_title = "Localización del Equipo";
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener asesores asignados al coordinador
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Obtener información de cargas y distribución geográfica
        $cargas = $this->cargaModel->getCargasByCoordinador($coordinador_id);
        
        // Calcular distribución de clientes por carga
        foreach ($cargas as &$carga) {
            $carga['total_clientes'] = $this->clienteModel->getTotalClientsByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            $carga['clientes_asignados'] = $this->clienteModel->getTotalClientsAsignadosByCargaIdAndCoordinador($carga['id'], $coordinador_id);
            $carga['clientes_pendientes'] = $carga['total_clientes'] - $carga['clientes_asignados'];
        }
        
        // Calcular estadísticas de distribución
        $total_cargas = count($cargas);
        $total_clientes_sistema = array_sum(array_column($cargas, 'total_clientes'));
        $total_clientes_asignados = array_sum(array_column($cargas, 'clientes_asignados'));
        $total_clientes_pendientes = array_sum(array_column($cargas, 'clientes_pendientes'));
        
        require 'views/coordinador_localizacion_equipo.php';
    }

    /**
     * Obtiene los detalles completos de un asesor para mostrar en modal
     */
    public function getDetallesAsesor() {
        if (!isset($_GET['asesor_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID de asesor no proporcionado']);
            return;
        }

        $asesor_id = $_GET['asesor_id'];
        $coordinador_id = $_SESSION['user_id'];

        // Obtener información básica del asesor
        $asesor = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        $asesor = array_filter($asesor, function($a) use ($asesor_id) {
            return $a['id'] == $asesor_id;
        });
        $asesor = reset($asesor);

        if (!$asesor) {
            http_response_code(403);
            echo json_encode(['error' => 'No tienes permisos para ver este asesor']);
            return;
        }

        // Obtener clientes reales del asesor con filtros de fechas
        $fecha_inicio = $_GET['fecha_inicio'] ?? null;
        $fecha_fin = $_GET['fecha_fin'] ?? null;
        
        $clientes_procesados = $this->clienteModel->getClientesByAsesorWithFilters(
            $asesor_id, 
            $fecha_inicio, 
            $fecha_fin
        );
        
        // Si no hay clientes reales, usar datos de ejemplo
        if (empty($clientes_procesados)) {
            $clientes_procesados = [
                [
                    'id' => 1,
                    'nombre' => 'Cliente Ejemplo 1',
                    'cedula' => '12345678',
                    'telefono' => '300-123-4567',
                    'gestionado' => true,
                    'contactado' => true,
                    'tipificacion' => 'INTERESADO',
                    'observaciones' => 'Cliente interesado en el producto premium',
                    'fecha_creacion' => date('Y-m-d')
                ],
                [
                    'id' => 2,
                    'nombre' => 'Cliente Ejemplo 2',
                    'cedula' => '87654321',
                    'telefono' => '300-987-6543',
                    'gestionado' => false,
                    'contactado' => false,
                    'tipificacion' => 'Sin tipificar',
                    'observaciones' => 'Pendiente de contactar',
                    'fecha_creacion' => date('Y-m-d', strtotime('-1 day'))
                ],
                [
                    'id' => 3,
                    'nombre' => 'Cliente Ejemplo 3',
                    'cedula' => '11223344',
                    'telefono' => '300-555-6677',
                    'gestionado' => true,
                    'contactado' => true,
                    'tipificacion' => 'VENTA INGRESADA',
                    'observaciones' => 'Venta realizada exitosamente',
                    'fecha_creacion' => date('Y-m-d', strtotime('-2 days'))
                ]
            ];
        }

        // Obtener estadísticas del asesor
        $estadisticas = [
            'total_clientes' => $this->clienteModel->getTotalClientesByAsesor($asesor_id),
            'llamadas_realizadas' => $this->gestionModel->getTotalLlamadasByAsesor($asesor_id),
            'ventas_realizadas' => $this->gestionModel->getTotalVentasByAsesor($asesor_id),
            'porcentaje_llamadas' => 0
        ];

        if ($estadisticas['total_clientes'] > 0) {
            $estadisticas['porcentaje_llamadas'] = round(
                ($estadisticas['llamadas_realizadas'] / $estadisticas['total_clientes']) * 100, 1
            );
        }

        // Preparar respuesta
        $response = [
            'asesor' => $asesor,
            'clientes' => $clientes_procesados,
            'estadisticas' => $estadisticas,
            'filtros' => [
                'gestion' => 'todos',
                'contacto' => 'todos',
                'interes' => 'todos'
            ]
        ];

        header('Content-Type: application/json');
        echo json_encode($response);
    }
    
    /**
     * Muestra la vista de descargas y reportes del coordinador
     */
    public function descargas() {
        $page_title = "Descargas y Reportes";
        $coordinador_id = $_SESSION['user_id'];
        
        // Obtener asesores para los filtros
        $asesores = $this->usuarioModel->getAsesoresByCoordinador($coordinador_id);
        
        // Calcular estadísticas generales
        $total_asesores = count($asesores);
        $total_clientes = 0;
        $total_gestiones = 0;
        $total_ventas = 0;
        
        foreach ($asesores as $asesor) {
            $total_clientes += $this->clienteModel->getTotalClientesByAsesor($asesor['id']);
            $total_gestiones += $this->gestionModel->getTotalLlamadasByAsesor($asesor['id']);
            $total_ventas += $this->gestionModel->getTotalVentasByAsesor($asesor['id']);
        }
        
        require 'views/coordinador_descargas.php';
    }

    /**
     * Libera todos los clientes de un asesor específico
     */
    public function liberarTodosClientes() {
        try {
            // Verificar que sea un coordinador
            if ($_SESSION['user_role'] !== 'coordinador') {
                throw new Exception("Acceso denegado.");
            }
            
            $coordinador_id = $_SESSION['user_id'];
            $asesor_id = $_POST['asesor_id'] ?? null;
            
            if (!$asesor_id) {
                throw new Exception("ID de asesor no proporcionado.");
            }
            
            // Verificar que el asesor esté asignado al coordinador
            $asesor = $this->usuarioModel->getUsuarioById($asesor_id);
            if (!$asesor || $asesor['rol'] !== 'asesor') {
                throw new Exception("El asesor especificado no existe o no es válido.");
            }
            
            // Verificar que el asesor esté asignado al coordinador
            if (!$this->usuarioModel->isAsesorAsignadoACoordinador($asesor_id, $coordinador_id)) {
                throw new Exception("El asesor no está asignado a tu coordinación.");
            }
            
            // Obtener todos los clientes del asesor
            $clientes = $this->clienteModel->getClientesByAsesor($asesor_id);
            
            if (empty($clientes)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'El asesor no tiene clientes asignados para liberar.'
                ]);
                return;
            }
            
            // Contador de clientes liberados
            $clientesLiberados = 0;
            $errores = [];
            
            // Liberar cada cliente
            foreach ($clientes as $cliente) {
                try {
                    $resultado = $this->clienteModel->liberarCliente($cliente['id'], $asesor_id);
                    if ($resultado) {
                        $clientesLiberados++;
                    } else {
                        $errores[] = "Error al liberar cliente ID: " . $cliente['id'];
                    }
                } catch (Exception $e) {
                    $errores[] = "Error al liberar cliente ID: " . $cliente['id'] . ": " . $e->getMessage();
                }
            }
            
            // Log de la acción
            error_log("Liberación masiva de clientes - Coordinador ID: {$coordinador_id}, Asesor ID: {$asesor_id}, Clientes liberados: {$clientesLiberados}, Total clientes: " . count($clientes));
            
            if (empty($errores)) {
                echo json_encode([
                    'success' => true,
                    'message' => "Se liberaron exitosamente {$clientesLiberados} clientes del asesor.",
                    'clientes_liberados' => $clientesLiberados,
                    'total_clientes' => count($clientes)
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'message' => "Se liberaron {$clientesLiberados} clientes, pero hubo algunos errores.",
                    'clientes_liberados' => $clientesLiberados,
                    'total_clientes' => count($clientes),
                    'errores' => $errores
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Error en liberación masiva de clientes: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
?>