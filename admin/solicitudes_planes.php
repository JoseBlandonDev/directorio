<?php
/**
 * Gestión de solicitudes de planes
 * Permite al admin ver y gestionar las solicitudes de información sobre planes
 */
include '../includes/auth.php';
if (!es_admin()) {
    header('Location: login_admin.php');
    exit;
}
include '../includes/conexion.php';
include '../header.php';

// Marcar mensaje como leído
if (isset($_GET['marcar_leido'])) {
    $id_mensaje = intval($_GET['marcar_leido']);
    $sql = "UPDATE mensajes SET leido = 1 WHERE id = ? AND tipo = 'solicitud_plan'";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_mensaje);
    $stmt->execute();
}

// Borrar mensaje
if (isset($_GET['borrar'])) {
    $id_borrar = intval($_GET['borrar']);
    $sql = "DELETE FROM mensajes WHERE id = ? AND tipo = 'solicitud_plan'";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_borrar);
    if ($stmt->execute()) {
        $mensaje = 'Solicitud borrada correctamente.';
    } else {
        $mensaje = 'Error al borrar la solicitud: ' . $stmt->error;
    }
}

// Obtener solicitudes de planes
$solicitudes = [];
$sql = "SELECT id, nombre, email, telefono, plan_interes, nombre_negocio, mensaje, leido, fecha FROM mensajes WHERE tipo = 'solicitud_plan' ORDER BY fecha DESC";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $solicitudes[] = $row;
    }
}

$total_solicitudes = count($solicitudes);
$solicitudes_no_leidas = array_filter($solicitudes, function($s) { return !$s['leido']; });
$total_no_leidas = count($solicitudes_no_leidas);
?>
<main>
    <section class="gestion-solicitudes">
        <h1>Gestión de solicitudes de planes</h1>
        
        <!-- Botón Volver -->
        <div style="text-align: left; margin-bottom: 20px;">
            <a href="panel_admin.php" class="btn-volver-panel">
                ← Volver al panel
            </a>
        </div>
        
        <?php if (isset($mensaje) && $mensaje) { echo '<p style="color:green;">'.$mensaje.'</p>'; } ?>
        
        <!-- Estadísticas rápidas -->
        <div class="stats-negocios">
            <div class="stat-card">
                <h3>Total de solicitudes</h3>
                <p class="stat-number"><?php echo $total_solicitudes; ?></p>
            </div>
            <div class="stat-card">
                <h3>Solicitudes no leídas</h3>
                <p class="stat-number"><?php echo $total_no_leidas; ?></p>
            </div>
        </div>

        <!-- Lista de solicitudes -->
        <div class="tabla-solicitudes" id="tabla-solicitudes">
            <h2>Solicitudes de información sobre planes (<?php echo $total_solicitudes; ?>)</h2>
            
            <?php if (empty($solicitudes)): ?>
                <div class="no-solicitudes" style="text-align: center; padding: 40px; background: linear-gradient(135deg, #fff 0%, #f8f6f3 100%); border-radius: 16px; color: #6c757d; font-style: italic; box-shadow: 0 4px 16px rgba(0,0,0,0.05); border: 1px solid rgba(180,140,90,0.1);">
                    <p>📝 No hay solicitudes de planes aún.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table border="1" cellpadding="5">
                        <thead>
                            <tr>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Solicitante</th>
                                <th>Plan de interés</th>
                                <th>Negocio</th>
                                <th>Contacto</th>
                                <th>Mensaje</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($solicitudes as $solicitud): ?>
                                <tr class="<?php echo !$solicitud['leido'] ? 'solicitud-no-leida' : ''; ?>" style="<?php echo !$solicitud['leido'] ? 'background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%) !important; border-left: 4px solid #ffc107;' : ''; ?>">
                                    <td class="estado-solicitud" style="text-align: center;">
                                        <?php if (!$solicitud['leido']): ?>
                                            <span style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">NUEVA</span>
                                        <?php else: ?>
                                            <span style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">LEÍDA</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fecha-solicitud" style="text-align: center; font-size: 0.9em; color: #6c757d;">
                                        <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha'])); ?>
                                    </td>
                                    <td class="solicitante-info">
                                        <div style="font-weight: bold; color: #5a4a2e; font-size: 1.1em;"><?php echo htmlspecialchars($solicitud['nombre']); ?></div>
                                        <div style="color: #6c757d; font-size: 0.9em;">✉️ <?php echo htmlspecialchars($solicitud['email']); ?></div>
                                    </td>
                                    <td class="plan-interes" style="text-align: center;">
                                        <span style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">
                                            <?php echo htmlspecialchars($solicitud['plan_interes']); ?>
                                        </span>
                                    </td>
                                    <td class="nombre-negocio" style="text-align: center; color: #495057; font-weight: 600;">
                                        <?php echo htmlspecialchars($solicitud['nombre_negocio'] ?: 'No especificado'); ?>
                                    </td>
                                    <td class="contacto-solicitante" style="font-size: 0.9em; color: #495057;">
                                        <?php if ($solicitud['telefono']): ?>
                                            <div>📞 <?php echo htmlspecialchars($solicitud['telefono']); ?></div>
                                        <?php else: ?>
                                            <div style="color: #6c757d; font-style: italic;">Sin teléfono</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="mensaje-solicitud" style="max-width: 200px; color: #495057; font-size: 0.9em;">
                                        <div style="word-wrap: break-word; overflow: hidden;">
                                            <?php 
                                            $mensaje_corto = mb_strimwidth($solicitud['mensaje'], 0, 80, '...');
                                            echo htmlspecialchars($mensaje_corto); 
                                            ?>
                                        </div>
                                        <?php if (strlen($solicitud['mensaje']) > 80): ?>
                                            <button onclick="verMensajeCompleto(<?php echo $solicitud['id']; ?>, '<?php echo htmlspecialchars(addslashes($solicitud['mensaje'])); ?>', '<?php echo htmlspecialchars(addslashes($solicitud['nombre'])); ?>')" 
                                                    style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: #fff; border: none; padding: 4px 8px; border-radius: 6px; font-size: 0.8em; font-weight: 600; cursor: pointer; margin-top: 5px; transition: all 0.3s ease;">
                                                👁️ Ver completo
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                    <td class="acciones-solicitud" style="text-align: center;">
                                        <?php if (!$solicitud['leido']): ?>
                                            <a href="?marcar_leido=<?php echo $solicitud['id']; ?>" 
                                               style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #fff !important; text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 0.85em; font-weight: 600; transition: all 0.3s ease; display: inline-block; margin-bottom: 5px;">
                                                ✅ Marcar leída
                                            </a>
                                        <?php endif; ?>
                                        <a href="?borrar=<?php echo $solicitud['id']; ?>" 
                                           onclick="return confirm('¿Seguro que deseas borrar esta solicitud?');" 
                                           style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: #fff !important; text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 0.85em; font-weight: 600; transition: all 0.3s ease; display: inline-block;">
                                            🗑️ Borrar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<!-- Modal para mostrar mensaje completo -->
<div id="modal-mensaje" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.8);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:linear-gradient(135deg, #fff 0%, #f8f6f3 100%);padding:25px;border-radius:16px;max-width:500px;width:90%;margin:20px auto;position:relative;box-shadow:0 20px 60px rgba(0,0,0,0.3);border:1px solid rgba(180,140,90,0.1);max-height:70vh;overflow:hidden;display:flex;flex-direction:column;">
        <button onclick="cerrarModal()" style="position:absolute;top:8px;right:8px;font-size:1.3em;background:none;border:none;color:#5a4a2e;cursor:pointer;z-index:10;">&times;</button>
        <h2 id="modal-titulo" style="color:#5a4a2e;margin:0 0 15px 0;text-align:center;font-size:1.3em;padding-right:20px;">Mensaje completo</h2>
        <div id="modal-contenido" style="color:#495057;line-height:1.5;white-space:pre-wrap;word-wrap:break-word;word-break:break-all;background:#f8f6f3;padding:15px;border-radius:8px;border:1px solid rgba(180,140,90,0.1);flex:1;overflow-y:auto;font-size:0.9em;max-height:300px;font-family:monospace;"></div>
        <div style="text-align:center;margin-top:15px;padding-top:10px;border-top:1px solid rgba(180,140,90,0.1);">
            <button onclick="cerrarModal()" style="background:linear-gradient(135deg, #6c757d 0%, #495057 100%);color:#fff;border:none;padding:8px 20px;border-radius:8px;font-weight:600;cursor:pointer;transition:all 0.3s ease;font-size:0.9em;">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
function verMensajeCompleto(id, mensaje, nombre) {
    document.getElementById('modal-titulo').textContent = 'Mensaje de: ' + nombre;
    document.getElementById('modal-contenido').textContent = mensaje;
    document.getElementById('modal-mensaje').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modal-mensaje').style.display = 'none';
}

// Cerrar modal con escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModal();
    }
});

// Cerrar modal haciendo clic fuera
document.getElementById('modal-mensaje').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});
</script>

<?php include '../footer.php'; ?>
