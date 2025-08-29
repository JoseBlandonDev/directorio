<?php
/**
 * Página principal del directorio online
 * Muestra el hero, carrusel, barra de búsqueda, categorías y todos los negocios
 */
include 'header.php';
include 'includes/conexion.php';

// Obtener todos los negocios (no solo destacados)
$negocios = [];
$sql = "SELECT n.id, n.nombre, n.descripcion, c.nombre AS categoria FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id ORDER BY n.id DESC";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        // Obtener foto principal
        $sql_foto = "SELECT url FROM fotos_negocio WHERE negocio_id = ? LIMIT 1";
        $stmt_foto = $conexion->prepare($sql_foto);
        $stmt_foto->bind_param('i', $row['id']);
        $stmt_foto->execute();
        $res_foto = $stmt_foto->get_result();
        $row['foto'] = ($f = $res_foto->fetch_assoc()) ? $f['url'] : '';
        $negocios[] = $row;
    }
}

// Obtener negocios destacados para el carrusel
$destacados = [];
$sql_destacados = "SELECT n.id, n.nombre, n.descripcion, c.nombre AS categoria FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id WHERE n.destacado = 1 ORDER BY n.id DESC";
$resultado_destacados = $conexion->query($sql_destacados);
if ($resultado_destacados) {
    while ($row = $resultado_destacados->fetch_assoc()) {
        // Obtener foto principal
        $sql_foto = "SELECT url FROM fotos_negocio WHERE negocio_id = ? LIMIT 1";
        $stmt_foto = $conexion->prepare($sql_foto);
        $stmt_foto->bind_param('i', $row['id']);
        $stmt_foto->execute();
        $res_foto = $stmt_foto->get_result();
        $row['foto'] = ($f = $res_foto->fetch_assoc()) ? $f['url'] : '';
        $destacados[] = $row;
    }
}
?>
<main>
    <!-- Hero con carrusel de negocios destacados -->
    <section class="hero">
        <!-- Carrusel de imágenes de negocios destacados -->
        <div class="carrusel" id="carrusel-negocios"><?php if (empty($destacados)): ?><p style="text-align:center;">No hay negocios destacados en el carrusel.</p><?php else: ?><?php foreach ($destacados as $negocio): ?><a href="negocio.php?id=<?php echo $negocio['id']; ?>" style="display:inline-block;margin:0 10px;text-align:center;text-decoration:none;color:#222;"><?php if ($negocio['foto']): ?><img src="<?php echo $negocio['foto']; ?>" alt="Foto negocio" style="width:180px;height:120px;object-fit:cover;border-radius:10px;box-shadow:0 2px 8px #0001;"><?php else: ?><div style="width:180px;height:120px;background:#eee;display:flex;align-items:center;justify-content:center;border-radius:10px;">Sin foto</div><?php endif; ?><div style="margin-top:8px;font-weight:bold;font-size:1.1em;"> <?php echo htmlspecialchars($negocio['nombre']); ?> </div></a><?php endforeach; ?><?php endif; ?></div>
        <h1>Directorio Online</h1>
        <p>Descubre los mejores restaurantes, hoteles, servicios, miradores y salud de tu ciudad</p>
    </section>
    <!-- Barra de búsqueda -->
    <section class="busqueda">
        <form id="form-busqueda" method="get" action="categorias.php">
            <input type="text" name="q" placeholder="Buscar negocios, servicios, etc...">
            <button type="submit">Buscar</button>
        </form>
    </section>
    <!-- Categorías -->
    <section class="categorias">
        <h2>Categorías</h2>
        <div class="lista-categorias">
            <a href="categorias.php?cat=Restaurantes">Restaurantes</a>
            <a href="categorias.php?cat=Hoteles">Hoteles</a>
            <a href="categorias.php?cat=Servicios">Servicios</a>
            <a href="categorias.php?cat=Miradores">Miradores</a>
            <a href="categorias.php?cat=Salud">Salud</a>
        </div>
    </section>
    <!-- Todos los negocios -->
    <section class="negocios-destacados">
        <h2>Todos los negocios</h2>
        <div class="lista-negocios" id="lista-negocios" style="display:flex;flex-wrap:wrap;gap:20px;">
            <?php if (empty($negocios)): ?>
                <p>No hay negocios registrados.</p>
            <?php else: ?>
                <?php foreach ($negocios as $negocio): ?>
                    <div class="negocio-card" style="border:1px solid #ccc;padding:15px;width:270px;background:#fff;border-radius:10px;">
                        <?php if ($negocio['foto']): ?>
                            <img src="<?php echo $negocio['foto']; ?>" alt="Foto negocio" style="width:100%;max-height:140px;object-fit:cover;border-radius:8px;">
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($negocio['nombre']); ?></h3>
                        <span class="categoria" style="font-size:0.9em;color:#666;"><?php echo htmlspecialchars($negocio['categoria']); ?></span>
                        <p><?php echo htmlspecialchars(mb_strimwidth($negocio['descripcion'],0,80,'...')); ?></p>
                        <a href="negocio.php?id=<?php echo $negocio['id']; ?>" style="display:inline-block;margin-top:10px;color:#fff;background:#3b82f6;padding:7px 15px;border-radius:5px;text-decoration:none;">Ver más</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?> 