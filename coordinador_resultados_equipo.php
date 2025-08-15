<?php
// Archivo: views/coordinador_resultados_equipo.php
// Vista para mostrar resultados y estadísticas del equipo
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
    echo getNavbar('Resultados', $_SESSION['user_role'] ?? '');
    ?>
    
    <div class="main-container">
        <!-- Encabezado -->
        <div class="card">
            <div class="card-header">
                📊 Resultados del Equipo
            </div>
            <div class="card-body">
                <h2>Estadísticas Generales del Equipo</h2>
                <p>Resumen del rendimiento de todos los asesores bajo tu coordinación.</p>
            </div>
        </div>
        
        <!-- Estadísticas generales del equipo -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_asesores ?? 0; ?></div>
                <div class="stat-label">Total Asesores</div>
                <p class="mt-20">Asesores activos en el equipo</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_clientes ?? 0; ?></div>
                <div class="stat-label">Total Clientes</div>
                <p class="mt-20">Clientes asignados al equipo</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_llamadas ?? 0; ?></div>
                <div class="stat-label">Total Llamadas</div>
                <p class="mt-20">Llamadas realizadas por el equipo</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_ventas ?? 0; ?></div>
                <div class="stat-label">Total Ventas</div>
                <p class="mt-20">Ventas concretadas por el equipo</p>
            </div>
        </div>
        
        <!-- Métricas de cumplimiento -->
        <div class="card">
            <div class="card-header">
                🎯 Métricas de Cumplimiento
            </div>
            <div class="card-body">
                <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="stat-card" style="background: linear-gradient(135deg, #10b981, #059669);">
                        <div class="stat-number" style="color: white;"><?php echo $promedio_cumplimiento ?? 0; ?>%</div>
                        <div class="stat-label" style="color: white;">Promedio Cumplimiento</div>
                        <p class="mt-20" style="color: #d1fae5;">Promedio del equipo en llamadas</p>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                        <div class="stat-number" style="color: white;"><?php echo $total_asesores > 0 ? round(($total_ventas / $total_asesores), 1) : 0; ?></div>
                        <div class="stat-label" style="color: white;">Promedio Ventas/Asesor</div>
                        <p class="mt-20" style="color: #dbeafe;">Ventas promedio por asesor</p>
                    </div>
                    
                    <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                        <div class="stat-number" style="color: white;"><?php echo $total_clientes > 0 ? round(($total_llamadas / $total_clientes), 1) : 0; ?></div>
                        <div class="stat-label" style="color: white;">Promedio Llamadas/Cliente</div>
                        <p class="mt-20" style="color: #fef3c7;">Llamadas promedio por cliente</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Resultados detallados por asesor -->
        <div class="card">
            <div class="card-header">
                👥 Resultados por Asesor
            </div>
            <div class="card-body">
                <?php if (!empty($asesores)): ?>
                    <?php foreach ($asesores as $asesor): ?>
                        <div class="stat-card mb-20" style="text-align: left; padding: 20px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <h3 style="margin: 0; color: #1f2937;"><?php echo htmlspecialchars($asesor['nombre_completo']); ?></h3>
                                <span class="asesor-status <?php echo $asesor['estado'] === 'Activo' ? 'status-activo' : 'status-inactivo'; ?>">
                                    <?php echo htmlspecialchars($asesor['estado']); ?>
                                </span>
                            </div>
                            
                            <!-- Métricas principales -->
                            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #3b82f6;"><?php echo $asesor['total_clientes'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Clientes</div>
                                </div>
                                
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #10b981;"><?php echo $asesor['llamadas_realizadas'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Llamadas</div>
                                </div>
                                
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #f59e0b;"><?php echo $asesor['ventas_realizadas'] ?? 0; ?></div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Ventas</div>
                                </div>
                                
                                <div style="text-align: center; padding: 15px; background: #f8fafc; border-radius: 8px;">
                                    <div style="font-size: 1.5rem; font-weight: bold; color: #8b5cf6;"><?php echo $asesor['porcentaje_llamadas'] ?? 0; ?>%</div>
                                    <div style="font-size: 0.8rem; color: #6b7280;">Cumplimiento</div>
                                </div>
                            </div>
                            
                            <!-- Estadísticas detalladas -->
                            <?php if (!empty($asesor['tipificaciones'])): ?>
                                <div style="margin-bottom: 15px;">
                                    <h4 style="color: #374151; margin-bottom: 10px;">📈 Tipificaciones del Mes</h4>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                                        <?php foreach ($asesor['tipificaciones'] as $tipificacion): ?>
                                            <div style="padding: 10px; background: #f3f4f6; border-radius: 6px; text-align: center;">
                                                <div style="font-weight: bold; color: #1f2937;"><?php echo htmlspecialchars($tipificacion['resultado']); ?></div>
                                                <div style="color: #6b7280; font-size: 0.9rem;"><?php echo $tipificacion['cantidad']; ?> casos</div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Botones de acción -->
                            <div style="text-align: center; margin-top: 20px;">
                                <a href="index.php?action=ver_gestion_asesor&asesor_id=<?php echo $asesor['id']; ?>" class="btn btn-primary">
                                    📊 Ver Progreso Detallado
                                </a>
                                <a href="index.php?action=exportar_gestion_asesor&asesor_id=<?php echo $asesor['id']; ?>" class="btn btn-success">
                                    📥 Exportar Reporte
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <strong>No hay asesores asignados.</strong> Los resultados aparecerán aquí una vez que tengas asesores en tu equipo.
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
                        <a href="index.php?action=exportar_gestion_todos_asesores" class="btn btn-success" style="width: 100%; padding: 15px;">
                            📊 Exportar Reporte General del Equipo
                        </a>
                    </div>
                    <div class="form-group">
                        <a href="index.php?action=reportes_exportacion" class="btn btn-primary" style="width: 100%; padding: 15px;">
                            📈 Ver Todos los Reportes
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
