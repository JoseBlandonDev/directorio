<?php
/**
 * Archivo de conexión a la base de datos MySQL
 * Modifica los valores según tu configuración local
 */
$servidor = 'localhost';
$usuario = 'root';
$contrasena = '';
$base_de_datos = 'directorio';

$conexion = new mysqli($servidor, $usuario, $contrasena, $base_de_datos);

if ($conexion->connect_error) {
    die('Error de conexión: ' . $conexion->connect_error);
}
?> 