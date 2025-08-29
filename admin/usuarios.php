<?php
/**
 * Gestión de usuarios/clientes
 * Permite al admin crear usuarios con plan específico y borrar usuarios
 */
include '../includes/auth.php';
if (!es_admin()) {
    header('Location: login_admin.php');
    exit;
}
include '../includes/conexion.php';
include '../header.php';

// Mensaje de éxito o error
$mensaje = '';

// Borrar usuario
if (isset($_GET['borrar'])) {
    $id_borrar = intval($_GET['borrar']);
    $sql = "DELETE FROM usuarios WHERE id = ? AND es_admin = 0";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_borrar);
    if ($stmt->execute()) {
        $mensaje = 'Usuario borrado correctamente.';
    } else {
        $mensaje = 'Error al borrar usuario: ' . $stmt->error;
    }
}

// Crear nuevo usuario con plan
if (isset($_POST['crear_usuario'])) {
    $nombre = $_POST['nombre'] ?? '';
    $email = $_POST['email'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    $plan_id = intval($_POST['plan_id'] ?? 0);
    
    if ($nombre && $email && $contrasena && $plan_id) {
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios (nombre, email, contrasena, es_admin, plan_id) VALUES (?, ?, ?, 0, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('sssi', $nombre, $email, $hash, $plan_id);
        if ($stmt->execute()) {
            $mensaje = 'Usuario creado correctamente con su plan.';
        } else {
            $mensaje = 'Error al crear usuario: ' . $stmt->error;
        }
    } else {
        $mensaje = 'Todos los campos son obligatorios.';
    }
}

// Obtener planes disponibles
$planes = [];
$sql = "SELECT id, nombre, precio FROM planes ORDER BY precio ASC";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $planes[] = $row;
    }
}

// Obtener lista de usuarios (no admin) con su plan
$usuarios = [];
$sql = "SELECT u.id, u.nombre, u.email, p.nombre AS plan FROM usuarios u LEFT JOIN planes p ON u.plan_id = p.id WHERE u.es_admin = 0 ORDER BY u.id DESC";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $usuarios[] = $row;
    }
}
?>
<main>
    <section class="gestion-usuarios">
        <h1>Gestión de usuarios</h1>
        
        <!-- Botón Volver -->
        <div style="text-align: left; margin-bottom: 20px;">
            <a href="panel_admin.php" class="btn-volver-panel">
                ← Volver al panel
            </a>
        </div>
        
        <?php if (isset($mensaje) && $mensaje) { echo '<p style="color:green;">'.$mensaje.'</p>'; } ?>
        
        <!-- Formulario para crear nuevo usuario -->
        <div class="form-nuevo-usuario">
            <h2>Crear nuevo usuario</h2>
            <form id="form-nuevo-usuario" method="post" action="">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" required>
                
                <label for="email">Correo electrónico:</label>
                <input type="email" id="email" name="email" required>
                
                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required>
                
                <label for="plan_id">Plan del usuario:</label>
                <select id="plan_id" name="plan_id" required>
                    <option value="">Selecciona un plan</option>
                    <?php foreach ($planes as $plan): ?>
                        <option value="<?php echo $plan['id']; ?>">
                            <?php echo htmlspecialchars($plan['nombre']); ?> - $<?php echo number_format($plan['precio']); ?> COP
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" name="crear_usuario">Crear usuario</button>
            </form>
        </div>

        <!-- Tabla de usuarios existentes -->
        <div class="tabla-usuarios" id="tabla-usuarios">
            <h2>Usuarios existentes</h2>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Plan</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?php echo $usuario['id']; ?></td>
                            <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['plan']); ?></td>
                            <td>
                                <a href="?borrar=<?php echo $usuario['id']; ?>" onclick="return confirm('¿Seguro que deseas borrar este usuario?');" style="color:#c00;">Borrar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main> 