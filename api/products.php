<?php
// Este archivo es invocado desde index.php que ya validó el token JWT

require_once __DIR__ . '/../config.php';

// Conexión a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión: ' . $conn->connect_error]);
    exit();
}

$metodo = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) && $_GET['id'] !== '' ? (int)$_GET['id'] : null;

// =====================================================
// SWITCH por método HTTP
// =====================================================
switch ($metodo) {

    // --------------------------------------------------
    // GET - Consultar productos
    // --------------------------------------------------
    case 'GET':
        if ($id) {
            // Obtener un producto por ID
            $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado->num_rows === 0) {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
            } else {
                http_response_code(200);
                echo json_encode($resultado->fetch_assoc());
            }
            $stmt->close();
        } else {
            // Obtener todos los productos
            $resultado = $conn->query("SELECT * FROM productos ORDER BY id ASC");
            $productos = [];

            while ($fila = $resultado->fetch_assoc()) {
                $productos[] = $fila;
            }

            http_response_code(200);
            echo json_encode([
                'total'     => count($productos),
                'productos' => $productos
            ]);
        }
        break;

    // --------------------------------------------------
    // POST - Crear producto
    // --------------------------------------------------
    case 'POST':
        $body = json_decode(file_get_contents('php://input'), true);

        // Validar campos requeridos
        if (!isset($body['codigo'], $body['producto'], $body['precio'], $body['cantidad'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Campos requeridos: codigo, producto, precio, cantidad']);
            break;
        }

        $codigo   = trim($body['codigo']);
        $producto = trim($body['producto']);
        $precio   = (float)$body['precio'];
        $cantidad = (int)$body['cantidad'];

        // Validaciones básicas
        if ($precio < 0 || $cantidad < 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Precio y cantidad no pueden ser negativos']);
            break;
        }

        $stmt = $conn->prepare(
            "INSERT INTO productos (codigo, producto, precio, cantidad) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssdi", $codigo, $producto, $precio, $cantidad);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                'mensaje' => 'Producto creado exitosamente',
                'id'      => $conn->insert_id
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al crear producto: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    // --------------------------------------------------
    // PUT - Actualizar producto
    // --------------------------------------------------
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Se requiere el ID del producto en la URL. Ej: /api/products/1']);
            break;
        }

        $body = json_decode(file_get_contents('php://input'), true);

        if (!isset($body['codigo'], $body['producto'], $body['precio'], $body['cantidad'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Campos requeridos: codigo, producto, precio, cantidad']);
            break;
        }

        $codigo   = trim($body['codigo']);
        $producto = trim($body['producto']);
        $precio   = (float)$body['precio'];
        $cantidad = (int)$body['cantidad'];

        // Verificar que el producto existe
        $check = $conn->prepare("SELECT id FROM productos WHERE id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            $check->close();
            break;
        }
        $check->close();

        $stmt = $conn->prepare(
            "UPDATE productos SET codigo = ?, producto = ?, precio = ?, cantidad = ? WHERE id = ?"
        );
        $stmt->bind_param("ssdii", $codigo, $producto, $precio, $cantidad, $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['mensaje' => 'Producto actualizado correctamente']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al actualizar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    // --------------------------------------------------
    // DELETE - Eliminar producto
    // --------------------------------------------------
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Se requiere el ID del producto en la URL. Ej: /api/products/1']);
            break;
        }

        // Verificar que existe
        $check = $conn->prepare("SELECT id FROM productos WHERE id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            $check->close();
            break;
        }
        $check->close();

        $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(['mensaje' => 'Producto eliminado correctamente']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    // --------------------------------------------------
    // Método no permitido
    // --------------------------------------------------
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método HTTP no permitido']);
        break;
}

$conn->close();
