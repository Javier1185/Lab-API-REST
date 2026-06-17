<?php
// ============================================================
// db/connection.php — Conexión a MySQL
// ============================================================

// Cargar variables del archivo .env (JWT_SECRET_KEY, DB_PASS, etc.)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue; // saltar comentarios
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Parámetros de conexión — ajusta DB_NAME si tu base de datos tiene otro nombre
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');          // XAMPP por defecto no tiene contraseña
define('DB_NAME', $_ENV['DB_NAME'] ?? 'productosdb');

function getConnection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode([
            'error'   => 'Error de conexión a la base de datos',
            'detalle' => $conn->connect_error
        ]);
        exit;
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
