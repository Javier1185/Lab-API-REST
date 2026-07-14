<?php
namespace App;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

/**
 * AuthService - Guardián de la API
 * Genera y valida tokens JWT usando firebase/php-jwt
 */
class AuthService
{
    private string $secretKey;
    private int $expiration;

    public function __construct()
    {
        $this->secretKey = JWT_SECRET_KEY;
        $this->expiration = JWT_EXPIRATION;
    }

    /**
     * Genera un token JWT para el usuario autenticado
     */
    public function generarToken(int $userId, string $username): string
    {
        $ahora = time();

        $payload = [
            'iss' => 'api_lab',          // emisor
            'iat' => $ahora,             // fecha de creación
            'exp' => $ahora + $this->expiration, // fecha de expiración
            'data' => [
                'id'       => $userId,
                'username' => $username
            ]
        ];

        return JWT::encode($payload, $this->secretKey, 'HS256');
    }

    /**
     * Valida el token JWT del encabezado Authorization
     * Retorna el payload decodificado o lanza excepción
     */
    public function validarToken(): object
    {
        $headers = getallheaders();

        // Buscar el token en el header Authorization: Bearer <token>
        if (!isset($headers['Authorization']) && !isset($headers['authorization'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Token no proporcionado']);
            exit();
        }

        $authHeader = $headers['Authorization'] ?? $headers['authorization'];
        $partes = explode(' ', $authHeader);

        if (count($partes) !== 2 || strtolower($partes[0]) !== 'bearer') {
            http_response_code(401);
            echo json_encode(['error' => 'Formato de token inválido. Use: Bearer <token>']);
            exit();
        }

        $token = $partes[1];

        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            return $decoded;
        } catch (ExpiredException $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token expirado. Inicie sesión nuevamente']);
            exit();
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido: ' . $e->getMessage()]);
            exit();
        }
    }
}
