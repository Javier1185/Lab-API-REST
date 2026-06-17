<?php
// ============================================================
// src/AuthService.php — Actividad 1: El Guardián JWT
// Centraliza TODA la lógica de autenticación
// ============================================================

namespace App;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;

class AuthService {

    private string $secretKey;
    private string $algorithm = 'HS256';
    private int    $expireIn  = 3600; // token válido por 1 hora (segundos)

    public function __construct() {
        // Leer la clave desde .env (ya cargado en connection.php o index.php)
        $this->secretKey = $_ENV['JWT_SECRET_KEY'] ?? 'clave_por_defecto_insegura';
    }

    // ----------------------------------------------------------
    // Genera un token JWT para el usuario que inició sesión
    // ----------------------------------------------------------
    public function generarToken(int $userId, string $username): string {
        $ahora = time();

        $payload = [
            'iss' => 'laboratorio_jwt',   // issuer (emisor)
            'iat' => $ahora,              // issued at (emitido en)
            'exp' => $ahora + $this->expireIn, // expiration (expiración)
            'sub' => $userId,             // subject (ID del usuario)
            'username' => $username
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    // ----------------------------------------------------------
    // Valida el token que llega en el header Authorization
    // Retorna el payload decodificado o lanza una excepción
    // ----------------------------------------------------------
    public function validarToken(): object {
        // Leer el header: Authorization: Bearer <token>
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            http_response_code(401);
            echo json_encode(['error' => 'Token no proporcionado. Acceso denegado.']);
            exit;
        }

        $token = substr($authHeader, 7); // quitar "Bearer "

        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, $this->algorithm));
            return $decoded;
        } catch (ExpiredException $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token expirado. Inicia sesión nuevamente.']);
            exit;
        } catch (SignatureInvalidException $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido. Firma incorrecta.']);
            exit;
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido: ' . $e->getMessage()]);
            exit;
        }
    }
}
