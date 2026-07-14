<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

use App\AuthService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido. Use POST']);
    exit();
}

// Leer body JSON
$body = json_decode(file_get_contents('php://input'), true);

if (!isset($body['username']) || !isset($body['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Se requiere username y password']);
    exit();
}

$username = trim($body['username']);
$password = trim($body['password']);

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit();
}

// Buscar usuario (consulta preparada para evitar SQL Injection)
$stmt = $conn->prepare("SELECT id, username, password FROM usuarios WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Credenciales incorrectas']);
    $stmt->close();
    $conn->close();
    exit();
}

$usuario = $resultado->fetch_assoc();

//  Actividad 2: Verificar contraseña con password_verify()
if (!password_verify($password, $usuario['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Credenciales incorrectas']);
    $stmt->close();
    $conn->close();
    exit();
}

$stmt->close();
$conn->close();

// Generar token JWT
$authService = new AuthService();
$token = $authService->generarToken($usuario['id'], $usuario['username']);

http_response_code(200);
echo json_encode([
    'mensaje' => 'Login exitoso',
    'token'   => $token,
    'expira_en' => JWT_EXPIRATION . ' segundos'
]);
