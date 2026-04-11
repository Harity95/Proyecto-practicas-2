CREATE DATABASE IF NOT EXISTS estacionamiento_donpepe;
USE estacionamiento_donpepe;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('admin', 'operador') DEFAULT 'operador',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de cocheras
CREATE TABLE IF NOT EXISTS cocheras (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero INT NOT NULL,
    tipo_vehiculo ENUM('moto', 'auto', 'camioneta') NOT NULL,
    estado ENUM('libre', 'ocupada') DEFAULT 'libre',
    UNIQUE KEY (numero, tipo_vehiculo)
);

-- Tabla de registros
CREATE TABLE IF NOT EXISTS registros (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cochera_id INT,
    patente VARCHAR(20) NOT NULL,
    tipo_vehiculo ENUM('moto', 'auto', 'camioneta') NOT NULL,
    hora_entrada DATETIME NOT NULL,
    hora_salida DATETIME NULL,
    tiempo_minutos INT NULL,
    tarifa_cobrada DECIMAL(10,2) NULL,
    pagado BOOLEAN DEFAULT FALSE,
    usuario_entrada_id INT,
    usuario_salida_id INT,
    FOREIGN KEY (cochera_id) REFERENCES cocheras(id),
    FOREIGN KEY (usuario_entrada_id) REFERENCES usuarios(id),
    FOREIGN KEY (usuario_salida_id) REFERENCES usuarios(id),
    INDEX idx_cochera_activo (cochera_id, hora_salida),
    INDEX idx_fecha (hora_entrada, hora_salida)
);

-- Tabla de precios
CREATE TABLE IF NOT EXISTS precios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tipo_vehiculo ENUM('moto', 'auto', 'camioneta') NOT NULL UNIQUE,
    precio_por_hora DECIMAL(10,2) NOT NULL,
    precio_fraccion DECIMAL(10,2) NOT NULL COMMENT 'Precio por cada 30 minutos',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insertar usuario administrador y operador (password: admin123)
-- Hash correcto para la contraseña "admin123"
INSERT INTO usuarios (usuario, password, nombre, rol) VALUES
('admin', '$2y$10$D7p9oPxeSvTWsSrABXPu9OrKM3V74AyP.0qBtb8NyAJnT1O7IPuNK', 'Administrador', 'admin'),
('operador1', '$2y$10$D7p9oPxeSvTWsSrABXPu9OrKM3V74AyP.0qBtb8NyAJnT1O7IPuNK', 'Operador 1', 'operador');

-- Insertar las cocheras
INSERT INTO cocheras (numero, tipo_vehiculo) VALUES
-- Motos (1-8)
(1, 'moto'), (2, 'moto'), (3, 'moto'), (4, 'moto'),
(5, 'moto'), (6, 'moto'), (7, 'moto'), (8, 'moto'),
-- Autos (9-14)
(9, 'auto'), (10, 'auto'), (11, 'auto'), 
(12, 'auto'), (13, 'auto'), (14, 'auto'),
-- Camionetas (15-20)
(15, 'camioneta'), (16, 'camioneta'), (17, 'camioneta'),
(18, 'camioneta'), (19, 'camioneta'), (20, 'camioneta');

-- Insertar precios por defecto
INSERT INTO precios (tipo_vehiculo, precio_por_hora, precio_fraccion) VALUES
('moto', 50.00, 30.00),
('auto', 100.00, 60.00),
('camioneta', 150.00, 90.00);