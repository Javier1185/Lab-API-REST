<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\AuthService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Responder preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Obtener la ruta solicitada
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = str_replace('/EJEMPLOTOKENS', '', $uri); // ajusta si tu carpeta tiene otro nombre
$metodo = $_SERVER['REQUEST_METHOD'];

// =====================================================
// RUTAS PÚBLICAS (sin token)
// =====================================================
if ($uri === '/login.php' || $uri === '/login') {
    require_once __DIR__ . '/login.php';
    exit();
}

// =====================================================
// VALIDAR TOKEN JWT antes de cualquier recurso privado
// =====================================================
$authService = new AuthService();
$tokenData   = $authService->validarToken(); // sale con 401 si falla

// =====================================================
// ENRUTAMIENTO CON SWITCH (Actividad 3 - Centralización)
// =====================================================
switch (true) {

    // --- Productos ---
    case preg_match('/^\/api\/products(\/(\d+))?$/', $uri, $matches):
        $_GET['id'] = $matches[2] ?? null; // pasar el ID si viene en la URL
        require_once __DIR__ . '/api/products.php';
        break;

    // --- Ruta no encontrada ---
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
        break;
}
