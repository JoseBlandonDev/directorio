<?php
/**
 * Formulario de reserva/contacto
 * Permite a los usuarios enviar una solicitud de reserva o contacto para un negocio
 */
include 'header.php';
include 'includes/conexion.php';

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $negocio_id = intval($_POST['negocio_id'] ?? 0);
    $nombre = $_POST['nombre'] ?? '';
    $email = $_POST['email'] ?? '';
    $msg = $_POST['mensaje'] ?? '';
    if ($negocio_id && $nombre && $email && $msg) {
        $sql = "INSERT INTO reservas (negocio_id, nombre, email, mensaje) VALUES (?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('isss', $negocio_id, $nombre, $email, $msg);
        if ($stmt->execute()) {
            $mensaje = '¡Mensaje enviado correctamente!';
        } else {
            $mensaje = 'Error al enviar el mensaje: ' . $stmt->error;
        }
    } else {
        $mensaje = 'Todos los campos son obligatorios.';
    }
}
?>
<main>
    <section class="formulario-reserva">
        <h1>Reservar o contactar negocio</h1>
        <?php if ($mensaje) { echo '<p style=\"color:green;\">'.$mensaje.'</p>'; } ?>
        <form id="form-reserva" method="post" action="">
            <input type="hidden" name="negocio_id" value="<?php echo isset($_GET['id']) ? $_GET['id'] : ''; ?>">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required>
            <label for="email">Correo electrónico:</label>
            <input type="email" id="email" name="email" required>
            <label for="mensaje">Mensaje:</label>
            <textarea id="mensaje" name="mensaje" required></textarea>
            <button type="submit">Enviar</button>
        </form>
    </section>
</main>
<?php include 'footer.php'; ?> 