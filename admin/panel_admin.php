<?php
/**
 * Panel principal de administración
 * Permite gestionar usuarios, negocios y ver estadísticas
 */
include '../includes/auth.php';
if (!es_admin()) {
    header('Location: login_admin.php');
    exit;
}
include '../header.php';
?>
<main>
    <section class="panel-admin">
        <h1>Panel de administración</h1>
        <nav class="menu-admin">
            <ul>
                <li><a href="usuarios.php">Usuarios</a></li>
                <li><a href="negocios.php">Negocios</a></li>
                <li><a href="solicitudes_planes.php">Solicitudes de planes</a></li>
                <li><a href="estadisticas.php">Estadísticas</a></li>
            </ul>
        </nav>
        <div class="contenido-admin" id="contenido-admin">
            <!-- Aquí se mostrará el contenido de cada sección -->
        </div>
    </section>
</main> 