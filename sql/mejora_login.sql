-- =====================================================================
-- Mejora: login y roles
-- Agrega la tabla usuario a una base que YA EXISTE, sin borrar datos.
--
-- Usalo solo si ya tenías la base cargada y no querés perder lo que cargaste.
-- Si importás base_reclamos.sql desde cero, no hace falta: ya trae la tabla.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

USE reclamos_alumbrado;

-- IF NOT EXISTS: si la tabla ya existe, no hace nada
CREATE TABLE IF NOT EXISTS usuario (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    usuario  VARCHAR(30) NOT NULL UNIQUE,     -- nombre para iniciar sesión, no se puede repetir
    clave    VARCHAR(255) NOT NULL,           -- contraseña cifrada con password_hash (nunca en texto plano)
    rol      ENUM('oficina', 'mantenimiento', 'administrador') NOT NULL,
    activo   TINYINT(1) NOT NULL DEFAULT 1    -- 1 = sí puede entrar, 0 = desactivado
) ENGINE=InnoDB;

-- Usuarios de ejemplo (mismas contraseñas que en base_reclamos.sql):
--   gonzalo -> Admin2026     (administrador)
--   carla   -> Oficina2026   (oficina)
--   raul    -> Mante2026     (mantenimiento)
-- INSERT IGNORE: si el usuario ya existe (columna UNIQUE), lo saltea sin dar error
INSERT IGNORE INTO usuario (nombre, apellido, usuario, clave, rol, activo) VALUES
    ('Gonzalo', 'Navarro', 'gonzalo', '$2y$10$BRSiDMrO136DEYOHdHTcGe6HBW21HoPi0v4Am9OLnEHPPFgefZW3.', 'administrador', 1),
    ('Carla',   'Medina',  'carla',   '$2y$10$XtZo9iah9WXRDzUdXF2E2uOSS3Ii9JBBHCZlhRheDrqUViu3Qizoy', 'oficina',       1),
    ('Raúl',    'Sosa',    'raul',    '$2y$10$VuCGPbKpx7LViNiwJIPDpOR7ShROWI6anSp90Cyx/FuD5e4zVo4Wi', 'mantenimiento', 1);
