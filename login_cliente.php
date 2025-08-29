<?php
/**
 * Login de clientes
 * Permite a los clientes acceder a su panel para administrar su negocio
 */
include 'header.php';
include 'includes/conexion.php';
include 'includes/auth.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';
    if (login_cliente($email, $contrasena, $conexion)) {
        header('Location: panel_cliente.php');
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos';
    }
}
?>
<main>
    <section class="login-cliente">
        <h1>Iniciar sesión en el panel de clientes</h1>
        <?php if ($error) { echo '<p style="color:red;">'.$error.'</p>'; } ?>
        <form id="form-login-cliente" method="post" action="">
            <label for="email">Correo electrónico:</label>
            <input type="email" id="email" name="email" required>
            <label for="contrasena">Contraseña:</label>
            <input type="password" id="contrasena" name="contrasena" required>
            <button type="submit">Iniciar sesión</button>
        </form>
    </section>
</main>
<?php include 'footer.php'; ?> 