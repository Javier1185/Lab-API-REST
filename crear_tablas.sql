-- ============================================================
-- Script SQL para el Laboratorio JWT API
-- Universidad Tecnológica - Desarrollo de Software VII
-- Instructor: Ing. Irina Fong
-- ============================================================

-- Crear la base de datos si no existe
CREATE DATABASE IF NOT EXISTS laboratorio_jwt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laboratorio_jwt;

-- Tabla de productos (ya la tienes, se incluye por referencia)
CREATE TABLE IF NOT EXISTS productos (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    codigo   VARCHAR(20)     NOT NULL,
    producto VARCHAR(100)    NOT NULL,
    precio   DECIMAL(10,2)   NOT NULL,
    cantidad INT             NOT NULL
);

-- Tabla de usuarios para autenticación JWT
-- IMPORTANTE: las contraseñas se guardan con bcrypt (password_hash)
CREATE TABLE IF NOT EXISTS usuarios (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,   -- hash bcrypt, NUNCA texto plano
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- Insertar usuario admin con contraseña hasheada
-- Contraseña en texto plano: admin123
-- El hash fue generado con: password_hash('admin123', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO usuarios (username, password) VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
)
ON DUPLICATE KEY UPDATE username = username;
-- Nota: el hash de arriba corresponde a 'password'.
-- Para usar 'admin123', ejecuta login.php?action=crear_admin desde el navegador.
