-- ============================================
-- PROFIT GYM - Base de datos
-- ============================================

CREATE DATABASE IF NOT EXISTS profit_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE profit_gym;

-- ============================================
-- Tabla: usuarios (dueño y recepcionistas)
-- ============================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('dueño', 'recepcionista') NOT NULL DEFAULT 'recepcionista',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabla: socios
-- ============================================
CREATE TABLE socios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    email VARCHAR(150),
    fecha_nacimiento DATE,
    tipo_socio ENUM('regular', 'universitario') NOT NULL DEFAULT 'regular',
    monto_cuota DECIMAL(10,2) NOT NULL DEFAULT 30000.00,
    estado_pago ENUM('al_dia', 'pendiente', 'vencido') NOT NULL DEFAULT 'pendiente',
    fecha_vencimiento DATE,
    foto VARCHAR(255),
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabla: pagos
-- ============================================
CREATE TABLE pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    socio_id INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('mercadopago', 'efectivo') NOT NULL,
    estado ENUM('pendiente', 'completado', 'fallido') NOT NULL DEFAULT 'pendiente',
    referencia_mp VARCHAR(255),
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE
);

-- ============================================
-- Tabla: asistencias
-- ============================================
CREATE TABLE asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    socio_id INT NOT NULL,
    recepcionista_id INT,
    tipo_registro ENUM('kiosk', 'recepcionista') NOT NULL DEFAULT 'kiosk',
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE,
    FOREIGN KEY (recepcionista_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- ============================================
-- Datos iniciales: usuario dueño
-- ============================================
INSERT INTO usuarios (nombre, apellido, usuario, password, rol) VALUES
('Admin', 'Gimnasio', 'admin', '$2y$10$YourHashedPasswordHere', 'dueño');

-- ============================================
-- Datos de prueba: socios
-- ============================================
INSERT INTO socios (nombre, apellido, dni, telefono, email, tipo_socio, monto_cuota, estado_pago, fecha_vencimiento) VALUES
('Juan', 'Pérez', '12345678', '+5491112345678', 'juan@email.com', 'regular', 30000.00, 'al_dia', '2026-08-14'),
('María', 'García', '87654321', '+5491187654321', 'maria@email.com', 'universitario', 25000.00, 'al_dia', '2026-08-14'),
('Carlos', 'López', '11223344', '+5491122334455', 'carlos@email.com', 'regular', 30000.00, 'vencido', '2026-06-15');
