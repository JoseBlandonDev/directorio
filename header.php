<!-- Header común para el directorio online -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Directorio Online</title>
    <?php
    // Detectar si estamos en una subcarpeta (como admin)
    $css_path = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../css/estilos.css' : 'css/estilos.css';
    $base_url = '/directorio'; 
    ?>
    <link rel="stylesheet" href="<?php echo $css_path; ?>">
</head>
<script src="js/scripts.js"></script>
<body>
<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$es_cliente = isset($_SESSION['cliente_id']);
$es_admin = isset($_SESSION['admin']) && $_SESSION['admin'] === true;
?>
<header>
    <!-- Menú principal -->
    <nav class="menu-principal">
        <div class="logo">Directorio Online</div>
        <ul>
            <li><a href="<?php echo $base_url; ?>/index.php">Inicio</a></li>
            <li><a href="<?php echo $base_url; ?>/categorias.php?cat=Restaurantes">Restaurantes</a></li>
            <li><a href="<?php echo $base_url; ?>/categorias.php?cat=Hoteles">Hoteles</a></li>
            <li><a href="<?php echo $base_url; ?>/categorias.php?cat=Servicios">Servicios</a></li>
            <li><a href="<?php echo $base_url; ?>/categorias.php?cat=Miradores">Miradores</a></li>
            <li><a href="<?php echo $base_url; ?>/categorias.php?cat=Salud">Salud</a></li>
            <li class="negocios-dropdown">
                <button id="btn-negocios">Negocios</button>
                <div class="dropdown-content" id="dropdown-negocios">
                    <a href="<?php echo $base_url; ?>/planes.php">Ver precios para publicar</a>
                    <a href="<?php echo $base_url; ?>/login_cliente.php">Iniciar sesión en el panel</a>
                </div>
            </li>
            <?php if ($es_cliente || $es_admin): ?>
                <li><a href="<?php echo $base_url; ?>/logout.php" style="color:#c00;font-weight:bold;">Cerrar sesión</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
<!-- Script para mostrar/ocultar el dropdown de negocios -->
<script>
    document.getElementById('btn-negocios').onclick = function() {
        var d = document.getElementById('dropdown-negocios');
        d.style.display = d.style.display === 'block' ? 'none' : 'block';
    };
    document.addEventListener('click', function(e) {
        if (!e.target.matches('#btn-negocios')) {
            document.getElementById('dropdown-negocios').style.display = 'none';
        }
    });
</script> 