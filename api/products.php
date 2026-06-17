<?php
// ============================================================
// api/products.php — Actividad 4: CRUD Seguro de Productos
// Este archivo NO valida el token directamente.
// El token ya fue validado en index.php (Front Controller).
// ============================================================

require_once __DIR__ . '/../db/connection.php';

header('Content-Type: application/json');

$conn   = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    // ----------------------------------------------------------
    // GET — Listar todos los productos O uno por ID
    // GET /index.php?resource=products
    // GET /index.php?resource=products&id=3
    // ----------------------------------------------------------
    case 'GET':
        if ($id) {
            // Obtener un producto específico
            $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                http_response_code(404);
                echo json_encode(['error' => "Producto con id=$id no encontrado."]);
                break;
            }

            $producto = $result->fetch_assoc();
            http_response_code(200);
            echo json_encode($producto);
            $stmt->close();
        } else {
            // Listar todos los productos
            $result = $conn->query("SELECT * FROM productos ORDER BY id ASC");
            $productos = [];
            while ($row = $result->fetch_assoc()) {
                $productos[] = $row;
            }

            http_response_code(200);
            echo json_encode([
                'total'     => count($productos),
                'productos' => $productos
            ]);
        }
        break;

    // ----------------------------------------------------------
    // POST — Crear un nuevo producto
    // Body JSON: {"codigo":"A001","producto":"Mouse","precio":10.50,"cantidad":5}
    // ----------------------------------------------------------
    case 'POST':
        $body = json_decode(file_get_contents('php://input'), true);

        // Validar campos requeridos
        if (empty($body['codigo']) || empty($body['producto']) ||
            !isset($body['precio'])  || !isset($body['cantidad'])) {
            http_response_code(400);
            echo json_encode([
                'error'    => 'Campos requeridos: codigo, producto, precio, cantidad.',
                'recibido' => $body
            ]);
            break;
        }

        $codigo   = trim($body['codigo']);
        $producto = trim($body['producto']);
        $precio   = (float)$body['precio'];
        $cantidad = (int)$body['cantidad'];

        if ($precio <= 0 || $cantidad < 0) {
            http_response_code(400);
            echo json_encode(['error' => 'precio debe ser > 0 y cantidad >= 0.']);
            break;
        }

        $stmt = $conn->prepare(
            "INSERT INTO productos (codigo, producto, precio, cantidad) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param('ssdi', $codigo, $producto, $precio, $cantidad);

        if ($stmt->execute()) {
            $nuevoId = $conn->insert_id;
            http_response_code(201); // 201 Created
            echo json_encode([
                'mensaje'  => 'Producto creado correctamente.',
                'id'       => $nuevoId,
                'producto' => compact('codigo', 'producto', 'precio', 'cantidad')
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al insertar el producto.']);
        }
        $stmt->close();
        break;

    // ----------------------------------------------------------
    // PUT — Actualizar un producto existente
    // PUT /index.php?resource=products&id=3
    // Body JSON: {"codigo":"A001","producto":"Mouse Gamer","precio":25.00,"cantidad":10}
    // ----------------------------------------------------------
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Se requiere el parámetro id. Ej: ?resource=products&id=3']);
            break;
        }

        $body = json_decode(file_get_contents('php://input'), true);

        if (empty($body['codigo']) || empty($body['producto']) ||
            !isset($body['precio'])  || !isset($body['cantidad'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Campos requeridos: codigo, producto, precio, cantidad.']);
            break;
        }

        // Verificar que el producto existe
        $check = $conn->prepare("SELECT id FROM productos WHERE id = ?");
        $check->bind_param('i', $id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => "Producto con id=$id no encontrado."]);
            $check->close();
            break;
        }
        $check->close();

        $codigo   = trim($body['codigo']);
        $producto = trim($body['producto']);
        $precio   = (float)$body['precio'];
        $cantidad = (int)$body['cantidad'];

        $stmt = $conn->prepare(
            "UPDATE productos SET codigo=?, producto=?, precio=?, cantidad=? WHERE id=?"
        );
        $stmt->bind_param('ssdii', $codigo, $producto, $precio, $cantidad, $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode([
                'mensaje'  => "Producto id=$id actualizado correctamente.",
                'producto' => compact('id', 'codigo', 'producto', 'precio', 'cantidad')
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al actualizar el producto.']);
        }
        $stmt->close();
        break;

    // ----------------------------------------------------------
    // DELETE — Eliminar un producto
    // DELETE /index.php?resource=products&id=3
    // ----------------------------------------------------------
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Se requiere el parámetro id. Ej: ?resource=products&id=3']);
            break;
        }

        // Verificar que el producto existe
        $check = $conn->prepare("SELECT id, producto FROM productos WHERE id = ?");
        $check->bind_param('i', $id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => "Producto con id=$id no encontrado."]);
            $check->close();
            break;
        }
        $productoEliminado = $result->fetch_assoc();
        $check->close();

        $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->bind_param('i', $id);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode([
                'mensaje'   => "Producto eliminado correctamente.",
                'eliminado' => $productoEliminado
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar el producto.']);
        }
        $stmt->close();
        break;

    // ----------------------------------------------------------
    // Método no permitido
    // ----------------------------------------------------------
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método HTTP no permitido.']);
}

$conn->close();
