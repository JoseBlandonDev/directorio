<?php
/**
 * Página de categorías
 * Muestra los negocios filtrados por categoría o búsqueda
 */
include 'header.php';
include 'includes/conexion.php';

$categoria = $_GET['cat'] ?? '';
$busqueda = $_GET['q'] ?? '';
$negocios = [];

// Construir consulta según filtro
if ($categoria) {
    $sql = "SELECT n.id, n.nombre, n.descripcion, c.nombre AS categoria FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id WHERE c.nombre = ? ORDER BY n.id DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('s', $categoria);
    $stmt->execute();
    $resultado = $stmt->get_result();
} elseif ($busqueda) {
    $like = '%' . $busqueda . '%';
    $sql = "SELECT n.id, n.nombre, n.descripcion, c.nombre AS categoria FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id WHERE n.nombre LIKE ? OR n.descripcion LIKE ? ORDER BY n.id DESC";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $sql = "SELECT n.id, n.nombre, n.descripcion, c.nombre AS categoria FROM negocios n LEFT JOIN categorias c ON n.categoria_id = c.id ORDER BY n.id DESC";
    $resultado = $conexion->query($sql);
}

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
?>
<main>
    <!-- Botón Volver - solo aparece cuando hay búsqueda o filtro -->
    <?php if ($categoria || $busqueda): ?>
        <div class="btn-volver-container">
            <a href="index.php" class="btn-volver">
                ← Volver al inicio
            </a>
        </div>
    <?php endif; ?>
    <section class="resultados-categoria">
        <h1 id="titulo-categoria">
            <?php
            if ($categoria) echo 'Categoría: ' . htmlspecialchars($categoria);
            elseif ($busqueda) echo 'Resultados para: ' . htmlspecialchars($busqueda);
            else echo 'Todos los negocios';
            ?>
        </h1>
        <div class="lista-negocios" id="lista-negocios-categoria" style="display:flex;flex-wrap:wrap;gap:20px;">
            <?php if (empty($negocios)): ?>
                <p>No se encontraron negocios.</p>
            <?php else: ?>
                <?php foreach ($negocios as $negocio): ?>
                    <div class="negocio-card" style="border:1px solid #ccc;padding:15px;width:270px;background:#fff;border-radius:10px;">
                        <?php if ($negocio['foto']): ?>
                            <img src="<?php echo $negocio['foto']; ?>" alt="Foto negocio" style="width:100%;max-height:140px;object-fit:cover;border-radius:8px;">
                        <?php endif; ?>
                        <h2><?php echo htmlspecialchars($negocio['nombre']); ?></h2>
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