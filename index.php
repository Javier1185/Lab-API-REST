<?php
// ============================================================
// index.php — Actividad 3: Front Controller (Punto de Entrada Único)
// 1. Carga dependencias y variables de entorno
// 2. Valida el token JWT para TODOS los recursos protegidos
// 3. Enruta la petición al controlador correcto con switch
// ============================================================

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db/connection.php'; // también carga el .env

use App\AuthService;

// Cabeceras CORS y JSON para todas las respuestas
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Responder al preflight de CORS sin validar token
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ----------------------------------------------------------
// Actividad 3: Instanciar AuthService y VALIDAR TOKEN
// Cualquier petición a index.php requiere un token válido.
// Si no hay token o es inválido, AuthService devuelve 401 y sale.
// ----------------------------------------------------------
$authService = new AuthService();
$tokenPayload = $authService->validarToken(); // sale con 401 si falla

// ----------------------------------------------------------
// Actividad 3: Enrutamiento con switch según el parámetro ?resource=
// ----------------------------------------------------------
$resource = $_GET['resource'] ?? '';

switch ($resource) {

    case 'products':
        // Delegar al controlador de productos (CRUD completo)
        require_once __DIR__ . '/api/products.php';
        break;

    // Aquí puedes agregar más recursos en el futuro:
    // case 'clientes':
    //     require_once __DIR__ . '/api/clientes.php';
    //     break;

    case '':
        // Ruta raíz — bienvenida
        http_response_code(200);
        echo json_encode([
            'mensaje'   => 'API REST JWT funcionando correctamente.',
            'usuario'   => $tokenPayload->username,
            'recursos'  => ['products'],
            'ejemplos'  => [
                'GET todos'    => 'GET  /index.php?resource=products',
                'GET uno'      => 'GET  /index.php?resource=products&id=1',
                'POST crear'   => 'POST /index.php?resource=products',
                'PUT editar'   => 'PUT  /index.php?resource=products&id=1',
                'DELETE borrar'=> 'DELETE /index.php?resource=products&id=1',
            ]
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode([
            'error'    => "Recurso '$resource' no encontrado.",
            'recursos' => ['products']
        ]);
}
