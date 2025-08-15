<?php
// Archivo: views/coordinador_localizacion_equipo.php
// Vista para mostrar la localización y distribución del equipo
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php require_once 'shared_styles.php'; ?>
</head>
<body>
    <?php 
    require_once 'shared_navbar.php';
    echo getNavbar('Localización', $_SESSION['user_role'] ?? '');
    ?>
    
    <div class="main-container">
        <!-- Encabezado -->
        <div class="card">
            <div class="card-header">
                🗺️ Localización del Equipo
            </div>
            <div class="card-body">
                <h2>Distribución y Ubicación del Equipo</h2>
                <p>Información sobre la distribución de clientes, cargas de Excel y asignaciones del equipo.</p>
            </div>
        </div>
        
        <!-- Estadísticas de distribución -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_cargas ?? 0; ?></div>
                <div class="stat-label">Total Cargas</div>
                <p class="mt-20">Archivos Excel cargados al sistema</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_clientes_sistema ?? 0; ?></div>
                <div class="stat-label">Total Clientes</div>
                <p class="mt-20">Clientes en el sistema</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_clientes_asignados ?? 0; ?></div>
                <div class="stat-label">Clientes Asignados</div>
                <p class="mt-20">Clientes con asesor asignado</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_clientes_pendientes ?? 0; ?></div>
                <div class="stat-label">Clientes Pendientes</div>
                <p class="mt-20">Clientes sin asesor asignado</p>
            </div>
        </div>
        
        <!-- Distribución por cargas -->
        <div class="card">
            <div class="card-header">
                📁 Distribución por Cargas de Excel
            </div>
            <div class="card-body">
                <?php if (!empty($cargas)): ?>
                    <?php foreach ($cargas as $carga): ?>
                        <div class="stat-card mb-20" style="text-align: left; padding: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <h3 style="margin: 0; color: #1f2937;">📊 <?php echo htmlspecialchars($carga['nombre_cargue']); ?></h3>
                                <span style="color: #6b7280; font-size: 0.9rem;">
                                    Cargado: <?php echo date('d/m/Y', strtotime($carga['fecha_cargue'])); ?>
                                </span>
                            </div>
                            
                            <!-- Métricas de la carga -->
                            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #3b82f6;"><?php echo $carga['total_clientes'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Total Clientes</div>
                                </div>
                                
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #10b981;"><?php echo $carga['clientes_asignados'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Asignados</div>
                                </div>
                                
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #f59e0b;"><?php echo $carga['clientes_pendientes'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Pendientes</div>
                                </div>
                            </div>
                            
                            <!-- Barra de progreso -->
                            <?php if ($carga['total_clientes'] > 0): ?>
                                <?php $porcentaje_asignacion = round(($carga['clientes_asignados'] / $carga['total_clientes']) * 100, 1); ?>
                                <div style="margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span style="font-size: 0.9rem; color: #6b7280;">Progreso de Asignación</span>
                                        <span style="font-size: 0.9rem; color: #6b7280;"><?php echo $porcentaje_asignacion; ?>%</span>
                                    </div>
                                    <div style="width: 100%; height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden;">
                                        <div style="width: <?php echo $porcentaje_asignacion; ?>%; height: 100%; background: linear-gradient(90deg, #10b981, #059669); transition: width 0.3s ease;"></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Botones de acción -->
                            <div style="text-align: center; margin-top: 20px;">
                                <a href="index.php?action=ver_clientes&carga_id=<?php echo $carga['id']; ?>" class="btn btn-primary">
                                    👥 Ver Clientes
                                </a>
                                <a href="index.php?action=asignar_clientes&carga_id=<?php echo $carga['id']; ?>" class="btn btn-success">
                                    📋 Asignar Clientes
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <strong>No hay cargas de Excel.</strong> Las cargas aparecerán aquí una vez que subas archivos al sistema.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Distribución por asesores -->
        <div class="card">
            <div class="card-header">
                👥 Distribución por Asesores
            </div>
            <div class="card-body">
                <?php if (!empty($asesores)): ?>
                    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <?php foreach ($asesores as $asesor): ?>
                            <div class="stat-card" style="text-align: center; padding: 20px;">
                                <div style="margin-bottom: 15px;">
                                    <h4 style="margin: 0; color: #1f2937;"><?php echo htmlspecialchars($asesor['nombre_completo']); ?></h4>
                                    <span class="asesor-status <?php echo $asesor['estado'] === 'Activo' ? 'status-activo' : 'status-inactivo'; ?>" style="margin-top: 5px; display: inline-block;">
                                        <?php echo htmlspecialchars($asesor['estado']); ?>
                                    </span>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <div style="font-size: 2rem; font-weight: bold; color: #3b82f6;"><?php echo $asesor['total_clientes'] ?? 0; ?></div>
                                    <div style="color: #6b7280;">Clientes Asignados</div>
                                </div>
                                
                                <div style="margin-bottom: 15px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #10b981;"><?php echo $asesor['llamadas_realizadas'] ?? 0; ?></div>
                                    <div style="color: #6b7280;">Llamadas Realizadas</div>
                                </div>
                                
                                <div style="margin-bottom: 20px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #f59e0b;"><?php echo $asesor['ventas_realizadas'] ?? 0; ?></div>
                                    <div style="color: #6b7280;">Ventas Concretadas</div>
                                </div>
                                
                                <a href="index.php?action=ver_gestion_asesor&asesor_id=<?php echo $asesor['id']; ?>" class="btn btn-primary" style="width: 100%;">
                                    📊 Ver Detalles
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <strong>No hay asesores asignados.</strong> Los asesores aparecerán aquí una vez que sean asignados a tu coordinación.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Acciones rápidas -->
        <div class="card">
            <div class="card-header">
                🚀 Acciones Rápidas
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <a href="index.php?action=subir_excel" class="btn btn-primary" style="width: 100%; padding: 15px;">
                            📁 Subir Nueva Carga Excel
                        </a>
                    </div>
                    <div class="form-group">
                        <a href="index.php?action=asignarAutomatico" class="btn btn-success" style="width: 100%; padding: 15px;">
                            ⚡ Asignación Automática
                        </a>
                    </div>
                    <div class="form-group">
                        <a href="index.php?action=dashboard" class="btn btn-secondary" style="width: 100%; padding: 15px;">
                            🏠 Volver al Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php require_once 'shared_footer.php'; ?>
</body>
</html>
