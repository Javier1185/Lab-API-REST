<?php
// ============================================================
// login.php — Actividad 2: Registro, Login y Hashing de Contraseñas
// Rutas:
//   POST /login.php?action=login      → iniciar sesión
//   POST /login.php?action=registro   → registrar nuevo usuario
//   GET  /login.php?action=crear_admin → crea el usuario admin (solo 1 vez)
// ============================================================

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db/connection.php';

use App\AuthService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';
$auth   = new AuthService();
$conn   = getConnection();

switch ($action) {

    // ----------------------------------------------------------
    // CREAR ADMIN — Solo usar UNA VEZ para crear el usuario inicial
    // Acceder desde el navegador: http://localhost/EJEMPLOTOKENS/login.php?action=crear_admin
    // ----------------------------------------------------------
    case 'crear_admin':
        $username = 'admin';
        $password = 'admin123';
        // Actividad 2: password_hash con PASSWORD_BCRYPT
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("INSERT INTO usuarios (username, password) VALUES (?, ?)
                                ON DUPLICATE KEY UPDATE password = VALUES(password)");
        $stmt->bind_param('ss', $username, $hash);

        if ($stmt->execute()) {
            echo json_encode([
                'mensaje'  => 'Usuario admin creado/actualizado correctamente.',
                'username' => $username,
                'nota'     => 'Contraseña: admin123 (guardada con bcrypt)'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'No se pudo crear el usuario admin.']);
        }
        $stmt->close();
        break;

    // ----------------------------------------------------------
    // LOGIN — Recibe JSON: {"username":"admin","password":"admin123"}
    // ----------------------------------------------------------
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido. Usa POST.']);
            break;
        }

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['username']) || empty($body['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'username y password son requeridos.']);
            break;
        }

        $username = trim($body['username']);
        $password = trim($body['password']);

        // Buscar usuario en la base de datos
        $stmt = $conn->prepare("SELECT id, username, password FROM usuarios WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciales incorrectas.']);
            $stmt->close();
            break;
        }

        $user = $result->fetch_assoc();
        $stmt->close();

        // Actividad 2: password_verify compara texto plano vs hash bcrypt
        if (!password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciales incorrectas.']);
            break;
        }

        // Credenciales correctas → generar token
        $token = $auth->generarToken((int)$user['id'], $user['username']);

        http_response_code(200);
        echo json_encode([
            'mensaje'  => 'Login exitoso.',
            'token'    => $token,
            'tipo'     => 'Bearer',
            'expira_en'=> '3600 segundos (1 hora)',
            'uso'      => 'Agrega el header: Authorization: Bearer ' . $token
        ]);
        break;

    // ----------------------------------------------------------
    // REGISTRO — Recibe JSON: {"username":"nuevo","password":"clave"}
    // ----------------------------------------------------------
    case 'registro':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido. Usa POST.']);
            break;
        }

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['username']) || empty($body['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'username y password son requeridos.']);
            break;
        }

        $username = trim($body['username']);
        $password = trim($body['password']);

        if (strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'La contraseña debe tener al menos 6 caracteres.']);
            break;
        }

        // Verificar que el username no exista
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'El username ya está en uso.']);
            $stmt->close();
            break;
        }
        $stmt->close();

        // Actividad 2: guardar contraseña hasheada con bcrypt
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO usuarios (username, password) VALUES (?, ?)");
        $stmt->bind_param('ss', $username, $hash);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                'mensaje'  => 'Usuario registrado correctamente.',
                'username' => $username
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al registrar el usuario.']);
        }
        $stmt->close();
        break;

    default:
        http_response_code(400);
        echo json_encode([
            'error'    => 'Acción no válida.',
            'acciones' => ['login', 'registro', 'crear_admin']
        ]);
}

$conn->close();
