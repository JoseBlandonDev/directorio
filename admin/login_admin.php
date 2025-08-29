<?php
/**
 * Login de administrador
 * Permite al dueño acceder al panel de administración
 */
include '../includes/auth.php';
include '../header.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contrasena = $_POST['contrasena'] ?? '';
    if (login_admin($contrasena)) {
        header('Location: panel_admin.php');
        exit;
    } else {
        $error = 'Contraseña incorrecta';
    }
}
?>
<main>
    <section class="login-admin">
        <h1>Acceso administrador</h1>
        <?php if ($error) { echo '<p style="color:red;">'.$error.'</p>'; } ?>
        <form id="form-login-admin" method="post" action="">
            <label for="contrasena">Contraseña de administrador:</label>
            <input type="password" id="contrasena" name="contrasena" required>
            <button type="submit">Entrar</button>
        </form>
    </section>
</main> 