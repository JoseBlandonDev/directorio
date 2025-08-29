<?php
/**
 * Guardar reseña anónima para un negocio
 * Solo si el plan del negocio lo permite
 */
include 'includes/conexion.php';
$negocio_id = intval($_POST['negocio_id'] ?? 0);
$calificacion = intval($_POST['calificacion'] ?? 0);
$comentario = trim($_POST['comentario'] ?? '');
$mensaje = '';
if ($negocio_id && $calificacion >= 1 && $calificacion <= 5) {
    // Verificar que el negocio permite reseñas
    $sql = "SELECT p.permite_reseñas FROM negocios n LEFT JOIN planes p ON n.plan_id = p.id WHERE n.id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $negocio_id);
    $stmt->execute();
    $permite = $stmt->get_result()->fetch_assoc()['permite_reseñas'] ?? 0;
    if ($permite) {
        $sql = "INSERT INTO resenas (negocio_id, calificacion, comentario) VALUES (?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('iis', $negocio_id, $calificacion, $comentario);
        if ($stmt->execute()) {
            $mensaje = '¡Gracias por tu reseña!';
        } else {
            $mensaje = 'Error al guardar la reseña.';
        }
    } else {
        $mensaje = 'Este negocio no permite reseñas.';
    }
} else {
    $mensaje = 'Datos incompletos o calificación inválida.';
}
// Redirigir de vuelta a la página del negocio con mensaje
header('Location: negocio.php?id=' . $negocio_id . '&mensaje=' . urlencode($mensaje));
exit; 