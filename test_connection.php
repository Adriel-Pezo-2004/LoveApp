<?php

/**
 * Script para verificar la conexión a la base de datos.
 */

// Encabezado para mostrar texto plano y evitar problemas de formato
header('Content-Type: text/plain; charset=utf-8');

echo "--- Prueba de Conexión a la Base de Datos ---\n\n";

// Incluir la clase de la base de datos
require_once 'config/database.php';

echo "Intentando conectar...\n";

try {
    // Crear una instancia de la clase Database
    $database = new Database();
    
    // Obtener la conexión
    $conn = $database->getConnection();

    echo "¡CONEXIÓN EXITOSA!\n\n";
    echo "Versión del servidor MySQL: " . $conn->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n";

} catch (PDOException $e) {
    // Capturar la excepción si la conexión falla
    echo "\n¡ERROR DE CONEXIÓN!\n";
    echo "-----------------------\n";
    echo "Detalles del error: " . $e->getMessage() . "\n\n";
    echo "POSIBLE SOLUCIÓN: Revisa las credenciales (host, db_name, username, password) en el archivo 'config/database.php'. Para una instalación por defecto de XAMPP, el usuario es 'root' y la contraseña está vacía ('').\n";
}