<?php
// =====================================================
// ARCHIVO DE CONFIGURACIÓN - NO SUBIR AL REPOSITORIO
// =====================================================

// Base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // cambia si tu usuario es diferente
define('DB_PASS', '');           // cambia si tienes contraseña
define('DB_NAME', 'api_lab');

// Clave secreta JWT - debe ser larga y difícil de adivinar
define('JWT_SECRET_KEY', 'mi_clave_super_secreta_2026_laboratorio');

// Tiempo de expiración del token (en segundos): 1 hora
define('JWT_EXPIRATION', 3600);
