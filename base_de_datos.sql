-- Script de creación de la base de datos para el directorio online
CREATE DATABASE IF NOT EXISTS directorio;
USE directorio;

-- Tabla de categorías
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL
);

-- Tabla de planes
CREATE TABLE planes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    descripcion TEXT,
    fotos_max INT NOT NULL,
    permite_reseñas BOOLEAN NOT NULL,
    permite_mapa BOOLEAN NOT NULL,
    destacado BOOLEAN NOT NULL
);

-- Tabla de usuarios (clientes)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    es_admin BOOLEAN NOT NULL DEFAULT 0,
    plan_id INT,
    FOREIGN KEY (plan_id) REFERENCES planes(id)
);

-- Tabla de negocios
CREATE TABLE negocios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    direccion VARCHAR(255),
    telefono VARCHAR(30),
    whatsapp VARCHAR(30),
    horario VARCHAR(100),
    email VARCHAR(100),
    sitio_web VARCHAR(100),
    categoria_id INT,
    usuario_id INT,
    plan_id INT,
    destacado BOOLEAN DEFAULT 0,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (plan_id) REFERENCES planes(id)
);

-- Tabla de fotos de negocios
CREATE TABLE fotos_negocio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    negocio_id INT,
    url VARCHAR(255),
    FOREIGN KEY (negocio_id) REFERENCES negocios(id)
);

-- Tabla de reservas/contactos
CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    negocio_id INT,
    nombre VARCHAR(100),
    email VARCHAR(100),
    mensaje TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (negocio_id) REFERENCES negocios(id)
);

-- Tabla de reseñas (solo para planes que lo permiten)
CREATE TABLE resenas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    negocio_id INT,
    calificacion INT CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (negocio_id) REFERENCES negocios(id)
);

-- Tabla de mensajes para solicitudes de planes y otros mensajes generales
CREATE TABLE mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(50) NOT NULL DEFAULT 'solicitud_plan', -- 'solicitud_plan', 'contacto_general', etc.
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(30),
    plan_interes VARCHAR(50), -- Para solicitudes de planes
    nombre_negocio VARCHAR(100), -- Para solicitudes de planes
    asunto VARCHAR(200),
    mensaje TEXT NOT NULL,
    leido BOOLEAN DEFAULT 0,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Crear índices para mejorar el rendimiento
CREATE INDEX idx_mensajes_tipo ON mensajes(tipo);
CREATE INDEX idx_mensajes_fecha ON mensajes(fecha);
CREATE INDEX idx_mensajes_leido ON mensajes(leido);

-- Insertar categorías iniciales
INSERT INTO categorias (nombre) VALUES ('Restaurantes'), ('Hoteles'), ('Servicios'), ('Miradores'), ('Salud');

-- Insertar planes iniciales
INSERT INTO planes (nombre, precio, descripcion, fotos_max, permite_reseñas, permite_mapa, destacado) VALUES
('Básico', 50000, '1 foto del negocio, sin reseñas, sin mapa, aparece en buscador', 1, 0, 0, 0),
('Estándar', 100000, 'Hasta 3 fotos, reseñas, mapa, aparece en buscador', 3, 1, 1, 0),
('Premium', 150000, 'Perfil destacado en carrusel, perfil completo, cupones/promos', 5, 1, 1, 1); 