<?php
// Archivo: views/asesor_tareas.php
// Vista rediseñada para tareas del asesor con pestañas y paginación
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php require_once 'shared_styles.php'; ?>
    <style>
        .tareas-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f8fafc;
            min-height: 100vh;
        }
        
        .tareas-header {
            text-align: center;
            margin-bottom: 30px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        .tareas-header h2 {
            color: #1f2937;
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .tareas-header p {
            color: #6b7280;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .filtros-rapidos {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .tab-button {
            padding: 12px 24px;
            border: 2px solid #e2e8f0;
            background: white;
            color: #6b7280;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.95rem;
            min-width: 180px;
        }
        
        .tab-button:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            transform: translateY(-1px);
        }
        
        .tab-button.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .tab-content {
            display: none;
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .tab-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .tab-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tab-count {
            background: #3b82f6;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .clientes-grid {
            display: grid;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .cliente-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .cliente-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-color: #3b82f6;
        }
        
        .cliente-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .cliente-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            font-weight: bold;
        }
        
        .cliente-info h3 {
            margin: 0 0 5px 0;
            color: #1f2937;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .cliente-meta {
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .cliente-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 0.8rem;
            color: #6b7280;
            font-weight: 500;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .detail-value {
            color: #1f2937;
            font-weight: 500;
        }
        
        .cliente-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            background: white;
            color: #374151;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
            min-width: 40px;
            text-align: center;
        }
        
        .pagination a:hover {
            background: #f1f5f9;
            border-color: #3b82f6;
            color: #3b82f6;
        }
        
        .pagination .current {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .pagination .disabled {
            color: #9ca3af;
            cursor: not-allowed;
            background: #f9fafb;
        }
        
        .no-clientes {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
            font-size: 1.1rem;
        }
        
        .no-clientes i {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
            color: #d1d5db;
        }
        
        .estado-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .estado-badge.nuevo {
            background: #dcfce7;
            color: #166534;
        }
        
        .estado-badge.gestionado {
            background: #dbeafe;
            color: #1e40af;
        }
        
        @media (max-width: 768px) {
            .tareas-container {
                padding: 15px;
            }
            
            .filtros-rapidos {
                flex-direction: column;
                align-items: center;
            }
            
            .tab-button {
                width: 100%;
                max-width: 300px;
            }
            
            .cliente-details {
                grid-template-columns: 1fr;
            }
            
            .cliente-actions {
                flex-direction: column;
            }
            
            .pagination {
                gap: 5px;
            }
            
            .pagination a, .pagination span {
                padding: 8px 12px;
                min-width: 35px;
            }
        }
    </style>
</head>
<body>
    <?php
    require_once 'shared_navbar.php';
    echo getNavbar('Mis Tareas', $_SESSION['user_rol'] ?? '');
    ?>
    
    <div class="tareas-container">
        <!-- Header Principal -->
        <div class="tareas-header">
            <h2>📊 Panel de Tareas del Asesor</h2>
            <p>Gestiona tus clientes asignados de manera organizada</p>
            
            <!-- Filtros Rápidos (Pestañas) -->
            <div class="filtros-rapidos">
                <button class="tab-button <?php echo $pestaña_activa === 'no_gestionados' ? 'active' : ''; ?>" 
                        onclick="cambiarTab('no_gestionados')">
                    📞 No Gestionados
                    <span class="tab-count"><?php echo $total_no_gestionados; ?></span>
                </button>
                <button class="tab-button <?php echo $pestaña_activa === 'gestionados' ? 'active' : ''; ?>" 
                        onclick="cambiarTab('gestionados')">
                    ✅ Gestionados
                    <span class="tab-count"><?php echo $total_gestionados; ?></span>
                </button>
            </div>
        </div>
        
        <!-- Pestaña: No Gestionados -->
        <div id="tab-no-gestionados" class="tab-content <?php echo $pestaña_activa === 'no_gestionados' ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    📞 Clientes No Gestionados
                    <span class="tab-count"><?php echo $total_no_gestionados; ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Clientes de primer contacto que requieren tu atención</p>
            </div>
            
            <?php if (!empty($clientes_no_gestionados_pagina)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientes_no_gestionados_pagina as $cliente): ?>
                        <div class="cliente-card">
                            <span class="estado-badge nuevo">Nuevo</span>
                            
                            <div class="cliente-header">
                                <div class="cliente-avatar">
                                    <?php echo strtoupper(substr($cliente['nombre'] ?? 'C', 0, 1)); ?>
                                </div>
                                <div class="cliente-info">
                                    <h3><?php echo htmlspecialchars($cliente['nombre'] ?? ''); ?></h3>
                                    <div class="cliente-meta">
                                        Cédula: <?php echo htmlspecialchars($cliente['cedula'] ?? ''); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="cliente-details">
                                <div class="detail-item">
                                    <span class="detail-label">Teléfono</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?></span>
                                </div>
                                <?php if (!empty($cliente['celular2'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Celular</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['celular2']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($cliente['ciudad'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Ciudad</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['ciudad']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="detail-item">
                                    <span class="detail-label">Asignado</span>
                                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($cliente['fecha_asignacion'] ?? 'now')); ?></span>
                                </div>
                            </div>
                            
                            <div class="cliente-actions">
                                <a href="index.php?action=gestionar_cliente&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-primary">
                                    📞 Gestionar Cliente
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Paginación para No Gestionados -->
                <?php if ($paginas_no_gestionados > 1): ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_tareas&tab=no_gestionados&pagina=<?php echo $pagina_actual - 1; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $paginas_no_gestionados; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_tareas&tab=no_gestionados&pagina=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $paginas_no_gestionados): ?>
                            <a href="?action=mis_tareas&tab=no_gestionados&pagina=<?php echo $pagina_actual + 1; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-check-circle"></i>
                    <p>🎉 ¡Excelente trabajo! No tienes clientes pendientes de gestión.</p>
                    <p>Todos tus clientes han sido contactados.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña: Gestionados -->
        <div id="tab-gestionados" class="tab-content <?php echo $pestaña_activa === 'gestionados' ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    ✅ Clientes Gestionados
                    <span class="tab-count"><?php echo $total_gestionados; ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Clientes que ya han sido contactados (contestaron o no)</p>
            </div>
            
            <?php if (!empty($clientes_gestionados_pagina)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientes_gestionados_pagina as $cliente): ?>
                        <div class="cliente-card">
                            <span class="estado-badge gestionado">Gestionado</span>
                            
                            <div class="cliente-header">
                                <div class="cliente-avatar">
                                    <?php echo strtoupper(substr($cliente['nombre'] ?? 'C', 0, 1)); ?>
                                </div>
                                <div class="cliente-info">
                                    <h3><?php echo htmlspecialchars($cliente['nombre'] ?? ''); ?></h3>
                                    <div class="cliente-meta">
                                        Cédula: <?php echo htmlspecialchars($cliente['cedula'] ?? ''); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="cliente-details">
                                <div class="detail-item">
                                    <span class="detail-label">Teléfono</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?></span>
                                </div>
                                <?php if (!empty($cliente['celular2'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Celular</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['celular2']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($cliente['ciudad'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Ciudad</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['ciudad']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="detail-item">
                                    <span class="detail-label">Última Gestión</span>
                                    <span class="detail-value">
                                        <?php echo $cliente['ultima_gestion'] ? date('d/m/Y H:i', strtotime($cliente['ultima_gestion'])) : 'N/A'; ?>
                                    </span>
                                </div>
                                <?php if (!empty($cliente['ultimo_resultado'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Resultado</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['ultimo_resultado']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="cliente-actions">
                                <a href="index.php?action=gestionar_cliente&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-primary">
                                    📞 Gestionar Nuevamente
                                </a>
                                <a href="index.php?action=ver_historial&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-secondary">
                                    📋 Ver Historial
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Paginación para Gestionados -->
                <?php if ($paginas_gestionados > 1): ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_tareas&tab=gestionados&pagina=<?php echo $pagina_actual - 1; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $paginas_gestionados; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_tareas&tab=gestionados&pagina=<?php echo $i; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $paginas_gestionados): ?>
                            <a href="?action=mis_tareas&tab=gestionados&pagina=<?php echo $pagina_actual + 1; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-users"></i>
                    <p>📞 No hay clientes gestionados aún.</p>
                    <p>Comienza contactando a tus clientes asignados.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function cambiarTab(tab) {
            // Ocultar todas las pestañas
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remover clase active de todos los botones
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            
            // Mostrar la pestaña seleccionada
            document.getElementById('tab-' + tab).classList.add('active');
            
            // Activar el botón correspondiente
            event.target.classList.add('active');
            
            // Redirigir a la pestaña seleccionada con paginación reset
            window.location.href = '?action=mis_tareas&tab=' + tab + '&pagina=1';
        }
        
        // Marcar la pestaña activa en la URL actual
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'no_gestionados';
            
            // Asegurar que la pestaña correcta esté activa
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById('tab-' + tab).classList.add('active');
            
            // Asegurar que el botón correcto esté activo
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            event.target.classList.add('active');
        });
    </script>
</body>
</html>
