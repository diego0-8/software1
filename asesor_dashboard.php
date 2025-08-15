<?php
// Archivo: views/asesor_dashboard.php
// Dashboard rediseñado del asesor - Limpio, centralizado y con barras desplegables
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php require_once 'shared_styles.php'; ?>
    <style>
        /* Dashboard centralizado y limpio */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            background: #f8fafc;
            min-height: 100vh;
        }
        
        /* Header principal centrado */
        .dashboard-header {
            text-align: center;
            margin-bottom: 30px;
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        .dashboard-header h1 {
            color: #1f2937;
            font-size: 2.2rem;
            margin-bottom: 10px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .dashboard-header p {
            color: #6b7280;
            font-size: 1.1rem;
            margin: 0;
        }
        
        /* Selector de período */
        .periodo-selector {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .periodo-btn {
            padding: 8px 16px;
            border: 2px solid #e2e8f0;
            background: white;
            color: #6b7280;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .periodo-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .periodo-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        /* Grid de tarjetas principales - Más pequeñas y organizadas */
        .stats-grid-main {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card-main {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card-main:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .stat-card-main::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .stat-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }
        
        .stat-icon.primary { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .stat-icon.success { background: linear-gradient(135deg, #10b981, #059669); }
        .stat-icon.warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .stat-icon.info { background: linear-gradient(135deg, #06b6d4, #0891b2); }
        .stat-icon.purple { background: linear-gradient(135deg, #8b5cf6, #7c3aed); }
        .stat-icon.pink { background: linear-gradient(135deg, #ec4899, #db2777); }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
        }
        
        .stat-description {
            color: #6b7280;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        /* Secciones colapsables */
        .collapsible-section {
            background: white;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        
        .section-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 20px 25px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .section-header:hover {
            background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
        }
        
        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-toggle {
            background: #3b82f6;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
        }
        
        .section-toggle:hover {
            background: #2563eb;
            transform: scale(1.1);
        }
        
        .section-toggle.collapsed {
            transform: rotate(180deg);
        }
        
        .section-content {
            padding: 25px;
            display: block;
        }
        
        .section-content.collapsed {
            display: none;
        }
        
        /* Grid de tarjetas secundarias */
        .stats-grid-secondary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card-secondary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 15px;
            transition: all 0.3s ease;
        }
        
        .stat-card-secondary:hover {
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .stat-card-secondary .stat-number {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        
        .stat-card-secondary .stat-description {
            font-size: 0.8rem;
        }
        
        /* Gráficos */
        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 20px;
        }
        
        .chart-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
        }
        
        .chart-title {
            text-align: center;
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 15px;
        }
        
        /* Tablas */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .table-container table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .table-container th {
            background: #f8fafc;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.9rem;
        }
        
        .table-container td {
            padding: 12px 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #4b5563;
            font-size: 0.9rem;
        }
        
        .table-container tr:hover {
            background: #f9fafb;
        }
        
        /* Botones de acción */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }
            
            .stats-grid-main {
                grid-template-columns: 1fr;
            }
            
            .stats-grid-secondary {
                grid-template-columns: 1fr;
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            .periodo-selector {
                flex-direction: column;
                align-items: center;
            }
            
            .periodo-btn {
                width: 100%;
                max-width: 200px;
            }
        }
        
        /* Animaciones */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <?php 
    require_once 'shared_navbar.php';
    echo getNavbar('Dashboard', $_SESSION['user_rol'] ?? '');
    ?>
    
    <div class="dashboard-container">
        <!-- Header Principal -->
        <div class="dashboard-header fade-in">
            <h1>📊 Dashboard del Asesor</h1>
            <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Asesor'); ?> - Gestiona tu rendimiento en tiempo real</p>
            
            <div class="periodo-selector">
                <button class="periodo-btn <?php echo $datos_dashboard['periodo'] === 'dia' ? 'active' : ''; ?>" onclick="cambiarPeriodo('dia')">
                    📅 Hoy
                </button>
                <button class="periodo-btn <?php echo $datos_dashboard['periodo'] === 'semana' ? 'active' : ''; ?>" onclick="cambiarPeriodo('semana')">
                    📊 Esta Semana
                </button>
                <button class="periodo-btn <?php echo $datos_dashboard['periodo'] === 'mes' ? 'active' : ''; ?>" onclick="cambiarPeriodo('mes')">
                    📈 Este Mes
                </button>
            </div>
        </div>
        
        <!-- Tarjetas Principales - Métricas Clave -->
        <div class="stats-grid-main fade-in">
            <div class="stat-card-main">
                <div class="stat-header">
                    <span class="stat-title">Total Clientes</span>
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $datos_dashboard['total_clientes'] ?? 0; ?></div>
                <div class="stat-description">Clientes asignados a tu portafolio</div>
            </div>
            
            <div class="stat-card-main">
                <div class="stat-header">
                    <span class="stat-title">Clientes Gestionados</span>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $datos_dashboard['clientes_gestionados'] ?? 0; ?></div>
                <div class="stat-description">Clientes que ya han sido contactados</div>
            </div>
            
            <div class="stat-card-main">
                <div class="stat-header">
                    <span class="stat-title">Clientes Pendientes</span>
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo ($datos_dashboard['total_clientes'] ?? 0) - ($datos_dashboard['clientes_gestionados'] ?? 0); ?></div>
                <div class="stat-description">Clientes que requieren tu atención</div>
            </div>
            
            <div class="stat-card-main">
                <div class="stat-header">
                    <span class="stat-title">Total Recaudado</span>
                    <div class="stat-icon info">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="stat-number">$<?php echo number_format($datos_dashboard['total_recaudado'] ?? 0, 0, ',', '.'); ?></div>
                <div class="stat-description">Monto total de ventas realizadas</div>
            </div>
        </div>
        
        <!-- Sección: Métricas de Rendimiento -->
        <div class="collapsible-section fade-in">
            <div class="section-header" onclick="toggleSection('rendimiento')">
                <div class="section-title">
                    📈 Métricas de Rendimiento
                    <span style="font-size: 0.9rem; color: #6b7280; font-weight: 400;">(<?php echo ucfirst($datos_dashboard['periodo']); ?>)</span>
                </div>
                <button class="section-toggle" id="toggle-rendimiento">▼</button>
            </div>
            <div class="section-content" id="content-rendimiento">
                <div class="stats-grid-secondary">
                    <div class="stat-card-secondary">
                        <div class="stat-number"><?php echo $metricas['ventas_exitosas'] ?? 0; ?></div>
                        <div class="stat-description">Ventas Exitosas</div>
                    </div>
                    <div class="stat-card-secondary">
                        <div class="stat-number"><?php echo $metricas['total_llamadas'] ?? 0; ?></div>
                        <div class="stat-description">Total Llamadas</div>
                    </div>
                    <div class="stat-card-secondary">
                        <div class="stat-number"><?php echo $metricas['tasa_conversion'] ?? 0; ?>%</div>
                        <div class="stat-description">Tasa de Conversión</div>
                    </div>
                    <div class="stat-card-secondary">
                        <div class="stat-number"><?php echo $metricas['tasa_contacto_efectivo'] ?? 0; ?>%</div>
                        <div class="stat-description">Tasa de Contacto</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sección: Análisis Visual -->
        <div class="collapsible-section fade-in">
            <div class="section-header" onclick="toggleSection('graficos')">
                <div class="section-title">
                    📊 Análisis Visual
                </div>
                <button class="section-toggle" id="toggle-graficos">▼</button>
            </div>
            <div class="section-content" id="content-graficos">
                <div class="charts-container">
                    <div class="chart-card">
                        <div class="chart-title">Tipificaciones por Resultado</div>
                        <canvas id="tipificacionesChart"></canvas>
                    </div>
                    <div class="chart-card">
                        <div class="chart-title">Llamadas por Día</div>
                        <canvas id="llamadasChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sección: Estadísticas de Ventas -->
        <div class="collapsible-section fade-in">
            <div class="section-header" onclick="toggleSection('ventas')">
                <div class="section-title">
                    💰 Estadísticas de Ventas
                </div>
                <button class="section-toggle" id="toggle-ventas">▼</button>
            </div>
            <div class="section-content" id="content-ventas">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo de Venta</th>
                                <th>Cantidad</th>
                                <th>Monto Promedio</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($estadisticasVentas)): ?>
                                <?php foreach ($estadisticasVentas as $venta): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($venta['resultado']); ?></td>
                                    <td><?php echo $venta['cantidad']; ?></td>
                                    <td>$<?php echo number_format($venta['monto_promedio'], 0); ?></td>
                                    <td>$<?php echo number_format($venta['monto_total'], 0); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center; color: #666;">No hay ventas registradas</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Sección: Clientes con Seguimiento -->
        <?php if (!empty($clientesSeguimiento)): ?>
        <div class="collapsible-section fade-in">
            <div class="section-header" onclick="toggleSection('seguimiento')">
                <div class="section-title">
                    📅 Clientes con Seguimiento Agendado
                    <span style="font-size: 0.9rem; color: #6b7280; font-weight: 400;">(<?php echo count($clientesSeguimiento); ?>)</span>
                </div>
                <button class="section-toggle" id="toggle-seguimiento">▼</button>
            </div>
            <div class="section-content" id="content-seguimiento">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Contacto</th>
                                <th>Última Gestión</th>
                                <th>Comentarios</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientesSeguimiento as $cliente): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong><br><small><?php echo htmlspecialchars($cliente['cedula']); ?></small></td>
                                <td><?php echo htmlspecialchars($cliente['telefono']); ?><br><small><?php echo htmlspecialchars($cliente['celular2']); ?></small></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($cliente['fecha_gestion'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($cliente['comentarios'], 0, 50)) . (strlen($cliente['comentarios']) > 50 ? '...' : ''); ?></td>
                                <td>
                                    <a href="index.php?action=gestionar_cliente&id=<?php echo $cliente['asignacion_id']; ?>" class="btn btn-primary">Gestionar</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Sección: Últimas Gestiones -->
        <div class="collapsible-section fade-in">
            <div class="section-header" onclick="toggleSection('gestiones')">
                <div class="section-title">
                    🔄 Últimas Gestiones
                    <span style="font-size: 0.9rem; color: #6b7280; font-weight: 400;">(Últimas 5)</span>
                </div>
                <button class="section-toggle" id="toggle-gestiones">▼</button>
            </div>
            <div class="section-content" id="content-gestiones">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Resultado</th>
                                <th>Fecha</th>
                                <th>Duración</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($ultimasGestiones)): ?>
                                <?php foreach ($ultimasGestiones as $gestion): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($gestion['nombre']); ?></strong><br><small><?php echo htmlspecialchars($gestion['cedula']); ?></small></td>
                                    <td><?php echo htmlspecialchars($gestion['tipo_gestion']); ?></td>
                                    <td>
                                        <?php if ($gestion['resultado']): ?>
                                            <span style="color: #28a745;"><?php echo htmlspecialchars($gestion['resultado']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #666;">Sin resultado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($gestion['fecha_gestion'])); ?></td>
                                    <td><?php echo $gestion['duracion_llamada'] ? round($gestion['duracion_llamada'], 1) . ' min' : '-'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; color: #666;">No hay gestiones registradas</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Botones de Acción -->
        <div class="action-buttons fade-in">
            <a href="index.php?action=mis_tareas" class="btn btn-primary">
                <i class="fas fa-tasks"></i> Ver Mis Tareas
            </a>
            <a href="index.php?action=mis_clientes" class="btn btn-secondary">
                <i class="fas fa-list"></i> Ver Mis Clientes
            </a>
            <a href="index.php?action=dashboard&periodo=<?php echo $datos_dashboard['periodo']; ?>" class="btn btn-success">
                <i class="fas fa-sync"></i> Actualizar Dashboard
            </a>
        </div>
    </div>
    
    <script>
        // Función para cambiar período
        function cambiarPeriodo(periodo) {
            window.location.href = 'index.php?action=dashboard&periodo=' + periodo;
        }
        
        // Función para alternar secciones
        function toggleSection(sectionName) {
            const content = document.getElementById('content-' + sectionName);
            const toggle = document.getElementById('toggle-' + sectionName);
            
            if (content.classList.contains('collapsed')) {
                content.classList.remove('collapsed');
                toggle.classList.remove('collapsed');
                toggle.textContent = '▼';
            } else {
                content.classList.add('collapsed');
                toggle.classList.add('collapsed');
                toggle.textContent = '▶';
            }
        }
        
        // Gráfico de tipificaciones
        const tipificacionesCtx = document.getElementById('tipificacionesChart').getContext('2d');
        new Chart(tipificacionesCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($tipificaciones, 'resultado')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($tipificaciones, 'cantidad')); ?>,
                    backgroundColor: [
                        '#28a745', '#20c997', '#17a2b8', '#007bff',
                        '#6f42c1', '#e83e8c', '#dc3545', '#fd7e14',
                        '#ffc107', '#6c757d', '#343a40'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 12 }
                        }
                    }
                }
            }
        });
        
        // Gráfico de llamadas por día
        const llamadasCtx = document.getElementById('llamadasChart').getContext('2d');
        new Chart(llamadasCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($llamadasPorDia, 'fecha')); ?>,
                datasets: [{
                    label: 'Total Llamadas',
                    data: <?php echo json_encode(array_column($llamadasPorDia, 'total_llamadas')); ?>,
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Ventas',
                    data: <?php echo json_encode(array_column($llamadasPorDia, 'ventas')); ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        labels: {
                            font: { size: 12 }
                        }
                    }
                }
            }
        });
        
        // Inicializar todas las secciones como expandidas
        document.addEventListener('DOMContentLoaded', function() {
            // Por defecto, mantener solo las métricas principales visibles
            // Las demás secciones se pueden colapsar
        });
    </script>
</body>
</html>