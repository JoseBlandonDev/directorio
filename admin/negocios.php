<?php
/**
 * Gestión de negocios
 * Permite al admin ver, borrar y destacar negocios para el carrusel
 */
include '../includes/auth.php';
if (!es_admin()) {
    header('Location: login_admin.php');
    exit;
}
include '../includes/conexion.php';
include '../header.php';

// Mensaje de éxito o error
$mensaje = '';

// Borrar negocio
if (isset($_GET['borrar'])) {
    $id_borrar = intval($_GET['borrar']);
    // Borrar fotos asociadas antes de borrar el negocio
    $sql = "DELETE FROM fotos_negocio WHERE negocio_id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_borrar);
    $stmt->execute();
    // Ahora sí borra el negocio
    $sql = "DELETE FROM negocios WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_borrar);
    if ($stmt->execute()) {
        $mensaje = 'Negocio borrado correctamente.';
    } else {
        $mensaje = 'Error al borrar negocio: ' . $stmt->error;
    }
}

// Destacar o quitar del carrusel
if (isset($_GET['carrusel'])) {
    $id_carrusel = intval($_GET['carrusel']);
    $destacar = intval($_GET['destacar']); // 1 para destacar, 0 para quitar
    // Solo permitir destacar si el negocio es Premium
    $sql = "SELECT plan_id FROM negocios WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id_carrusel);
    $stmt->execute();
    $plan_id = $stmt->get_result()->fetch_assoc()['plan_id'] ?? 0;
    // Obtener el id del plan Premium
    $sql_premium = "SELECT id FROM planes WHERE nombre = 'Premium' LIMIT 1";
    $res_premium = $conexion->query($sql_premium);
    $id_premium = $res_premium->fetch_assoc()['id'] ?? 0;
    if ($plan_id == $id_premium) {
        // Solo actualizar el negocio seleccionado (no quitar destacados a los demás)
        $sql = "UPDATE negocios SET destacado = ? WHERE id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ii', $destacar, $id_carrusel);
        if ($stmt->execute()) {
            $mensaje = $destacar ? 'Negocio añadido al carrusel.' : 'Negocio quitado del carrusel.';
        } else {
            $mensaje = 'Error al actualizar el carrusel: ' . $stmt->error;
        }
    } else {
        $mensaje = 'Solo los negocios con plan Premium pueden estar en el carrusel.';
    }
}

// Filtros
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_plan = $_GET['plan'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';

// Obtener categorías para filtro
$categorias = [];
$sql = "SELECT id, nombre FROM categorias ORDER BY nombre";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Obtener planes para filtro
$planes = [];
$sql = "SELECT id, nombre FROM planes ORDER BY precio";
$resultado = $conexion->query($sql);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $planes[] = $row;
    }
}

// Construir consulta con filtros
$where_conditions = [];
$params = [];
$types = '';

if ($filtro_categoria) {
    $where_conditions[] = "c.id = ?";
    $params[] = $filtro_categoria;
    $types .= 'i';
}

if ($filtro_plan) {
    $where_conditions[] = "p.id = ?";
    $params[] = $filtro_plan;
    $types .= 'i';
}

if ($busqueda) {
    $where_conditions[] = "(n.nombre LIKE ? OR n.descripcion LIKE ? OR n.direccion LIKE ?)";
    $busqueda_like = '%' . $busqueda . '%';
    $params[] = $busqueda_like;
    $params[] = $busqueda_like;
    $params[] = $busqueda_like;
    $types .= 'sss';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Obtener lista de negocios con filtros
$negocios = [];
$sql = "SELECT n.id, n.nombre, n.descripcion, n.direccion, n.telefono, n.whatsapp, n.horario, n.email, n.sitio_web, n.destacado, c.nombre AS categoria, p.nombre AS plan, u.nombre AS propietario, 
        (SELECT COUNT(*) FROM fotos_negocio WHERE negocio_id = n.id) AS total_fotos,
        (SELECT COUNT(*) FROM resenas WHERE negocio_id = n.id) AS total_resenas
        FROM negocios n 
        LEFT JOIN categorias c ON n.categoria_id = c.id 
        LEFT JOIN planes p ON n.plan_id = p.id 
        LEFT JOIN usuarios u ON n.usuario_id = u.id 
        $where_clause 
        ORDER BY n.id DESC";

if (!empty($params)) {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conexion->query($sql);
}

if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $negocios[] = $row;
    }
}

// Estadísticas rápidas
$total_negocios = count($negocios);
$negocios_destacados = array_filter($negocios, function($n) { return $n['destacado']; });
$total_destacados = count($negocios_destacados);
?>
<main>
    <section class="gestion-negocios">
        <h1>Gestión de negocios</h1>
        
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
                <h3>Total de negocios</h3>
                <p class="stat-number"><?php echo $total_negocios; ?></p>
            </div>
            <div class="stat-card">
                <h3>Negocios destacados</h3>
                <p class="stat-number"><?php echo $total_destacados; ?></p>
            </div>
        </div>

        <!-- Filtros y búsqueda -->
        <div class="filtros-negocios">
            <h2>Filtros y búsqueda</h2>
            <form method="get" action="" class="form-filtros">
                <div class="filtros-row">
                    <div class="filtro-grupo">
                        <label for="busqueda">Buscar:</label>
                        <input type="text" id="busqueda" name="busqueda" value="<?php echo htmlspecialchars($busqueda); ?>" placeholder="Nombre, descripción o dirección...">
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="categoria">Categoría:</label>
                        <select id="categoria" name="categoria">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $filtro_categoria == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="plan">Plan:</label>
                        <select id="plan" name="plan">
                            <option value="">Todos los planes</option>
                            <?php foreach ($planes as $plan): ?>
                                <option value="<?php echo $plan['id']; ?>" <?php echo $filtro_plan == $plan['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($plan['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-grupo">
                        <button type="submit" class="btn-filtrar">Filtrar</button>
                        <a href="negocios.php" class="btn-limpiar">Limpiar filtros</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabla de negocios mejorada -->
        <div class="tabla-negocios" id="tabla-negocios">
            <h2>Negocios registrados (<?php echo $total_negocios; ?>)</h2>
            
            <?php if (empty($negocios)): ?>
                <div class="no-negocios">
                    <p>No se encontraron negocios con los filtros aplicados.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table border="1" cellpadding="5">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Negocio</th>
                                <th>Propietario</th>
                                <th>Categoría</th>
                                <th>Plan</th>
                                <th>Contacto</th>
                                <th>Estadísticas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($negocios as $negocio): ?>
                                <tr class="<?php echo $negocio['destacado'] ? 'negocio-destacado' : ''; ?>">
                                    <td class="negocio-id"><?php echo $negocio['id']; ?></td>
                                    <td class="negocio-info">
                                        <div class="negocio-nombre"><?php echo htmlspecialchars($negocio['nombre']); ?></div>
                                        <div class="negocio-descripcion"><?php echo htmlspecialchars(substr($negocio['descripcion'], 0, 60)) . (strlen($negocio['descripcion']) > 60 ? '...' : ''); ?></div>
                                        <?php if ($negocio['direccion']): ?>
                                            <div class="negocio-direccion">📍 <?php echo htmlspecialchars($negocio['direccion']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="negocio-propietario"><?php echo htmlspecialchars($negocio['propietario']); ?></td>
                                    <td class="negocio-categoria">
                                        <span class="categoria-badge"><?php echo htmlspecialchars($negocio['categoria']); ?></span>
                                    </td>
                                    <td class="negocio-plan">
                                        <span class="plan-badge plan-<?php echo strtolower($negocio['plan']); ?>">
                                            <?php echo htmlspecialchars($negocio['plan']); ?>
                                        </span>
                                    </td>
                                    <td class="negocio-contacto">
                                        <?php if ($negocio['telefono']): ?>
                                            <div>📞 <?php echo htmlspecialchars($negocio['telefono']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($negocio['whatsapp']): ?>
                                            <div>📱 <?php echo htmlspecialchars($negocio['whatsapp']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($negocio['email']): ?>
                                            <div>✉️ <?php echo htmlspecialchars($negocio['email']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="negocio-stats">
                                        <div class="stat-item">
                                            <span class="stat-label">📸</span>
                                            <span class="stat-value"><?php echo $negocio['total_fotos']; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">⭐</span>
                                            <span class="stat-value"><?php echo $negocio['total_resenas']; ?></span>
                                        </div>
                                    </td>
                                    <td class="negocio-estado">
                                        <?php if ($negocio['destacado']): ?>
                                            <span class="estado-destacado">🌟 Destacado</span>
                                        <?php else: ?>
                                            <span class="estado-normal">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="negocio-acciones">
                                        <a href="?borrar=<?php echo $negocio['id']; ?>" 
                                           onclick="return confirm('¿Seguro que deseas borrar el negocio \'<?php echo htmlspecialchars($negocio['nombre']); ?>\'?');" 
                                           class="btn-borrar" title="Borrar negocio">
                                            🗑️ Borrar
                                        </a>
                                        <?php if ($negocio['destacado']): ?>
                                            <a href="?carrusel=<?php echo $negocio['id']; ?>&destacar=0" 
                                               onclick="return confirm('¿Seguro que deseas quitar el negocio \'<?php echo htmlspecialchars($negocio['nombre']); ?>\' del carrusel?');" 
                                               class="btn-carrusel" title="Quitar del carrusel">
                                                🚫 Quitar del carrusel
                                            </a>
                                        <?php else: ?>
                                            <a href="?carrusel=<?php echo $negocio['id']; ?>&destacar=1" 
                                               onclick="return confirm('¿Seguro que deseas destacar el negocio \'<?php echo htmlspecialchars($negocio['nombre']); ?>\' en el carrusel?');" 
                                               class="btn-carrusel" title="Destacar en carrusel">
                                                ✨ Destacar en carrusel
                                            </a>
                                        <?php endif; ?>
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