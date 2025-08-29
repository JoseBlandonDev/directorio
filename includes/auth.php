<?php
/**
 * Funciones de autenticación para admin y clientes
 * Incluye login, logout y verificación de sesión
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Contraseña fija para el admin (puedes cambiarla aquí)
$admin_password = 'admin123'; // Cambia esta contraseña por seguridad

/**
 * Verifica si el usuario es admin
 * @return bool
 */
function es_admin() {
    return isset($_SESSION['admin']) && $_SESSION['admin'] === true;
}

/**
 * Inicia sesión de admin si la contraseña es correcta
 * @param string $contrasena
 * @return bool
 */
function login_admin($contrasena) {
    global $admin_password;
    if ($contrasena === $admin_password) {
        $_SESSION['admin'] = true;
        return true;
    }
    return false;
}

/**
 * Cierra la sesión de admin
 */
function logout_admin() {
    unset($_SESSION['admin']);
}

/**
 * Verifica si el usuario cliente está logueado
 * @return bool
 */
function es_cliente() {
    return isset($_SESSION['cliente_id']);
}

/**
 * Inicia sesión de cliente si el email y contraseña son correctos
 * @param string $email
 * @param string $contrasena
 * @param mysqli $conexion
 * @return bool
 */
function login_cliente($email, $contrasena, $conexion) {
    $sql = "SELECT id, contrasena FROM usuarios WHERE email = ? AND es_admin = 0";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $hash);
        $stmt->fetch();
        if (password_verify($contrasena, $hash)) {
            $_SESSION['cliente_id'] = $id;
            return true;
        }
    }
    return false;
}

/**
 * Cierra la sesión de cliente
 */
function logout_cliente() {
    unset($_SESSION['cliente_id']);
}
?> 