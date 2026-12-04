-- =====================================================
-- BASE DE DATOS COMPLETA: adopcion_mascotas
-- Sistema de adopción de mascotas (ADOPTAPETS)
--
-- Ejecutar este archivo una sola vez, de principio a fin.
-- Contiene: tablas, datos de prueba, funciones, procedimientos y triggers.
-- Las consultas de ejemplo están aparte, en 2_Consultas.sql.
-- =====================================================

-- =====================================================
-- PARTE 1. CREACIÓN DE LA BASE DE DATOS Y LAS 19 TABLAS
-- =====================================================

-- =====================================================
-- 3. CREACIÓN DE LA BASE DE DATOS: adopcion_mascotas
-- =====================================================
CREATE DATABASE IF NOT EXISTS `adopcion_mascotas` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `adopcion_mascotas`;
SET FOREIGN_KEY_CHECKS=0;

-- Tabla `persona`
DROP TABLE IF EXISTS `persona`;
CREATE TABLE `persona` (
  `id_persona` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo_electronico` varchar(150) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_persona`),
  UNIQUE KEY `correo_electronico` (`correo_electronico`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `adoptante`
DROP TABLE IF EXISTS `adoptante`;
CREATE TABLE `adoptante` (
  `id_persona` int(11) NOT NULL,
  `ocupacion` varchar(100) DEFAULT NULL,
  `tipo_vivienda` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_persona`),
  CONSTRAINT `fk_adoptante_persona` FOREIGN KEY (`id_persona`) REFERENCES `persona` (`id_persona`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `especialidad`
DROP TABLE IF EXISTS `especialidad`;
CREATE TABLE `especialidad` (
  `id_especialidad` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id_especialidad`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `veterinario`
DROP TABLE IF EXISTS `veterinario`;
CREATE TABLE `veterinario` (
  `id_persona` int(11) NOT NULL,
  `id_especialidad` int(11) DEFAULT NULL,
  `numero_tarjeta_profesional` varchar(50) NOT NULL,
  PRIMARY KEY (`id_persona`),
  UNIQUE KEY `numero_tarjeta_profesional` (`numero_tarjeta_profesional`),
  KEY `fk_veterinario_especialidad` (`id_especialidad`),
  CONSTRAINT `fk_veterinario_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`),
  CONSTRAINT `fk_veterinario_persona` FOREIGN KEY (`id_persona`) REFERENCES `persona` (`id_persona`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `rescatista`
DROP TABLE IF EXISTS `rescatista`;
CREATE TABLE `rescatista` (
  `id_persona` int(11) NOT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `zona_cobertura` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_persona`),
  CONSTRAINT `fk_rescatista_persona` FOREIGN KEY (`id_persona`) REFERENCES `persona` (`id_persona`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `fundacion`
DROP TABLE IF EXISTS `fundacion`;
CREATE TABLE `fundacion` (
  `id_fundacion` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `nit` varchar(50) NOT NULL,
  `representante_legal` varchar(150) DEFAULT NULL,
  `correo_electronico` varchar(150) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  `pagina_web` varchar(200) DEFAULT NULL,
  `estado` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_fundacion`),
  UNIQUE KEY `nit` (`nit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `mascota`
DROP TABLE IF EXISTS `mascota`;
CREATE TABLE `mascota` (
  `id_mascota` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `especie` varchar(50) DEFAULT NULL,
  `raza` varchar(100) DEFAULT NULL,
  `edad` int(11) DEFAULT NULL,
  `sexo` varchar(10) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `tamano` varchar(20) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `estado_salud` varchar(100) DEFAULT NULL,
  `esterilizado` tinyint(1) DEFAULT 0,
  `fecha_rescate` date DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `id_rescatista` int(11) DEFAULT NULL,
  `id_fundacion` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_mascota`),
  KEY `fk_mascota_rescatista` (`id_rescatista`),
  KEY `fk_mascota_fundacion` (`id_fundacion`),
  CONSTRAINT `fk_mascota_fundacion` FOREIGN KEY (`id_fundacion`) REFERENCES `fundacion` (`id_fundacion`),
  CONSTRAINT `fk_mascota_rescatista` FOREIGN KEY (`id_rescatista`) REFERENCES `rescatista` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `motivo`
DROP TABLE IF EXISTS `motivo`;
CREATE TABLE `motivo` (
  `id_motivo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id_motivo`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `permiso`
DROP TABLE IF EXISTS `permiso`;
CREATE TABLE `permiso` (
  `id_permiso` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `modulo` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_permiso`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `rol`
DROP TABLE IF EXISTS `rol`;
CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `rol_permiso`
DROP TABLE IF EXISTS `rol_permiso`;
CREATE TABLE `rol_permiso` (
  `id_rol` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL,
  PRIMARY KEY (`id_rol`,`id_permiso`),
  KEY `fk_rolpermiso_permiso` (`id_permiso`),
  CONSTRAINT `fk_rolpermiso_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permiso` (`id_permiso`) ON DELETE CASCADE,
  CONSTRAINT `fk_rolpermiso_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `usuario`
DROP TABLE IF EXISTS `usuario`;
CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `id_persona` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `estado` varchar(20) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `ultimo_acceso` datetime DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  KEY `fk_usuario_persona` (`id_persona`),
  CONSTRAINT `fk_usuario_persona` FOREIGN KEY (`id_persona`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `usuario_rol`
DROP TABLE IF EXISTS `usuario_rol`;
CREATE TABLE `usuario_rol` (
  `id_usuario` int(11) NOT NULL,
  `id_rol` int(11) NOT NULL,
  PRIMARY KEY (`id_usuario`,`id_rol`),
  KEY `fk_usuariorol_rol` (`id_rol`),
  CONSTRAINT `fk_usuariorol_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE,
  CONSTRAINT `fk_usuariorol_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `publicacion`
DROP TABLE IF EXISTS `publicacion`;
CREATE TABLE `publicacion` (
  `id_publicacion` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_publicacion` datetime DEFAULT current_timestamp(),
  `estado` varchar(30) DEFAULT NULL,
  `fotografia_principal` varchar(255) DEFAULT NULL,
  `id_mascota` int(11) NOT NULL,
  PRIMARY KEY (`id_publicacion`),
  KEY `fk_publicacion_mascota` (`id_mascota`),
  CONSTRAINT `fk_publicacion_mascota` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `solicitud_adopcion`
DROP TABLE IF EXISTS `solicitud_adopcion`;
CREATE TABLE `solicitud_adopcion` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_solicitud` datetime DEFAULT current_timestamp(),
  `estado` varchar(30) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `id_adoptante` int(11) NOT NULL,
  `id_publicacion` int(11) NOT NULL,
  PRIMARY KEY (`id_solicitud`),
  KEY `fk_solicitud_adoptante` (`id_adoptante`),
  KEY `fk_solicitud_publicacion` (`id_publicacion`),
  CONSTRAINT `fk_solicitud_adoptante` FOREIGN KEY (`id_adoptante`) REFERENCES `adoptante` (`id_persona`),
  CONSTRAINT `fk_solicitud_publicacion` FOREIGN KEY (`id_publicacion`) REFERENCES `publicacion` (`id_publicacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `resultado_entrevista`
DROP TABLE IF EXISTS `resultado_entrevista`;
CREATE TABLE `resultado_entrevista` (
  `id_resultado_entrevista` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id_resultado_entrevista`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `proceso_adopcion`
DROP TABLE IF EXISTS `proceso_adopcion`;
CREATE TABLE `proceso_adopcion` (
  `id_proceso` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_finalizacion` date DEFAULT NULL,
  `estado` varchar(30) DEFAULT NULL,
  `id_resultado_entrevista` int(11) DEFAULT NULL,
  `visita_domiciliaria` tinyint(1) DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `id_solicitud` int(11) NOT NULL,
  PRIMARY KEY (`id_proceso`),
  KEY `fk_proceso_resultado` (`id_resultado_entrevista`),
  KEY `fk_proceso_solicitud` (`id_solicitud`),
  CONSTRAINT `fk_proceso_resultado` FOREIGN KEY (`id_resultado_entrevista`) REFERENCES `resultado_entrevista` (`id_resultado_entrevista`),
  CONSTRAINT `fk_proceso_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_adopcion` (`id_solicitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `historial_adopcion`
DROP TABLE IF EXISTS `historial_adopcion`;
CREATE TABLE `historial_adopcion` (
  `id_historial` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_adopcion` date DEFAULT NULL,
  `estado_final` varchar(30) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `id_proceso` int(11) NOT NULL,
  PRIMARY KEY (`id_historial`),
  KEY `fk_historial_proceso` (`id_proceso`),
  CONSTRAINT `fk_historial_proceso` FOREIGN KEY (`id_proceso`) REFERENCES `proceso_adopcion` (`id_proceso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla `registro_clinico`
DROP TABLE IF EXISTS `registro_clinico`;
CREATE TABLE `registro_clinico` (
  `id_registro` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_atencion` datetime DEFAULT current_timestamp(),
  `id_motivo` int(11) NOT NULL,
  `diagnostico` text DEFAULT NULL,
  `tratamiento` text DEFAULT NULL,
  `medicamentos` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `id_mascota` int(11) NOT NULL,
  `id_veterinario` int(11) NOT NULL,
  PRIMARY KEY (`id_registro`),
  KEY `fk_registro_motivo` (`id_motivo`),
  KEY `fk_registro_mascota` (`id_mascota`),
  KEY `fk_registro_veterinario` (`id_veterinario`),
  CONSTRAINT `fk_registro_mascota` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`),
  CONSTRAINT `fk_registro_motivo` FOREIGN KEY (`id_motivo`) REFERENCES `motivo` (`id_motivo`),
  CONSTRAINT `fk_registro_veterinario` FOREIGN KEY (`id_veterinario`) REFERENCES `veterinario` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS=1;

-- =====================================================
-- PARTE 2. CARGA DE DATOS DE PRUEBA
-- =====================================================

-- =====================================================
-- 1. CARGA DE DATOS
-- (ejecutar después de 3_Creacion_Base_Datos.sql)
-- =====================================================
USE `adopcion_mascotas`;
SET FOREIGN_KEY_CHECKS=0;

-- Datos de `persona`
INSERT INTO `persona` VALUES
(1,'Carlos','Ramírez','carlos.ramirez@mail.com','3101112233','Calle 10 #5-20','Bogotá'),
(2,'Ana','Torres','ana.torres@mail.com','3102223344','Cra 15 #8-40','Bogotá'),
(3,'Luis','Fernández','luis.fernandez@mail.com','3103334455','Av. 68 #22-11','Cali'),
(4,'María','Gómez','maria.gomez@mail.com','3104445566','Calle 50 #10-15','Bogotá'),
(5,'Jorge','Pérez','jorge.perez@mail.com','3105556677','Cra 30 #40-12','Medellín'),
(6,'Laura','Díaz','laura.diaz@mail.com','3106667788','Calle 80 #14-22','Bogotá'),
(7,'Andrés','Muñoz','andres.munoz@mail.com','3107778899','Cra 45 #12-08','Cali'),
(8,'Camila','Rojas','camila.rojas@mail.com','3108889900','Calle 27 #9-33','Bogotá'),
(9,'Diego','Herrera','diego.herrera@mail.com','3109990011','Cra 70 #33-19','Medellín'),
(10,'Valentina','Castro','valentina.castro@mail.com','3110001122','Calle 100 #18-25','Bogotá'),
(11,'Sofía','López','sofia.lopez@mail.com','3111112233','Cra 7 #60-45','Bogotá');

-- Datos de `adoptante`
INSERT INTO `adoptante` VALUES
(7,'Ingeniero','Casa'),
(8,'Docente','Apartamento'),
(9,'Diseñador','Casa'),
(10,'Contadora','Apartamento');

-- Datos de `especialidad`
INSERT INTO `especialidad` VALUES
(6,'Cardiología'),
(2,'Cirugía'),
(3,'Dermatología'),
(1,'Medicina general'),
(7,'Neurología'),
(10,'Nutrición veterinaria'),
(4,'Odontología'),
(5,'Oftalmología'),
(9,'Oncología'),
(8,'Traumatología');

-- Datos de `veterinario`
INSERT INTO `veterinario` VALUES
(1,1,'VET-2020-001'),
(2,2,'VET-2019-045'),
(3,6,'VET-2021-078');

-- Datos de `rescatista`
INSERT INTO `rescatista` VALUES
(4,'2022-03-15','Zona Norte Bogotá'),
(5,'2021-07-01','Zona Sur Medellín'),
(6,'2023-01-20','Zona Centro Bogotá');

-- Datos de `fundacion`
INSERT INTO `fundacion` VALUES
(1,'Fundación Huellas Felices','900123456-1','Marta Salazar','contacto@huellasfelices.org','3011234567','Calle 45 #12-30','Bogotá','www.huellasfelices.org','Activa'),
(2,'Fundación Patitas con Hogar','900654321-2','Ricardo Nieto','info@patitasconhogar.org','3029876543','Cra 80 #22-10','Medellín','www.patitasconhogar.org','Activa');

-- Datos de `mascota`
INSERT INTO `mascota` VALUES
(1,'Firulais','Perro','Labrador',3,'Macho','2023-04-10','Grande','Dorado',28.50,'Bueno',1,'2024-01-15','Disponible',4,NULL),
(2,'Michi','Gato','Siamés',2,'Hembra','2024-02-20','Pequeño','Blanco/Café',3.80,'Bueno',1,'2024-03-01','Disponible',5,NULL),
(3,'Rocky','Perro','Pastor Alemán',4,'Macho','2022-06-05','Grande','Negro/Café',32.00,'Bueno',1,'2024-02-10','En proceso',6,NULL),
(4,'Luna','Gato','Persa',1,'Hembra','2025-01-05','Pequeño','Gris',3.20,'Bueno',0,'2025-02-01','Disponible',NULL,1),
(5,'Toby','Perro','Criollo',5,'Macho','2021-08-12','Mediano','Café',18.00,'Regular',1,'2024-05-20','Disponible',NULL,1),
(6,'Nina','Gato','Criollo',2,'Hembra','2024-03-18','Pequeño','Negro',3.50,'Bueno',1,'2024-06-10','Adoptado',NULL,2),
(7,'Max','Perro','Golden Retriever',1,'Macho','2025-03-22','Grande','Dorado',15.00,'Bueno',0,'2025-04-01','Disponible',4,NULL),
(8,'Bella','Gato','Angora',3,'Hembra','2023-05-30','Pequeño','Blanco',4.00,'Bueno',1,'2024-07-15','Adoptado',NULL,2);

-- Datos de `motivo`
INSERT INTO `motivo` VALUES
(7,'Accidente'),
(10,'Chequeo médico'),
(2,'Desparasitación'),
(4,'Enfermedad'),
(3,'Esterilización'),
(6,'Fractura'),
(5,'Herida'),
(9,'Infección'),
(8,'Intoxicación'),
(1,'Vacunación');

-- Datos de `permiso`
INSERT INTO `permiso` VALUES
(1,'Crear mascota','Permite registrar una nueva mascota','Mascotas'),
(2,'Editar mascota','Permite modificar datos de una mascota','Mascotas'),
(3,'Ver publicaciones','Permite consultar publicaciones de adopción','Publicaciones'),
(4,'Gestionar solicitudes','Permite aprobar/rechazar solicitudes de adopción','Adopciones'),
(5,'Gestionar usuarios','Permite administrar usuarios y roles','Seguridad');

-- Datos de `rol`
INSERT INTO `rol` VALUES
(1,'Administrador','Gestión total del sistema'),
(2,'Veterinario','Personal médico veterinario'),
(3,'Rescatista','Encargado de rescate y registro de mascotas'),
(4,'Adoptante','Usuario que solicita adopciones'),
(5,'Fundación','Representante de fundación u organización');

-- Datos de `rol_permiso`
INSERT INTO `rol_permiso` VALUES
(1,1),
(1,2),
(1,3),
(1,4),
(1,5),
(2,2),
(3,1),
(4,3);

-- Datos de `usuario`
INSERT INTO `usuario` VALUES
(1,1,'cramirez','$2y$10$KzT8mQ1vXo9nJ4rL6pWe0eNc7yB2sF5hR3dQ8aU1tM0kP9xV6zC.a','Activo','2023-01-10 08:00:00','2026-09-01 09:15:00'),
(2,2,'atorres','$2y$10$Ab7Ht9pLm2Kq5wRz1oYs3eXv8cN0jU4iF6dS9gT2bH5nM1aQ7yZ.b','Activo','2023-01-12 09:30:00','2026-09-02 10:20:00'),
(3,3,'lfernandez','$2y$10$Cd3Fg8jLn1Mp6qWr9tYu2vXz5aB0eH4iK7oS9dR2fT5gN8cQ1mZ.c','Activo','2023-02-01 11:00:00','2026-08-30 14:00:00'),
(4,4,'mgomez','$2y$10$Ef5Hi0kNp3Rr8sVt1wYa4bDc6eG9jL2oQ5uX8zA1dF4hK7mP0sT.d','Activo','2022-03-15 07:45:00','2026-09-03 08:10:00'),
(5,5,'jperez','$2y$10$Gh7Jk2mQr5Tt0uWy3xAb6cEe8fH1kN4pS7vY0aD3gJ6lO9rU2wV.e','Activo','2021-07-01 10:00:00','2026-09-01 16:40:00'),
(6,6,'ldiaz','$2y$10$Ij9Lm4oSt7Vv2wYa5zCd8eGg0hJ3nQ6sV9yB2eF5iL8oR1tX4zW.f','Activo','2023-01-20 12:00:00','2026-08-29 13:25:00'),
(7,7,'amunoz','$2y$10$Kl1Np6qUv9Xx4yAc7bEf0gIi2jL5pS8uX1aD4hK7nQ0tW3xZ6yY.g','Activo','2023-05-10 15:00:00','2026-09-04 18:00:00'),
(8,8,'crojas','$2y$10$Mn3Pr8sWx1Zz6aCe9dGh2iKk4lN7rU0wZ3cF6jM9pS2vY5zB8aA.h','Activo','2023-06-02 09:00:00','2026-09-05 07:50:00'),
(9,9,'dherrera','$2y$10$Op5Rt0uYz3Bb8cEg1fIj4kMm6nP9tW2yB5eH8lO1rU4xA7bD0cB.i','Inactivo','2023-07-18 14:20:00','2026-07-15 11:00:00'),
(10,10,'vcastro','$2y$10$Qr7Tv2wAb5Dd0eGi3hKl6mOo8pR1vY4aD7gJ0nQ3tW6zC9dF2eC.j','Activo','2023-08-05 16:30:00','2026-09-05 20:10:00'),
(11,11,'slopez_admin','$2y$10$St9Vx4yCd7Ff2gIk5jMn8oQq0rT3xZ6cF9iL2pS5vY8bE1eG4fD.k','Activo','2022-01-01 08:00:00','2026-09-06 07:00:00');

-- Datos de `usuario_rol`
INSERT INTO `usuario_rol` VALUES
(1,2),
(2,2),
(3,2),
(4,3),
(5,3),
(6,3),
(7,4),
(8,4),
(9,4),
(10,4),
(11,1);

-- Datos de `publicacion`
INSERT INTO `publicacion` VALUES
(1,'Firulais busca hogar','Perro juguetón y muy noble, ideal para familias con niños.','2024-01-20 10:00:00','Activa','https://cdn.adopciones.org/fotos/firulais_perfil.jpg',1),
(2,'Adopta a Michi','Gata tranquila, esterilizada y muy cariñosa.','2024-03-05 11:00:00','Activa','https://cdn.adopciones.org/fotos/michi_perfil.jpg',2),
(3,'Rocky necesita una familia','Perro guardián, entrenado, buen comportamiento.','2024-02-15 09:30:00','En proceso','https://cdn.adopciones.org/fotos/rocky_perfil.jpg',3),
(4,'Luna, la gatita más dulce','Gatita joven, muy activa, se lleva bien con otros gatos.','2025-02-05 14:00:00','Activa','https://cdn.adopciones.org/fotos/luna_perfil.jpg',4),
(5,'Toby espera su segunda oportunidad','Perro adulto, tranquilo, ideal para apartamento.','2024-05-25 16:00:00','Activa','https://cdn.adopciones.org/fotos/toby_perfil.jpg',5),
(6,'Nina ya encontró casa','Gata adoptada con éxito.','2024-06-15 08:00:00','Cerrada','https://cdn.adopciones.org/fotos/nina_perfil.jpg',6),
(7,'Max, el cachorro más energético','Cachorro Golden, muy sociable, requiere espacio.','2025-04-05 13:00:00','Activa','https://cdn.adopciones.org/fotos/max_perfil.jpg',7),
(8,'Bella ya tiene hogar','Gata adoptada con éxito.','2024-07-20 10:30:00','Cerrada','https://cdn.adopciones.org/fotos/bella_perfil.jpg',8);

-- Datos de `solicitud_adopcion`
INSERT INTO `solicitud_adopcion` VALUES
(1,'2024-01-25 10:00:00','Aprobada','Compañía familiar','Familia con experiencia previa en mascotas.',7,1),
(2,'2024-03-10 12:00:00','Aprobada','Compañía personal','Vive sola, busca compañía tranquila.',8,2),
(3,'2025-02-10 09:00:00','En revisión','Compañía para hijos','Tiene patio amplio.',9,4),
(4,'2024-05-28 15:00:00','Aprobada','Compañía adulto mayor','Busca perro tranquilo para sus padres.',10,5),
(5,'2024-06-01 11:00:00','Aprobada','Compañía familiar','Ya tiene otro gato en casa.',7,6),
(6,'2024-07-18 14:00:00','Aprobada','Compañía personal','Departamento pequeño, gata ideal.',8,8);

-- Datos de `resultado_entrevista`
INSERT INTO `resultado_entrevista` VALUES
(1,'APROBADO'),
(2,'RECHAZADO');

-- Datos de `proceso_adopcion`
INSERT INTO `proceso_adopcion` VALUES
(1,'2024-01-26','2024-02-05','Finalizado',1,1,'Visita exitosa, hogar apto.',1),
(2,'2024-03-11','2024-03-20','Finalizado',1,1,'Entorno tranquilo, adecuado para la gata.',2),
(3,'2025-02-11',NULL,'En curso',NULL,0,'Pendiente visita domiciliaria.',3),
(4,'2024-05-29','2024-06-10','Finalizado',1,1,'Hogar apto para perro adulto.',4),
(5,'2024-06-02','2024-06-15','Finalizado',1,1,'Segunda mascota adoptada por el mismo adoptante.',5),
(6,'2024-07-19','2024-07-30','Finalizado',1,1,'Departamento pequeño pero adecuado.',6);

-- Datos de `historial_adopcion`
INSERT INTO `historial_adopcion` VALUES
(1,'2024-02-05','Adoptado','Firulais entregado en buen estado.',1),
(2,'2024-03-20','Adoptado','Michi entregada con kit de bienvenida.',2),
(3,'2024-06-10','Adoptado','Toby entregado a su nuevo hogar.',4),
(4,'2024-06-15','Adoptado','Nina entregada, adoptante ya tenía otra mascota.',5),
(5,'2024-07-30','Adoptado','Bella entregada exitosamente.',6);

-- Datos de `registro_clinico`
INSERT INTO `registro_clinico` VALUES
(1,'2024-01-16 09:00:00',1,'Chequeo general sin novedades','Aplicación de vacuna múltiple','Vacuna polivalente','Mascota sana, apta para adopción.',1,1),
(2,'2024-03-02 10:30:00',3,'Esterilización electiva','Cirugía de esterilización','Antibiótico postquirúrgico','Recuperación sin complicaciones.',2,2),
(3,'2024-02-11 08:00:00',10,'Chequeo médico rutinario','Ninguno','Ninguno','Buen estado general.',3,3),
(4,'2025-02-02 11:00:00',2,'Desparasitación programada','Aplicación de antiparasitario','Antiparasitario oral','Sin reacciones adversas.',4,1),
(5,'2024-05-21 14:00:00',4,'Infección leve de oído','Limpieza y tratamiento tópico','Gotas óticas','Mejoría notable tras tratamiento.',5,2),
(6,'2024-06-11 09:30:00',3,'Esterilización electiva','Cirugía de esterilización','Antibiótico postquirúrgico','Sin complicaciones.',6,2),
(7,'2025-04-02 10:00:00',1,'Chequeo general de cachorro','Plan de vacunación inicial','Vacuna cachorro','Buen desarrollo.',7,1),
(8,'2024-07-16 08:30:00',10,'Chequeo médico rutinario','Ninguno','Ninguno','Apta para adopción.',8,3);

SET FOREIGN_KEY_CHECKS=1;

-- =====================================================
-- PARTE 3. FUNCIONES
-- =====================================================

-- =====================================================
-- 4. FUNCIONES
-- =====================================================
USE `adopcion_mascotas`;

DROP FUNCTION IF EXISTS `calcular_promedio`;
DELIMITER $$
CREATE FUNCTION `calcular_promedio`(nota1 DECIMAL(5,2),
nota2 DECIMAL(5,2),
nota3 DECIMAL(5,2)
) RETURNS decimal(5,2)
    DETERMINISTIC
BEGIN
  RETURN (nota1 + nota2 + nota3) / 3;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS `fn_edad_mascota_meses`;
DELIMITER $$
CREATE FUNCTION `fn_edad_mascota_meses`(p_id_mascota INT) RETURNS int(11)
    READS SQL DATA
BEGIN
    DECLARE v_edad_meses INT;
    SELECT TIMESTAMPDIFF(MONTH, fecha_nacimiento, CURDATE())
    INTO v_edad_meses
    FROM mascota
    WHERE id_mascota = p_id_mascota;
    RETURN v_edad_meses;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS `fn_promedio_peso_por_especie`;
DELIMITER $$
CREATE FUNCTION `fn_promedio_peso_por_especie`(p_especie VARCHAR(50)) RETURNS decimal(5,2)
    READS SQL DATA
BEGIN
    DECLARE v_promedio DECIMAL(5,2);
    SELECT ROUND(AVG(peso), 2)
    INTO v_promedio
    FROM mascota
    WHERE especie = p_especie;
    RETURN v_promedio;
END$$
DELIMITER ;

-- =====================================================
-- PARTE 4. PROCEDIMIENTOS ALMACENADOS
-- =====================================================

-- =====================================================
-- 5. PROCEDIMIENTOS ALMACENADOS
-- =====================================================
USE `adopcion_mascotas`;

DROP PROCEDURE IF EXISTS `sp_contar_solicitudes_por_adoptante`;
DELIMITER $$
CREATE PROCEDURE `sp_contar_solicitudes_por_adoptante`(
    IN p_id_adoptante INT,
    OUT p_total_solicitudes INT
)
BEGIN
    SELECT COUNT(*)
    INTO p_total_solicitudes
    FROM solicitud_adopcion
    WHERE id_adoptante = p_id_adoptante;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_registrar_solicitud_adopcion`;
DELIMITER $$
CREATE PROCEDURE `sp_registrar_solicitud_adopcion`(
    IN p_id_adoptante INT,
    IN p_id_publicacion INT,
    IN p_motivo VARCHAR(255),
    IN p_observaciones TEXT
)
BEGIN
    INSERT INTO solicitud_adopcion (
        fecha_solicitud,
        estado,
        motivo,
        observaciones,
        id_adoptante,
        id_publicacion
    )
    VALUES (
        NOW(),
        'En revisión',
        p_motivo,
        p_observaciones,
        p_id_adoptante,
        p_id_publicacion
    );
END$$
DELIMITER ;

-- =====================================================
-- PARTE 5. TRIGGERS
-- =====================================================

-- =====================================================
-- 6. TRIGGERS
-- =====================================================
USE `adopcion_mascotas`;

DROP TRIGGER IF EXISTS `trg_finalizar_adopcion`;
DELIMITER $$
CREATE TRIGGER trg_finalizar_adopcion
AFTER INSERT ON historial_adopcion
FOR EACH ROW
BEGIN
    UPDATE mascota m
    INNER JOIN publicacion pu ON pu.id_mascota = m.id_mascota
    INNER JOIN solicitud_adopcion s ON s.id_publicacion = pu.id_publicacion
    INNER JOIN proceso_adopcion pa ON pa.id_solicitud = s.id_solicitud
    SET m.estado = 'Adoptado'
    WHERE pa.id_proceso = NEW.id_proceso;

    UPDATE publicacion pu
    INNER JOIN solicitud_adopcion s ON s.id_publicacion = pu.id_publicacion
    INNER JOIN proceso_adopcion pa ON pa.id_solicitud = s.id_solicitud
    SET pu.estado = 'Cerrada'
    WHERE pa.id_proceso = NEW.id_proceso;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_validar_mascota_disponible`;
DELIMITER $$
CREATE TRIGGER trg_validar_mascota_disponible
BEFORE INSERT ON solicitud_adopcion
FOR EACH ROW
BEGIN
    DECLARE v_estado_mascota VARCHAR(30);
    SELECT m.estado
    INTO v_estado_mascota
    FROM publicacion pu
    INNER JOIN mascota m ON m.id_mascota = pu.id_mascota
    WHERE pu.id_publicacion = NEW.id_publicacion;
    IF v_estado_mascota IS NULL OR v_estado_mascota <> 'Disponible' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede registrar la solicitud: la mascota no está disponible.';
    END IF;
END$$
DELIMITER ;

SELECT 'Base de datos adopcion_mascotas creada correctamente' AS resultado;
