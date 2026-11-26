<?php
// Conexión a MySQL mediante PDO

define('DB_HOST', 'localhost');
define('DB_NAME', 'boca_socios');
define('DB_USER', 'root');
define('DB_PASS', '');   // XAMPP viene sin contraseña por defecto

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores como excepciones
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // resultados como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // consultas preparadas reales
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
} catch (PDOException $e) {
    // No mostramos el detalle técnico al usuario
    http_response_code(500);
    die('No se pudo conectar con la base de datos. Verificá que MySQL esté iniciado en XAMPP.');
}
