<?php
/**
 * Estadísticas del directorio
 * Muestra estadísticas como total de negocios, negocios por categoría, etc.
 */
include '../includes/auth.php';
if (!es_admin()) {
    header('Location: login_admin.php');
    exit;
}
include '../includes/conexion.php';
include '../header.php';

// Total de negocios
$sql = "SELECT COUNT(*) AS total FROM negocios";
$total_negocios = $conexion->query($sql)->fetch_assoc()['total'];

// Negocios por categoría
$negocios_categoria = [];
$sql = "SELECT c.nombre, COUNT(n.id) AS cantidad FROM categorias c LEFT JOIN negocios n ON n.categoria_id = c.id GROUP BY c.id";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $negocios_categoria[] = $row;
    }
}

// Total de usuarios/clientes
$sql = "SELECT COUNT(*) AS total FROM usuarios WHERE es_admin = 0";
$total_usuarios = $conexion->query($sql)->fetch_assoc()['total'];

// Total de reservas/contactos
$sql = "SELECT COUNT(*) AS total FROM reservas";
$total_reservas = $conexion->query($sql)->fetch_assoc()['total'];
?>
<main>
    <section class="estadisticas-admin">
        <h1>Estadísticas del directorio</h1>
        
        <!-- Botón Volver -->
        <div style="text-align: left; margin-bottom: 20px;">
            <a href="panel_admin.php" class="btn-volver-panel">
                ← Volver al panel
            </a>
        </div>
        
        <div class="datos-estadisticas" id="datos-estadisticas">
            <ul>
                <li><strong>Total de negocios:</strong> <?php echo $total_negocios; ?></li>
                <li><strong>Total de usuarios/clientes:</strong> <?php echo $total_usuarios; ?></li>
                <li><strong>Total de reservas/contactos:</strong> <?php echo $total_reservas; ?></li>
            </ul>
            <h2>Negocios por categoría</h2>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Cantidad de negocios</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($negocios_categoria as $cat): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cat['nombre']); ?></td>
                            <td><?php echo $cat['cantidad']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main> 