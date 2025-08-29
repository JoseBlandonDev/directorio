<?php
/**
 * Cerrar sesión de admin o cliente y redirigir a la página principal
 */
session_start();
if (isset($_SESSION['admin'])) unset($_SESSION['admin']);
if (isset($_SESSION['cliente_id'])) unset($_SESSION['cliente_id']);
session_destroy();
header('Location: index.php');
exit; 