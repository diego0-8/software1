<?php
// Archivo: views/usuario_form.php
// Vista para crear o editar un usuario.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php include 'views/shared_styles.php'; ?>
</head>
<body>
    <?php 
    include 'views/shared_navbar.php';
    echo getNavbar('Registrar usuario', $_SESSION['user_role'] ?? ''); 
    ?>
    
    <div class="container">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($page_title); ?></h1>
            <p class="page-description">Complete el formulario para crear o editar un usuario del sistema</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <strong>Éxito:</strong> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>Información del Usuario</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre Completo <span class="required">*</span></label>
                            <input type="text" id="nombre" name="nombre" 
                                   value="<?php echo htmlspecialchars($usuario['nombre_completo'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="cedula">Cédula <span class="required">*</span></label>
                            <input type="text" id="cedula" name="cedula" 
                                   value="<?php echo htmlspecialchars($usuario['cedula'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="usuario">Usuario <span class="required">*</span></label>
                            <input type="text" id="usuario" name="usuario" 
                                   value="<?php echo htmlspecialchars($usuario['usuario'] ?? ''); ?>" 
                                   required class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="contrasena">
                                <?php echo isset($usuario['id']) ? 'Nueva Contraseña' : 'Contraseña'; ?> 
                                <span class="required">*</span>
                            </label>
                            <input type="password" id="contrasena" name="contrasena" 
                                   <?php echo isset($usuario['id']) ? '' : 'required'; ?> 
                                   class="form-control">
                            <?php if (isset($usuario['id'])): ?>
                                <small class="form-help">Deja en blanco para mantener la contraseña actual</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="rol">Rol <span class="required">*</span></label>
                            <select id="rol" name="rol" required class="form-control">
                                <option value="">Selecciona un rol</option>
                                <option value="administrador" <?php echo ($usuario['rol'] ?? '') === 'administrador' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="coordinador" <?php echo ($usuario['rol'] ?? '') === 'coordinador' ? 'selected' : ''; ?>>Coordinador</option>
                                <option value="asesor" <?php echo ($usuario['rol'] ?? '') === 'asesor' ? 'selected' : ''; ?>>Asesor</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="estado">Estado <span class="required">*</span></label>
                            <select id="estado" name="estado" required class="form-control">
                                <option value="">Selecciona un estado</option>
                                <option value="Activo" <?php echo ($usuario['estado'] ?? '') === 'Activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="Inactivo" <?php echo ($usuario['estado'] ?? '') === 'Inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="index.php?action=list_usuarios" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> 
                            <?php echo isset($usuario['id']) ? 'Actualizar Usuario' : 'Crear Usuario'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Validación del formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const cedula = document.getElementById('cedula').value.trim();
            const usuario = document.getElementById('usuario').value.trim();
            const rol = document.getElementById('rol').value;
            const estado = document.getElementById('estado').value;
            
            if (!nombre || !cedula || !usuario || !rol || !estado) {
                e.preventDefault();
                alert('Por favor, complete todos los campos obligatorios.');
                return false;
            }
            
            // Validar cédula (solo números)
            if (!/^\d+$/.test(cedula)) {
                e.preventDefault();
                alert('La cédula debe contener solo números.');
                return false;
            }
            
            // Validar usuario (solo letras, números y guiones bajos)
            if (!/^[a-zA-Z0-9_]+$/.test(usuario)) {
                e.preventDefault();
                alert('El usuario solo puede contener letras, números y guiones bajos.');
                return false;
            }
        });
    </script>
</body>
</html>
