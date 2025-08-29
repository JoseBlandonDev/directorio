<?php
/**
 * Página de detalle de negocio
 * Muestra toda la información del negocio, fotos, mapa, reseñas y formulario de contacto/reserva
 */
include 'header.php';
include 'includes/conexion.php';
$negocio_id = intval($_GET['id'] ?? 0);
$mensaje = $_GET['mensaje'] ?? '';
// Obtener datos del negocio
$sql = "SELECT n.*, c.nombre AS categoria, p.nombre AS plan, p.permite_reseñas, p.permite_mapa FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id LEFT JOIN planes p ON n.plan_id = p.id WHERE n.id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $negocio_id);
$stmt->execute();
$negocio = $stmt->get_result()->fetch_assoc();
if (!$negocio) {
    echo '<p>Negocio no encontrado.</p>';
    include 'footer.php';
    exit;
}
// Obtener fotos
$fotos = [];
$sql = "SELECT url FROM fotos_negocio WHERE negocio_id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $negocio_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $fotos[] = $row['url'];
}
// Obtener reseñas si el plan lo permite
$resenas = [];
$promedio = null;
if ($negocio['permite_reseñas']) {
    $sql = "SELECT calificacion, comentario, fecha FROM resenas WHERE negocio_id = ? ORDER BY fecha DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $negocio_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $resenas[] = $row;
    }
    // Calcular promedio
    $sql = "SELECT AVG(calificacion) AS promedio FROM resenas WHERE negocio_id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $negocio_id);
    $stmt->execute();
    $promedio = round($stmt->get_result()->fetch_assoc()['promedio'], 1);
}
?>
<main>
    <section class="detalle-negocio">
        <?php if ($mensaje) { echo '<p style="color:green;">'.htmlspecialchars($mensaje).'</p>'; } ?>
        <!-- Fotos del negocio (carrusel si hay varias) -->
        <div class="fotos-negocio" id="fotos-negocio">
            <?php if ($fotos): ?>
                <?php foreach ($fotos as $foto): ?>
                    <img src="<?php echo $foto; ?>" alt="Foto negocio">
                <?php endforeach; ?>
            <?php else: ?>
                <p>Sin fotos disponibles.</p>
            <?php endif; ?>
        </div>
        <!-- Información principal del negocio -->
        <div class="info-negocio" id="info-negocio">
            <h1><?php echo htmlspecialchars($negocio['nombre']); ?></h1>
            <span class="categoria"> <?php echo htmlspecialchars($negocio['categoria']); ?> </span>
            <p><?php echo nl2br(htmlspecialchars($negocio['descripcion'])); ?></p>
            <ul>
                <li><strong>Dirección:</strong> <?php echo htmlspecialchars($negocio['direccion']); ?></li>
                <li><strong>Teléfono:</strong> <?php echo htmlspecialchars($negocio['telefono']); ?></li>
                <li><strong>WhatsApp:</strong> <?php echo htmlspecialchars($negocio['whatsapp']); ?></li>
                <li><strong>Horario:</strong> <?php echo htmlspecialchars($negocio['horario']); ?></li>
                <li><strong>Email:</strong> <?php echo htmlspecialchars($negocio['email']); ?></li>
                <li><strong>Sitio web:</strong> <a href="<?php echo htmlspecialchars($negocio['sitio_web']); ?>" target="_blank">Visitar</a></li>
            </ul>
            <?php if ($negocio['direccion']): ?>
                <a href="https://www.google.com/maps/search/<?php echo urlencode($negocio['direccion']); ?>" target="_blank">Ver en Google Maps</a>
            <?php endif; ?>
        </div>
        <!-- Mapa de ubicación (si el plan lo permite) -->
        <?php if ($negocio['permite_mapa'] && $negocio['direccion']): ?>
        <div class="mapa-negocio" id="mapa-negocio">
            <iframe width="100%" height="250" style="border:0" loading="lazy" allowfullscreen
                src="https://www.google.com/maps?q=<?php echo urlencode($negocio['direccion']); ?>&output=embed"></iframe>
        </div>
        <?php endif; ?>
        <!-- Reseñas y calificación (si el plan lo permite) -->
        <?php if ($negocio['permite_reseñas']): ?>
        <div class="resenas-negocio" id="resenas-negocio">
            <h2>Reseñas</h2>
            <?php if ($promedio): ?>
                <div class="estrellas-calificacion">
                    <?php
                    $full = floor($promedio);
                    $half = ($promedio - $full) >= 0.5 ? 1 : 0;
                    for ($i=1; $i<=5; $i++) {
                        if ($i <= $full) echo '★';
                        elseif ($half && $i == $full+1) echo '☆';
                        else echo '☆';
                    }
                    ?>
                </div>
                <p>Calificación promedio: <strong><?php echo $promedio; ?> / 5</strong></p>
            <?php endif; ?>
            <!-- Formulario para dejar reseña -->
            <form method="post" action="agregar_resena.php">
                <input type="hidden" name="negocio_id" value="<?php echo $negocio_id; ?>">
                <label for="calificacion">Califica este negocio:</label>
                <select name="calificacion" id="calificacion" required>
                    <option value="">Selecciona</option>
                    <?php for ($i=1; $i<=5; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?> estrella<?php echo $i>1?'s':''; ?></option>
                    <?php endfor; ?>
                </select>
                <label for="comentario">Comentario (opcional):</label>
                <input type="text" name="comentario" id="comentario" maxlength="255">
                <button type="submit">Enviar reseña</button>
            </form>
            <!-- Listado de reseñas -->
            <?php if ($resenas): ?>
                <ul>
                    <?php foreach ($resenas as $resena): ?>
                        <li>
                            <strong><?php echo $resena['calificacion']; ?>★</strong> - <?php echo htmlspecialchars($resena['comentario']); ?> <em>(<?php echo $resena['fecha']; ?>)</em>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No hay reseñas aún.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <!-- Botón para reservar/contactar -->
        <div class="boton-contacto">
            <a href="reserva.php?id=<?php echo $negocio_id; ?>" class="btn-reservar">Reservar / Contactar</a>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?> 