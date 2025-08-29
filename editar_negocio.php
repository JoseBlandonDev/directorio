<?php
/**
 * Editar negocio
 * Permite a los clientes editar la información de su negocio según su plan y gestionar fotos
 */
include 'header.php';
include 'includes/auth.php';
include 'includes/conexion.php';
if (!es_cliente()) {
    header('Location: login_cliente.php');
    exit;
}
$cliente_id = $_SESSION['cliente_id'];
$negocio_id = intval($_GET['id'] ?? 0);
// Verificar que el negocio pertenece al cliente
$sql = "SELECT * FROM negocios WHERE id = ? AND usuario_id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('ii', $negocio_id, $cliente_id);
$stmt->execute();
$resultado = $stmt->get_result();
$negocio = $resultado->fetch_assoc();
if (!$negocio) {
    echo '<p>No tienes permiso para editar este negocio.</p>';
    include 'footer.php';
    exit;
}
// Obtener plan del negocio
$plan_id = $negocio['plan_id'];
$sql = "SELECT * FROM planes WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $plan_id);
$stmt->execute();
$plan = $stmt->get_result()->fetch_assoc();
$fotos_max = $plan['fotos_max'];

$mensaje = '';
// Subir nueva foto
if (isset($_POST['subir_foto']) && isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
    // Validar cantidad de fotos
    $sql = "SELECT COUNT(*) AS total FROM fotos_negocio WHERE negocio_id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $negocio_id);
    $stmt->execute();
    $total_fotos = $stmt->get_result()->fetch_assoc()['total'];
    if ($total_fotos < $fotos_max) {
        $nombre_archivo = uniqid('foto_') . '_' . basename($_FILES['foto']['name']);
        $ruta = 'img/' . $nombre_archivo;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta)) {
            $sql = "INSERT INTO fotos_negocio (negocio_id, url) VALUES (?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param('is', $negocio_id, $ruta);
            if ($stmt->execute()) {
                $mensaje = 'Foto subida correctamente.';
            } else {
                $mensaje = 'Error al guardar la foto en la base de datos.';
            }
        } else {
            $mensaje = 'Error al subir la foto.';
        }
    } else {
        $mensaje = 'Has alcanzado el máximo de fotos permitido por tu plan.';
    }
}
// Borrar foto
if (isset($_GET['borrar_foto'])) {
    $foto_id = intval($_GET['borrar_foto']);
    $sql = "SELECT url FROM fotos_negocio WHERE id = ? AND negocio_id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $foto_id, $negocio_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $ruta = $row['url'];
        if (file_exists($ruta)) unlink($ruta);
        $sql = "DELETE FROM fotos_negocio WHERE id = ? AND negocio_id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ii', $foto_id, $negocio_id);
        $stmt->execute();
        $mensaje = 'Foto borrada correctamente.';
    }
}
// Obtener fotos actuales
$fotos = [];
$sql = "SELECT id, url FROM fotos_negocio WHERE negocio_id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $negocio_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $fotos[] = $row;
}
// Edición de datos del negocio (igual que antes)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['subir_foto'])) {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $whatsapp = $_POST['whatsapp'] ?? '';
    $horario = $_POST['horario'] ?? '';
    $email = $_POST['email'] ?? '';
    $sitio_web = $_POST['sitio_web'] ?? '';
    $sql = "UPDATE negocios SET nombre=?, descripcion=?, direccion=?, telefono=?, whatsapp=?, horario=?, email=?, sitio_web=? WHERE id=? AND usuario_id=?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ssssssssii', $nombre, $descripcion, $direccion, $telefono, $whatsapp, $horario, $email, $sitio_web, $negocio_id, $cliente_id);
    if ($stmt->execute()) {
        $mensaje = 'Negocio actualizado correctamente.';
        // Recargar datos
        $sql = "SELECT * FROM negocios WHERE id = ? AND usuario_id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ii', $negocio_id, $cliente_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $negocio = $resultado->fetch_assoc();
    } else {
        $mensaje = 'Error al actualizar: ' . $stmt->error;
    }
}
?>
<main>
    <section class="editar-negocio">
        <h1>Editar negocio</h1>
        <?php if ($mensaje) { echo '<p style=\"color:green;\">'.$mensaje.'</p>'; } ?>
        <form method="post" action="">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($negocio['nombre']); ?>" required>
            <label for="descripcion">Descripción:</label>
            <textarea id="descripcion" name="descripcion" required><?php echo htmlspecialchars($negocio['descripcion']); ?></textarea>
            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($negocio['direccion']); ?>">
            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($negocio['telefono']); ?>">
            <label for="whatsapp">WhatsApp:</label>
            <input type="text" id="whatsapp" name="whatsapp" value="<?php echo htmlspecialchars($negocio['whatsapp']); ?>">
            <label for="horario">Horario:</label>
            <input type="text" id="horario" name="horario" value="<?php echo htmlspecialchars($negocio['horario']); ?>">
            <label for="email">Correo electrónico:</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($negocio['email']); ?>">
            <label for="sitio_web">Sitio web:</label>
            <input type="text" id="sitio_web" name="sitio_web" value="<?php echo htmlspecialchars($negocio['sitio_web']); ?>">
            <button type="submit">Guardar cambios</button>
        </form>
        <p><strong>Plan actual:</strong> <?php echo htmlspecialchars($plan['nombre']); ?> (Máx. <?php echo $fotos_max; ?> fotos)</p>
        <!-- Gestión de fotos -->
        <h2>Fotos del negocio</h2>
        <div class="fotos-negocio">
            <?php foreach ($fotos as $foto): ?>
                <div style="display:inline-block;margin:10px;text-align:center;">
                    <img src="<?php echo $foto['url']; ?>" alt="Foto negocio" style="max-width:120px;max-height:120px;display:block;">
                    <a href="?id=<?php echo $negocio_id; ?>&borrar_foto=<?php echo $foto['id']; ?>" onclick="return confirm('¿Borrar esta foto?');">Borrar</a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($fotos) < $fotos_max): ?>
        <form method="post" enctype="multipart/form-data" style="margin-top:20px;">
            <input type="file" name="foto" accept="image/*" required>
            <button type="submit" name="subir_foto">Subir foto</button>
        </form>
        <?php endif; ?>
    </section>
</main>
<?php include 'footer.php'; ?> 