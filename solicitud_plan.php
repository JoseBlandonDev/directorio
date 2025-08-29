<?php
/**
 * Formulario de solicitud de plan
 * Permite a los usuarios solicitar información sobre planes para publicar su negocio
 */
include 'header.php';
include 'includes/conexion.php';

$mensaje = '';
$plan_solicitado = $_GET['plan'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $nombre_negocio = $_POST['nombre_negocio'] ?? '';
    $plan_interes = $_POST['plan_interes'] ?? '';
    $mensaje_solicitud = $_POST['mensaje'] ?? '';
    
    if ($nombre && $email && $plan_interes) {
        // Guardar la solicitud en la nueva tabla mensajes
        $sql = "INSERT INTO mensajes (tipo, nombre, email, telefono, plan_interes, nombre_negocio, mensaje) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $tipo = 'solicitud_plan';
        
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('sssssss', $tipo, $nombre, $email, $telefono, $plan_interes, $nombre_negocio, $mensaje_solicitud);
        if ($stmt->execute()) {
            $mensaje = '¡Solicitud enviada correctamente! Nos pondremos en contacto contigo pronto.';
        } else {
            $mensaje = 'Error al enviar la solicitud: ' . $stmt->error;
        }
    } else {
        $mensaje = 'Por favor completa los campos obligatorios (nombre, email y plan de interés).';
    }
}

// Obtener información del plan si se seleccionó uno
$plan_info = '';
if ($plan_solicitado) {
    $sql_plan = "SELECT nombre, precio, descripcion FROM planes WHERE nombre = ?";
    $stmt_plan = $conexion->prepare($sql_plan);
    $stmt_plan->bind_param('s', $plan_solicitado);
    $stmt_plan->execute();
    $resultado_plan = $stmt_plan->get_result();
    if ($plan = $resultado_plan->fetch_assoc()) {
        $plan_info = $plan;
    }
}
?>
<main>
    <section class="formulario-solicitud">
        <h1>Solicitar información sobre planes</h1>
        <?php if ($mensaje) { echo '<p style="color:green;">'.$mensaje.'</p>'; } ?>
        
        <?php if ($plan_info): ?>
            <div style="background: linear-gradient(135deg, #fff 0%, #f8f6f3 100%); border-radius: 16px; padding: 25px; margin-bottom: 30px; box-shadow: 0 4px 16px rgba(0,0,0,0.05); border: 1px solid rgba(180,140,90,0.1);">
                <h2>Plan seleccionado: <?php echo htmlspecialchars($plan_info['nombre']); ?></h2>
                <p><strong>Precio:</strong> $<?php echo number_format($plan_info['precio']); ?> COP</p>
                <p><strong>Descripción:</strong> <?php echo htmlspecialchars($plan_info['descripcion']); ?></p>
            </div>
        <?php endif; ?>
        
        <form id="form-solicitud" method="post" action="" style="max-width: 600px; margin: 0 auto; background: linear-gradient(135deg, #fff 0%, #f8f6f3 100%); border-radius: 16px; padding: 30px; box-shadow: 0 8px 32px rgba(0,0,0,0.08); border: 1px solid rgba(180,140,90,0.1);">
            
            <div style="margin-bottom: 20px;">
                <label for="plan_interes" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Plan de interés *</label>
                <select name="plan_interes" id="plan_interes" required style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff;">
                    <option value="">Selecciona un plan</option>
                    <option value="Básico" <?php echo $plan_solicitado == 'basico' ? 'selected' : ''; ?>>Básico - $50.000 COP</option>
                    <option value="Estándar" <?php echo $plan_solicitado == 'estandar' ? 'selected' : ''; ?>>Estándar - $100.000 COP</option>
                    <option value="Premium" <?php echo $plan_solicitado == 'premium' ? 'selected' : ''; ?>>Premium - $150.000 COP</option>
                </select>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="nombre" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Tu nombre *</label>
                <input type="text" id="nombre" name="nombre" required style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="email" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Correo electrónico *</label>
                <input type="email" id="email" name="email" required style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="telefono" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Teléfono</label>
                <input type="text" id="telefono" name="telefono" style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="nombre_negocio" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Nombre del negocio</label>
                <input type="text" id="nombre_negocio" name="nombre_negocio" style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label for="mensaje" style="font-weight: 600; color: #5a4a2e; margin-bottom: 8px; display: block;">Mensaje adicional</label>
                <textarea id="mensaje" name="mensaje" rows="4" style="width: 100%; padding: 12px 16px; border: 2px solid rgba(180,140,90,0.2); border-radius: 8px; font-size: 1em; transition: all 0.3s ease; background: #fff; resize: vertical;" placeholder="Cuéntanos más sobre tu negocio o tus necesidades..."></textarea>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" style="background: linear-gradient(135deg, #b48c5a 0%, #8b6b3a 100%); color: #fff; border: none; padding: 14px 28px; border-radius: 8px; font-size: 1.1em; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-transform: uppercase; letter-spacing: 0.5px;">
                    Enviar solicitud
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="planes.php" style="display: inline-block; background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: all 0.3s ease;">
                ← Volver a los planes
            </a>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?>
