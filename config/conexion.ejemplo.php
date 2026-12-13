<?php
declare(strict_types=1);

/**
 * Copia este archivo como config/conexion.php y configura las credenciales
 * de tu instancia MySQL/MariaDB.
 */
$dbHost = 'localhost';
$dbName = 'nombre_db';
$dbUser = 'usuario_db';
$dbPassword = 'password_db';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
$pdo = new PDO($dsn, $dbUser, $dbPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
