<?php
// Archivo: views/asesor_clientes_list.php
// Vista rediseñada para que el asesor vea la lista de sus clientes asignados
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php require_once 'shared_styles.php'; ?>
    <style>
        .clientes-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f8fafc;
            min-height: 100vh;
        }
        
        .clientes-header {
            text-align: center;
            margin-bottom: 30px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        .clientes-header h2 {
            color: #1f2937;
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .clientes-header p {
            color: #6b7280;
            font-size: 1.1rem;
            margin: 0;
        }
        
        .search-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-input-group {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 45px 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 25px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }
        
        .btn-search {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        .btn-search:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }
        
        .btn-clear {
            background: #6b7280;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        
        .btn-clear:hover {
            background: #4b5563;
            transform: translateY(-1px);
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
            min-width: 160px;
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
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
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
        
        .estado-badge.venta {
            background: #fef3c7;
            color: #92400e;
        }
        
        .search-results-info {
            background: #eff6ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .search-results-info i {
            color: #0369a1;
            margin-right: 8px;
        }
        
        @media (max-width: 768px) {
            .clientes-container {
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
            
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-input-group {
                min-width: auto;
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
    echo getNavbar('Mis Clientes', $_SESSION['user_rol'] ?? '');
    ?>
    
    <div class="clientes-container">
        <!-- Header Principal -->
        <div class="clientes-header">
            <h2>👥 Mis Clientes Asignados</h2>
            <p>Gestiona tu portafolio de clientes de manera organizada</p>
        </div>
        
        <!-- Sección de Búsqueda -->
        <div class="search-section">
            <form method="GET" action="index.php" class="search-form">
                <input type="hidden" name="action" value="mis_clientes">
                <div class="search-input-group">
                    <input type="text" 
                           name="buscar" 
                           placeholder="Buscar cliente por cédula..." 
                           value="<?php echo htmlspecialchars($_GET['buscar'] ?? ''); ?>"
                           class="search-input">
                    <i class="fas fa-search search-icon"></i>
                </div>
                <button type="submit" class="btn btn-search">
                    <i class="fas fa-search"></i> Buscar
                </button>
                <?php if (!empty($_GET['buscar'])): ?>
                    <a href="index.php?action=mis_clientes" class="btn btn-clear">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                <?php endif; ?>
            </form>
            
            <!-- Filtros Rápidos (Pestañas) -->
            <div class="filtros-rapidos">
                <button class="tab-button <?php echo (!isset($_GET['filter']) || $_GET['filter'] === 'todos') ? 'active' : ''; ?>" 
                        onclick="cambiarTab('todos')">
                    📋 Todos
                    <span class="tab-count"><?php echo count($clientesAsignados); ?></span>
                </button>
                <button class="tab-button <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'pendientes') ? 'active' : ''; ?>" 
                        onclick="cambiarTab('pendientes')">
                    ⏰ Pendientes
                    <span class="tab-count"><?php echo $clientesPendientes; ?></span>
                </button>
                <button class="tab-button <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'gestionados') ? 'active' : ''; ?>" 
                        onclick="cambiarTab('gestionados')">
                    📞 Gestionados
                    <span class="tab-count"><?php echo $clientesConGestiones; ?></span>
                </button>
                <button class="tab-button <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'ventas') ? 'active' : ''; ?>" 
                        onclick="cambiarTab('ventas')">
                    💰 Con Ventas
                    <span class="tab-count"><?php echo $clientesGestionados; ?></span>
                </button>
            </div>
        </div>
        
        <!-- Mensaje de búsqueda -->
        <?php if (!empty($_GET['buscar'])): ?>
            <div class="search-results-info">
                <i class="fas fa-search"></i>
                <strong>Búsqueda activa:</strong> Mostrando clientes con cédula que contenga "<?php echo htmlspecialchars($_GET['buscar']); ?>"
                <span class="search-results-count">(<?php echo count($clientesAsignados); ?> resultado<?php echo count($clientesAsignados) !== 1 ? 's' : ''; ?>)</span>
            </div>
        <?php endif; ?>
        
        <!-- Pestaña: Todos los Clientes -->
        <div id="tab-todos" class="tab-content <?php echo (!isset($_GET['filter']) || $_GET['filter'] === 'todos') ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    📋 Todos Mis Clientes
                    <span class="tab-count"><?php echo count($clientesAsignados); ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Vista completa de tu portafolio de clientes</p>
            </div>
            
            <?php if (!empty($clientesAsignados)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientesAsignados as $cliente): ?>
                        <div class="cliente-card">
                            <span class="estado-badge <?php echo ($cliente['total_gestiones'] > 0) ? 'gestionado' : 'nuevo'; ?>">
                                <?php echo ($cliente['total_gestiones'] > 0) ? 'Gestionado' : 'Nuevo'; ?>
                            </span>
                            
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
                                    <span class="detail-label">Estado</span>
                                    <span class="detail-value">
                                        <?php if ($cliente['total_gestiones'] > 0): ?>
                                            <?php echo $cliente['total_gestiones']; ?> gestión(es)
                                        <?php else: ?>
                                            Sin gestionar
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="cliente-actions">
                                <a href="index.php?action=gestionar_cliente&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-primary">
                                    📞 Gestionar
                                </a>
                                <a href="index.php?action=ver_historial&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-secondary">
                                    📋 Historial
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Paginación para la pestaña "Todos" -->
                <?php if ($total_paginas > 1): ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_clientes&filter=todos&pagina=<?php echo $pagina_actual - 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_clientes&filter=todos&pagina=<?php echo $i; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $total_paginas): ?>
                            <a href="?action=mis_clientes&filter=todos&pagina=<?php echo $pagina_actual + 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-users"></i>
                    <p>📞 No tienes clientes asignados aún.</p>
                    <p>Contacta a tu coordinador para que te asigne clientes.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña: Clientes Pendientes -->
        <div id="tab-pendientes" class="tab-content <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'pendientes') ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    ⏰ Clientes Pendientes
                    <span class="tab-count"><?php echo $clientesPendientes; ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Clientes que requieren tu primera gestión</p>
            </div>
            
            <?php 
            $clientesPendientesList = array_filter($clientesAsignados, function($cliente) {
                return $cliente['total_gestiones'] == 0;
            });
            ?>
            
            <?php if (!empty($clientesPendientesList)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientesPendientesList as $cliente): ?>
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
                
                <!-- Paginación para la pestaña "Pendientes" -->
                <?php 
                $total_pendientes = count($clientes_pendientes);
                $paginas_pendientes = ceil($total_pendientes / 10);
                if ($paginas_pendientes > 1): 
                ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_clientes&filter=pendientes&pagina=<?php echo $pagina_actual - 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $paginas_pendientes; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_clientes&filter=pendientes&pagina=<?php echo $i; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $paginas_pendientes): ?>
                            <a href="?action=mis_clientes&filter=pendientes&pagina=<?php echo $pagina_actual + 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-check-circle"></i>
                    <p>🎉 ¡Excelente trabajo! No tienes clientes pendientes.</p>
                    <p>Todos tus clientes han sido contactados.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña: Clientes Gestionados -->
        <div id="tab-gestionados" class="tab-content <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'gestionados') ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    📞 Clientes Gestionados
                    <span class="tab-count"><?php echo $clientesConGestiones; ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Clientes que ya han sido contactados</p>
            </div>
            
            <?php 
            $clientesGestionadosList = array_filter($clientesAsignados, function($cliente) {
                return $cliente['total_gestiones'] > 0;
            });
            ?>
            
            <?php if (!empty($clientesGestionadosList)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientesGestionadosList as $cliente): ?>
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
                                <div class="detail-item">
                                    <span class="detail-label">Gestiones</span>
                                    <span class="detail-value"><?php echo $cliente['total_gestiones']; ?> contacto(s)</span>
                                </div>
                                <?php if (!empty($cliente['ultima_gestion'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Última Gestión</span>
                                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($cliente['ultima_gestion'])); ?></span>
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
                
                <!-- Paginación para la pestaña "Gestionados" -->
                <?php 
                $total_gestionados = count($clientes_gestionados);
                $paginas_gestionados = ceil($total_gestionados / 10);
                if ($paginas_gestionados > 1): 
                ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_clientes&filter=gestionados&pagina=<?php echo $pagina_actual - 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $paginas_gestionados; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_clientes&filter=gestionados&pagina=<?php echo $i; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $paginas_gestionados): ?>
                            <a href="?action=mis_clientes&filter=gestionados&pagina=<?php echo $pagina_actual + 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-phone"></i>
                    <p>📞 No hay clientes gestionados aún.</p>
                    <p>Comienza contactando a tus clientes pendientes.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña: Clientes con Ventas -->
        <div id="tab-ventas" class="tab-content <?php echo (isset($_GET['filter']) && $_GET['filter'] === 'ventas') ? 'active' : ''; ?>">
            <div class="tab-header">
                <div class="tab-title">
                    💰 Clientes con Ventas
                    <span class="tab-count"><?php echo $clientesGestionados; ?></span>
                </div>
                <p style="color: #6b7280; margin: 0;">Clientes que han generado ventas</p>
            </div>
            
            <?php 
            $clientesConVentasList = array_filter($clientesAsignados, function($cliente) {
                return !empty($cliente['ultimo_resultado']) && 
                       in_array($cliente['ultimo_resultado'], ['Venta Exitosa', 'Venta en Frío', 'Venta con Seguimiento', 'Venta Cruzada']);
            });
            ?>
            
            <?php if (!empty($clientesConVentasList)): ?>
                <div class="clientes-grid">
                    <?php foreach ($clientesConVentasList as $cliente): ?>
                        <div class="cliente-card">
                            <span class="estado-badge venta">Venta</span>
                            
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
                                <div class="detail-item">
                                    <span class="detail-label">Resultado</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($cliente['ultimo_resultado']); ?></span>
                                </div>
                                <?php if (!empty($cliente['monto_venta'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Monto</span>
                                    <span class="detail-value">$<?php echo number_format($cliente['monto_venta'], 0, ',', '.'); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($cliente['fecha_venta'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Fecha Venta</span>
                                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($cliente['fecha_venta'])); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="cliente-actions">
                                <a href="index.php?action=ver_historial&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-success">
                                    📋 Ver Detalles
                                </a>
                                <a href="index.php?action=gestionar_cliente&id=<?php echo $cliente['id']; ?>" 
                                   class="btn btn-primary">
                                    📞 Seguir Gestionando
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Paginación para la pestaña "Con Ventas" -->
                <?php 
                $total_ventas = count($clientes_con_ventas);
                $paginas_ventas = ceil($total_ventas / 10);
                if ($paginas_ventas > 1): 
                ?>
                    <div class="pagination">
                        <?php if ($pagina_actual > 1): ?>
                            <a href="?action=mis_clientes&filter=ventas&pagina=<?php echo $pagina_actual - 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                ← Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $paginas_ventas; $i++): ?>
                            <?php if ($i == $pagina_actual): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?action=mis_clientes&filter=ventas&pagina=<?php echo $i; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagina_actual < $paginas_ventas): ?>
                            <a href="?action=mis_clientes&filter=ventas&pagina=<?php echo $pagina_actual + 1; ?><?php echo !empty($_GET['buscar']) ? '&buscar=' . urlencode($_GET['buscar']) : ''; ?>">
                                Siguiente →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-clientes">
                    <i class="fas fa-chart-line"></i>
                    <p>💰 No hay clientes con ventas aún.</p>
                    <p>Continúa gestionando para lograr tus primeras ventas.</p>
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
            
            // Redirigir a la pestaña seleccionada
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('filter', tab);
            urlParams.set('action', 'mis_clientes');
            window.location.href = 'index.php?' + urlParams.toString();
        }
        
        // Marcar la pestaña activa en la URL actual
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const filter = urlParams.get('filter') || 'todos';
            
            // Asegurar que la pestaña correcta esté activa
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById('tab-' + filter).classList.add('active');
            
            // Asegurar que el botón correcto esté activo
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            // Encontrar el botón correcto por el texto
            const buttonText = button.textContent.toLowerCase();
            if (buttonText.includes(filter.toLowerCase())) {
                button.classList.add('active');
            }
        });
    </script>
</body>
</html>
