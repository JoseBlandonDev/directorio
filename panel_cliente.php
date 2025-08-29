<?php
/**
 * Panel de clientes
 * Permite a los clientes ver y editar sus negocios según su plan
 */
include 'header.php';
include 'includes/auth.php';
include 'includes/conexion.php';
if (!es_cliente()) {
    header('Location: login_cliente.php');
    exit;
}
$cliente_id = $_SESSION['cliente_id'];
$mensaje = '';

// Borrar reserva/mensaje
if (isset($_GET['borrar_reserva'])) {
    $id_borrar = intval($_GET['borrar_reserva']);
    // Verificar que la reserva pertenece a un negocio del cliente
    $sql_verificar = "SELECT r.id FROM reservas r 
                     INNER JOIN negocios n ON r.negocio_id = n.id 
                     WHERE r.id = ? AND n.usuario_id = ?";
    $stmt_verificar = $conexion->prepare($sql_verificar);
    $stmt_verificar->bind_param('ii', $id_borrar, $cliente_id);
    $stmt_verificar->execute();
    if ($stmt_verificar->get_result()->num_rows > 0) {
        $sql_borrar = "DELETE FROM reservas WHERE id = ?";
        $stmt_borrar = $conexion->prepare($sql_borrar);
        $stmt_borrar->bind_param('i', $id_borrar);
        if ($stmt_borrar->execute()) {
            $mensaje = 'Mensaje borrado correctamente.';
        } else {
            $mensaje = 'Error al borrar el mensaje: ' . $stmt_borrar->error;
        }
    } else {
        $mensaje = 'No tienes permisos para borrar este mensaje.';
    }
}

// Obtener información del cliente y su plan
$sql_cliente = "SELECT u.nombre, u.email, u.plan_id, p.nombre AS plan, p.fotos_max, p.permite_reseñas, p.permite_mapa, p.destacado, p.precio FROM usuarios u LEFT JOIN planes p ON u.plan_id = p.id WHERE u.id = ?";
$stmt_cliente = $conexion->prepare($sql_cliente);
$stmt_cliente->bind_param('i', $cliente_id);
$stmt_cliente->execute();
$cliente_info = $stmt_cliente->get_result()->fetch_assoc();

// Guardar nuevo negocio
if (isset($_POST['crear_negocio'])) {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $whatsapp = $_POST['whatsapp'] ?? '';
    $horario = $_POST['horario'] ?? '';
    $email = $_POST['email'] ?? '';
    $sitio_web = $_POST['sitio_web'] ?? '';
    $categoria_id = intval($_POST['categoria_id'] ?? 0);
    // Usar el plan del usuario
    $plan_id = $cliente_info['plan_id'] ?? 1;
    // Validar campos obligatorios
    if ($nombre && $descripcion && $categoria_id) {
        $sql = "INSERT INTO negocios (nombre, descripcion, direccion, telefono, whatsapp, horario, email, sitio_web, categoria_id, usuario_id, plan_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ssssssssiii', $nombre, $descripcion, $direccion, $telefono, $whatsapp, $horario, $email, $sitio_web, $categoria_id, $cliente_id, $plan_id);
        if ($stmt->execute()) {
            $nuevo_id = $stmt->insert_id;
            // Subir fotos si se enviaron
            if (isset($_FILES['fotos']) && is_array($_FILES['fotos']['name'])) {
                $fotos_max = $cliente_info['fotos_max'] ?? 0;
                if ($fotos_max > 0) {
                    // Verificar que el directorio img/ existe y es escribible
                    if (!is_dir('img/')) {
                        mkdir('img/', 0755, true);
                    }
                    
                    $fotos_subidas = 0;
                    $total_archivos = count($_FILES['fotos']['name']);
                    
                    // Procesar cada archivo individualmente
                    for ($i = 0; $i < $total_archivos && $fotos_subidas < $fotos_max; $i++) {
                        // Verificar que el archivo existe y no tiene errores
                        if (!empty($_FILES['fotos']['name'][$i]) && $_FILES['fotos']['error'][$i] == 0) {
                            // Verificar que es una imagen válida
                            $tipo_archivo = $_FILES['fotos']['type'][$i];
                            if (strpos($tipo_archivo, 'image/') === 0) {
                                $nombre_archivo = uniqid('foto_') . '_' . basename($_FILES['fotos']['name'][$i]);
                                $ruta = 'img/' . $nombre_archivo;
                                
                                // Intentar mover el archivo
                                if (move_uploaded_file($_FILES['fotos']['tmp_name'][$i], $ruta)) {
                                    // Insertar en la base de datos
                                    $sql_foto = "INSERT INTO fotos_negocio (negocio_id, url) VALUES (?, ?)";
                                    $stmt_foto = $conexion->prepare($sql_foto);
                                    $stmt_foto->bind_param('is', $nuevo_id, $ruta);
                                    
                                    if ($stmt_foto->execute()) {
                                        $fotos_subidas++;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            $mensaje = 'Negocio creado correctamente.';
            if (isset($fotos_subidas) && $fotos_subidas > 0) {
                $mensaje .= ' Se subieron ' . $fotos_subidas . ' foto' . ($fotos_subidas > 1 ? 's' : '') . ' correctamente.';
            } else if (isset($_FILES['fotos']) && is_array($_FILES['fotos']['name'])) {
                $total_archivos = count(array_filter($_FILES['fotos']['name']));
                if ($total_archivos > 0) {
                    $mensaje .= ' No se pudieron subir las fotos. Verifica que sean imágenes válidas.';
                }
            }
        } else {
            $mensaje = 'Error al crear el negocio: ' . $stmt->error;
        }
    } else {
        $mensaje = 'Por favor completa todos los campos obligatorios.';
    }
}

// Obtener negocios del cliente con estadísticas
$negocios = [];
$sql = "SELECT n.id, n.nombre, n.descripcion, n.direccion, n.telefono, n.whatsapp, n.horario, n.email, n.sitio_web, n.destacado, c.nombre AS categoria, p.nombre AS plan,
        (SELECT COUNT(*) FROM fotos_negocio WHERE negocio_id = n.id) AS total_fotos,
        (SELECT COUNT(*) FROM resenas WHERE negocio_id = n.id) AS total_resenas,
        (SELECT AVG(calificacion) FROM resenas WHERE negocio_id = n.id) AS promedio_calificacion
        FROM negocios n 
        LEFT JOIN categorias c ON n.categoria_id = c.id 
        LEFT JOIN planes p ON n.plan_id = p.id 
        WHERE n.usuario_id = ? 
        ORDER BY n.id DESC";
$stmt = $conexion->prepare($sql);
$stmt->bind_param('i', $cliente_id);
$stmt->execute();
$resultado = $stmt->get_result();
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $negocios[] = $row;
    }
}

// Obtener categorías para el formulario
$categorias = [];
$res = $conexion->query("SELECT id, nombre FROM categorias ORDER BY nombre");
while ($row = $res->fetch_assoc()) { $categorias[] = $row; }

// Estadísticas del cliente
$total_negocios = count($negocios);
$negocios_destacados = array_filter($negocios, function($n) { return $n['destacado']; });
$total_destacados = count($negocios_destacados);
$total_fotos = array_sum(array_column($negocios, 'total_fotos'));
$total_resenas = array_sum(array_column($negocios, 'total_resenas'));

// Obtener reservas/mensajes de todos los negocios del cliente
$reservas = [];
$sql_reservas = "SELECT r.id, r.nombre, r.email, r.mensaje, r.fecha, n.nombre AS nombre_negocio 
                 FROM reservas r 
                 LEFT JOIN negocios n ON r.negocio_id = n.id 
                 WHERE n.usuario_id = ? AND r.negocio_id > 0 
                 ORDER BY r.fecha DESC";
$stmt_reservas = $conexion->prepare($sql_reservas);
$stmt_reservas->bind_param('i', $cliente_id);
$stmt_reservas->execute();
$resultado_reservas = $stmt_reservas->get_result();
if ($resultado_reservas) {
    while ($row = $resultado_reservas->fetch_assoc()) {
        $reservas[] = $row;
    }
}

$total_reservas = count($reservas);
?>
<main>
    <section class="panel-cliente">
        <h1>Mi Panel de Negocios</h1>
        <?php if ($mensaje) { echo '<p style="color:green;">'.$mensaje.'</p>'; } ?>
        
        <!-- Información del cliente y su plan -->
        <div class="info-cliente">
            <div class="cliente-card">
                <h2>👤 Información de mi cuenta</h2>
                <div class="cliente-datos">
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($cliente_info['nombre']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($cliente_info['email']); ?></p>
                    <p><strong>Plan actual:</strong> 
                        <span class="plan-badge plan-<?php echo strtolower($cliente_info['plan']); ?>">
                            <?php echo htmlspecialchars($cliente_info['plan']); ?>
                        </span>
                    </p>
                    <p><strong>Precio del plan:</strong> $<?php echo number_format($cliente_info['precio']); ?> COP</p>
                </div>
            </div>
            
            <div class="plan-detalles">
                <h3>📋 Características de mi plan</h3>
                <ul>
                    <li>📸 <strong>Fotos máximas:</strong> <?php echo $cliente_info['fotos_max']; ?> foto<?php echo $cliente_info['fotos_max'] > 1 ? 's' : ''; ?></li>
                    <li>⭐ <strong>Reseñas:</strong> <?php echo $cliente_info['permite_reseñas'] ? 'Sí' : 'No'; ?></li>
                    <li>🗺️ <strong>Mapa de ubicación:</strong> <?php echo $cliente_info['permite_mapa'] ? 'Sí' : 'No'; ?></li>
                    <li>🌟 <strong>Perfil destacado:</strong> <?php echo $cliente_info['destacado'] ? 'Sí' : 'No'; ?></li>
                </ul>
            </div>
        </div>

        <!-- Estadísticas de mis negocios -->
        <div class="stats-mis-negocios">
            <div class="stat-card">
                <h3>Mis negocios</h3>
                <p class="stat-number"><?php echo $total_negocios; ?></p>
            </div>
            <div class="stat-card">
                <h3>Negocios destacados</h3>
                <p class="stat-number"><?php echo $total_destacados; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total de fotos</h3>
                <p class="stat-number"><?php echo $total_fotos; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total de reseñas</h3>
                <p class="stat-number"><?php echo $total_resenas; ?></p>
            </div>
            <div class="stat-card">
                <h3>Mensajes recibidos</h3>
                <p class="stat-number"><?php echo $total_reservas; ?></p>
            </div>
        </div>

        <!-- Botón para agregar nuevo negocio -->
        <div class="acciones-principales">
            <button onclick="document.getElementById('modal-negocio').style.display='block'" class="btn-agregar-negocio">
                ➕ Agregar nuevo negocio
            </button>
        </div>

        <!-- Mis negocios -->
        <div class="mis-negocios" id="mis-negocios">
            <h2>Mis negocios registrados</h2>
            
            <?php if (empty($negocios)): ?>
                <div class="no-negocios">
                    <p>📝 No tienes negocios registrados aún.</p>
                    <p>¡Crea tu primer negocio para empezar a aparecer en el directorio!</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <?php foreach ($negocios as $negocio): ?>
                        <div class="negocio-card-panel <?php echo $negocio['destacado'] ? 'negocio-destacado' : ''; ?>">
                            <div class="negocio-nombre"><?php echo htmlspecialchars($negocio['nombre']); ?></div>
                            <div class="negocio-descripcion"><?php echo htmlspecialchars(substr($negocio['descripcion'], 0, 60)) . (strlen($negocio['descripcion']) > 60 ? '...' : ''); ?></div>
                            <?php if ($negocio['direccion']): ?>
                                <div class="negocio-direccion">📍 <?php echo htmlspecialchars($negocio['direccion']); ?></div>
                            <?php endif; ?>
                            <span class="categoria-badge"><?php echo htmlspecialchars($negocio['categoria']); ?></span>
                            <span class="plan-badge plan-<?php echo strtolower($negocio['plan']); ?>">
                                <?php echo htmlspecialchars($negocio['plan']); ?>
                            </span>
                            <div class="negocio-contacto">
                                <?php if ($negocio['telefono']): ?>
                                    <div>📞 <?php echo htmlspecialchars($negocio['telefono']); ?></div>
                                <?php endif; ?>
                                <?php if ($negocio['whatsapp']): ?>
                                    <div>📱 <?php echo htmlspecialchars($negocio['whatsapp']); ?></div>
                                <?php endif; ?>
                                <?php if ($negocio['email']): ?>
                                    <div>✉️ <?php echo htmlspecialchars($negocio['email']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="negocio-stats">
                                <div class="stat-item">
                                    <span class="stat-label">📸</span>
                                    <span class="stat-value"><?php echo $negocio['total_fotos']; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">⭐</span>
                                    <span class="stat-value"><?php echo $negocio['total_resenas']; ?></span>
                                </div>
                                <?php if ($negocio['promedio_calificacion']): ?>
                                    <div class="stat-item">
                                        <span class="stat-label">📊</span>
                                        <span class="stat-value"><?php echo number_format($negocio['promedio_calificacion'], 1); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="negocio-estado">
                                <?php if ($negocio['destacado']): ?>
                                    <span class="estado-destacado">🌟 Destacado</span>
                                <?php else: ?>
                                    <span class="estado-normal">Normal</span>
                                <?php endif; ?>
                            </div>
                            <div class="negocio-acciones">
                                <a href="editar_negocio.php?id=<?php echo $negocio['id']; ?>" class="btn-editar" title="Editar negocio">
                                    ✏️ Editar
                                </a>
                                <a href="negocio.php?id=<?php echo $negocio['id']; ?>" class="btn-ver" title="Ver en el directorio">
                                    👁️ Ver
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Mensajes y reservas recibidas -->
        <div class="mensajes-recibidos" id="mensajes-recibidos">
            <h2>📨 Mensajes y reservas recibidas</h2>
            
            <?php if (empty($reservas)): ?>
                <div class="no-mensajes" style="text-align: center; padding: 40px; background: linear-gradient(135deg, #fff 0%, #f8f6f3 100%); border-radius: 16px; color: #6c757d; font-style: italic; box-shadow: 0 4px 16px rgba(0,0,0,0.05); border: 1px solid rgba(180,140,90,0.1);">
                    <p>📝 No has recibido mensajes aún.</p>
                    <p>Los mensajes de clientes aparecerán aquí cuando contacten tus negocios.</p>
                </div>
            <?php else: ?>
                <div class="lista-mensajes" style="display: flex; flex-direction: column; gap: 15px;">
                    <?php foreach ($reservas as $reserva): ?>
                        <div class="mensaje-card" style="background: linear-gradient(135deg, #fff 0%, #f8f6f3 100%); border-radius: 16px; padding: 20px; box-shadow: 0 4px 16px rgba(0,0,0,0.05); border: 1px solid rgba(180,140,90,0.1);">
                            <div class="mensaje-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid rgba(180,140,90,0.1);">
                                <div>
                                    <h3 style="margin: 0; color: #5a4a2e; font-size: 1.1em;"><?php echo htmlspecialchars($reserva['nombre']); ?></h3>
                                    <p style="margin: 5px 0 0 0; color: #6c757d; font-size: 0.9em;">✉️ <?php echo htmlspecialchars($reserva['email']); ?></p>
                                </div>
                                <div style="text-align: right;">
                                    <span style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600;">
                                        <?php echo htmlspecialchars($reserva['nombre_negocio']); ?>
                                    </span>
                                    <p style="margin: 5px 0 0 0; color: #6c757d; font-size: 0.85em;">📅 <?php echo date('d/m/Y H:i', strtotime($reserva['fecha'])); ?></p>
                                </div>
                            </div>
                                                         <div class="mensaje-contenido" style="color: #495057; line-height: 1.5;">
                                 <?php echo nl2br(htmlspecialchars($reserva['mensaje'])); ?>
                             </div>
                             <div class="mensaje-acciones" style="margin-top: 15px; text-align: right;">
                                 <a href="?borrar_reserva=<?php echo $reserva['id']; ?>" 
                                    onclick="return confirm('¿Seguro que deseas borrar este mensaje?');" 
                                    style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: #fff; padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 0.85em; font-weight: 600; transition: all 0.3s ease;">
                                     🗑️ Borrar mensaje
                                 </a>
                             </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Modal para agregar nuevo negocio -->
        <div id="modal-negocio" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.8);z-index:1000;align-items:center;justify-content:center;">
            <div style="background:linear-gradient(135deg, #fff 0%, #f8f6f3 100%);padding:30px 20px;border-radius:16px;max-width:500px;margin:60px auto;position:relative;box-shadow:0 20px 60px rgba(0,0,0,0.3);border:1px solid rgba(180,140,90,0.1);">
                <button onclick="document.getElementById('modal-negocio').style.display='none'" style="position:absolute;top:10px;right:10px;font-size:1.5em;background:none;border:none;color:#5a4a2e;cursor:pointer;">&times;</button>
                <h2>➕ Agregar nuevo negocio</h2>
                <form id="form-nuevo-negocio" method="post" action="" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre del negocio *</label>
                            <input type="text" name="nombre" id="nombre" required>
                        </div>
                        <div class="form-group">
                            <label for="categoria_id">Categoría *</label>
                            <select name="categoria_id" id="categoria_id" required>
                                <option value="">Selecciona una categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción *</label>
                        <textarea name="descripcion" id="descripcion" required placeholder="Describe tu negocio..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="direccion">Dirección</label>
                            <input type="text" name="direccion" id="direccion" placeholder="Dirección del negocio">
                        </div>
                        <div class="form-group">
                            <label for="horario">Horario</label>
                            <input type="text" name="horario" id="horario" placeholder="Ej: Lunes a Viernes 9:00-18:00">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="text" name="telefono" id="telefono" placeholder="Número de teléfono">
                        </div>
                        <div class="form-group">
                            <label for="whatsapp">WhatsApp</label>
                            <input type="text" name="whatsapp" id="whatsapp" placeholder="Número de WhatsApp">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input type="email" name="email" id="email" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="form-group">
                            <label for="sitio_web">Sitio web</label>
                            <input type="text" name="sitio_web" id="sitio_web" placeholder="https://www.ejemplo.com">
                        </div>
                    </div>
                    
                                         <div class="form-group">
                         <label for="fotos">Fotos del negocio <?php echo $cliente_info['fotos_max'] > 0 ? '(opcional)' : '(no disponible en tu plan)'; ?></label>
                         <div id="fotos-container" style="border: 2px dashed #b48c5a; border-radius: 8px; padding: 20px; text-align: center; background: #f8f6f3; margin-bottom: 10px;">
                             <input type="file" name="fotos[]" id="fotos" accept="image/*" multiple <?php echo $cliente_info['fotos_max'] > 0 ? '' : 'disabled'; ?> style="display: none;">
                             <div id="fotos-drop-zone">
                                 <p style="margin: 0; color: #5a4a2e; font-size: 1.1em;">📸 Arrastra aquí tus fotos o haz clic para seleccionar</p>
                                 <p style="margin: 5px 0 0 0; color: #6c757d; font-size: 0.9em;">Puedes seleccionar múltiples archivos a la vez</p>
                                 <button type="button" onclick="document.getElementById('fotos').click()" style="background: linear-gradient(135deg, #b48c5a 0%, #8b6b3a 100%); color: #fff; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 10px; cursor: pointer; font-weight: 600;">
                                     📁 Seleccionar fotos
                                 </button>
                             </div>
                         </div>
                         <div id="fotos-seleccionadas" style="margin-top: 15px;"></div>
                         <?php if ($cliente_info['fotos_max'] > 0): ?>
                             <small>Tu plan permite hasta <?php echo $cliente_info['fotos_max']; ?> foto<?php echo $cliente_info['fotos_max'] > 1 ? 's' : ''; ?>. Puedes agregar fotos de forma incremental.</small>
                         <?php else: ?>
                             <small>Actualiza tu plan para poder subir fotos</small>
                         <?php endif; ?>
                     </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="crear_negocio" class="btn-crear-negocio">✅ Crear negocio</button>
                        <button type="button" onclick="document.getElementById('modal-negocio').style.display='none'" class="btn-cancelar">❌ Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
        
                                   <script>
              // Variables globales para manejar archivos
              let archivosSeleccionados = [];
              const maxFiles = <?php echo $cliente_info['fotos_max'] ?? 0; ?>;
              
              // Cerrar modal con escape
              document.addEventListener('keydown', function(e) {
                  if (e.key === 'Escape') document.getElementById('modal-negocio').style.display = 'none';
              });
              
              // Manejar selección de archivos
              document.getElementById('fotos').addEventListener('change', function(e) {
                  const nuevosArchivos = Array.from(e.target.files);
                  agregarArchivos(nuevosArchivos);
                  // Limpiar el input para permitir seleccionar el mismo archivo de nuevo
                  e.target.value = '';
              });
              
              // Función para agregar archivos
              function agregarArchivos(nuevosArchivos) {
                  const archivosValidos = nuevosArchivos.filter(file => file.type.startsWith('image/'));
                  
                  // Verificar límite
                  if (archivosSeleccionados.length + archivosValidos.length > maxFiles) {
                      alert(`Tu plan permite máximo ${maxFiles} foto${maxFiles > 1 ? 's' : ''}. Solo puedes agregar ${maxFiles - archivosSeleccionados.length} foto${maxFiles - archivosSeleccionados.length > 1 ? 's' : ''} más.`);
                      return;
                  }
                  
                  // Agregar archivos válidos
                  archivosSeleccionados = archivosSeleccionados.concat(archivosValidos);
                  actualizarVistaArchivos();
              }
              
              // Función para eliminar archivo
              function eliminarArchivo(index) {
                  archivosSeleccionados.splice(index, 1);
                  actualizarVistaArchivos();
              }
              
              // Función para actualizar la vista de archivos
              function actualizarVistaArchivos() {
                  const container = document.getElementById('fotos-seleccionadas');
                  container.innerHTML = '';
                  
                  if (archivosSeleccionados.length === 0) {
                      container.innerHTML = '<div style="color: #6c757d; font-style: italic; text-align: center; padding: 10px;">No se han seleccionado archivos</div>';
                      return;
                  }
                  
                  // Crear lista de archivos
                  archivosSeleccionados.forEach((file, index) => {
                      const fileDiv = document.createElement('div');
                      fileDiv.style.cssText = 'display: flex; justify-content: space-between; align-items: center; margin: 8px 0; padding: 10px; background: #e9ecef; border-radius: 8px; border-left: 4px solid #28a745;';
                      
                      fileDiv.innerHTML = `
                          <div style="display: flex; align-items: center;">
                              <span style="margin-right: 10px;">📸</span>
                              <div>
                                  <div style="font-weight: 600; color: #495057;">${file.name}</div>
                                  <div style="font-size: 0.8em; color: #6c757d;">${(file.size / 1024).toFixed(1)} KB</div>
                              </div>
                          </div>
                          <button type="button" onclick="eliminarArchivo(${index})" style="background: #dc3545; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.8em;">
                              🗑️
                          </button>
                      `;
                      
                      container.appendChild(fileDiv);
                  });
                  
                  // Mostrar resumen
                  const resumen = document.createElement('div');
                  resumen.style.cssText = 'margin-top: 10px; padding: 8px; background: #d1ecf1; border-radius: 6px; font-size: 0.9em; color: #0c5460; text-align: center;';
                  resumen.innerHTML = `✅ ${archivosSeleccionados.length} foto${archivosSeleccionados.length > 1 ? 's' : ''} seleccionada${archivosSeleccionados.length > 1 ? 's' : ''} de ${maxFiles} permitidas`;
                  container.appendChild(resumen);
                  
                  // Actualizar el input hidden con los archivos
                  actualizarInputArchivos();
              }
              
              // Función para actualizar el input con los archivos seleccionados
              function actualizarInputArchivos() {
                  const input = document.getElementById('fotos');
                  
                  // Crear un nuevo DataTransfer
                  const dt = new DataTransfer();
                  archivosSeleccionados.forEach(file => {
                      dt.items.add(file);
                  });
                  
                  // Asignar los archivos al input
                  input.files = dt.files;
              }
              
              // Drag and drop
              const dropZone = document.getElementById('fotos-drop-zone');
              const container = document.getElementById('fotos-container');
              
              ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                  dropZone.addEventListener(eventName, preventDefaults, false);
                  container.addEventListener(eventName, preventDefaults, false);
              });
              
              function preventDefaults(e) {
                  e.preventDefault();
                  e.stopPropagation();
              }
              
              ['dragenter', 'dragover'].forEach(eventName => {
                  dropZone.addEventListener(eventName, highlight, false);
                  container.addEventListener(eventName, highlight, false);
              });
              
              ['dragleave', 'drop'].forEach(eventName => {
                  dropZone.addEventListener(eventName, unhighlight, false);
                  container.addEventListener(eventName, unhighlight, false);
              });
              
              function highlight(e) {
                  container.style.borderColor = '#28a745';
                  container.style.background = '#d4edda';
              }
              
              function unhighlight(e) {
                  container.style.borderColor = '#b48c5a';
                  container.style.background = '#f8f6f3';
              }
              
              dropZone.addEventListener('drop', handleDrop, false);
              container.addEventListener('drop', handleDrop, false);
              
              function handleDrop(e) {
                  const dt = e.dataTransfer;
                  const files = Array.from(dt.files);
                  agregarArchivos(files);
              }
          </script>
    </section>
</main>
<?php include 'footer.php'; ?> 