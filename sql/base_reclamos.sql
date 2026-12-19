-- =====================================================================
-- Sistema de gestión de reclamos de alumbrado
-- Script de creación de la base de datos, tablas y datos de ejemplo
-- =====================================================================

-- Creamos la base de datos (si ya existe, no hace nada).
-- utf8mb4 permite guardar tildes y la letra ñ sin problemas.
CREATE DATABASE IF NOT EXISTS reclamos_alumbrado
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_spanish_ci;

USE reclamos_alumbrado;

-- Si el script se vuelve a ejecutar, borramos las tablas para empezar de cero.
-- El orden importa: primero las que dependen de otras.
--   correccion depende de reclamo, vecino y usuario
--   vecino     depende de reclamo y de usuario
--   reclamo    depende de calle, foco y usuario
--   foco       depende de calle
--   calle y usuario no dependen de nadie
DROP TABLE IF EXISTS correccion;
DROP TABLE IF EXISTS vecino;
DROP TABLE IF EXISTS reclamo;
DROP TABLE IF EXISTS foco;
DROP TABLE IF EXISTS calle;
DROP TABLE IF EXISTS usuario;

-- ---------------------------------------------------------------------
-- Tabla calle: lista de calles para el menú desplegable
-- ---------------------------------------------------------------------
CREATE TABLE calle (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla foco: cada foco (luminaria) de la ciudad, con su propio número.
-- Un foco cubre un tramo de alturas de una calle: por ejemplo, el foco
-- de Mitre 450 a 499. Así, si un vecino dice "Mitre 455" y otro "Mitre 470",
-- el sistema sabe que hablan del mismo foco.
-- ---------------------------------------------------------------------
CREATE TABLE foco (
    id           INT AUTO_INCREMENT PRIMARY KEY,   -- n° de foco
    calle_id     INT NOT NULL,
    altura_desde INT UNSIGNED NOT NULL,
    altura_hasta INT UNSIGNED NOT NULL,

    -- Clave foránea: la calle tiene que existir
    CONSTRAINT fk_foco_calle
        FOREIGN KEY (calle_id) REFERENCES calle(id),

    -- El tramo tiene que ser válido: "desde" menor o igual que "hasta".
    -- (Que dos tramos de la misma calle no se superpongan lo controla el PHP
    -- al agregar un foco, porque un CHECK no puede mirar otras filas.)
    CONSTRAINT chk_foco_tramo
        CHECK (altura_desde <= altura_hasta),

    -- Índice para encontrar rápido el foco de una dirección
    INDEX idx_foco_tramo (calle_id, altura_desde, altura_hasta)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla usuario: quiénes pueden entrar al sistema y con qué rol
-- (se crea antes que reclamo y vecino porque ellas la referencian)
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    usuario  VARCHAR(30) NOT NULL UNIQUE,     -- nombre para iniciar sesión, no se puede repetir
    clave    VARCHAR(255) NOT NULL,           -- contraseña cifrada con password_hash (nunca en texto plano)
    rol      ENUM('oficina', 'mantenimiento', 'administrador') NOT NULL,
    activo   TINYINT(1) NOT NULL DEFAULT 1    -- 1 = sí puede entrar, 0 = desactivado
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla reclamo: cada fila es un ticket (un foco roto)
-- ---------------------------------------------------------------------
CREATE TABLE reclamo (
    nro_ticket INT AUTO_INCREMENT PRIMARY KEY,
    calle_id   INT NOT NULL,                 -- dirección que dio el vecino (calle + altura)
    altura     INT UNSIGNED NOT NULL,
    foco_id    INT NULL,                     -- foco al que corresponde esa dirección
                                             -- (NULL solo en tickets viejos sin foco)
    fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado     ENUM('Pendiente', 'En proceso', 'Resuelto') NOT NULL DEFAULT 'Pendiente',

    -- Trabajo realizado: se completa recién cuando mantenimiento marca el ticket como Resuelto.
    -- Mientras el ticket está abierto, estos tres campos quedan en NULL (vacíos).
    tipo_trabajo     ENUM('Cambio de lámpara quemada',
                          'Recambio a luz LED',
                          'Reparación de cableado',
                          'Poda de ramas que tapan la luz',
                          'Otro') NULL,
    detalle_trabajo  VARCHAR(100) NULL,      -- descripción corta, solo cuando tipo_trabajo = 'Otro'
    fecha_resolucion DATETIME NULL,          -- cuándo se marcó como Resuelto

    -- Trazabilidad: qué usuario hizo cada cambio de estado (NULL mientras no ocurra)
    usuario_en_proceso_id INT NULL,          -- quién lo pasó a En proceso
    usuario_resuelto_id   INT NULL,          -- quién lo marcó como Resuelto

    -- Clave foránea: la calle tiene que existir en la tabla calle
    CONSTRAINT fk_reclamo_calle
        FOREIGN KEY (calle_id) REFERENCES calle(id),

    -- Clave foránea: el foco tiene que existir en la tabla foco
    CONSTRAINT fk_reclamo_foco
        FOREIGN KEY (foco_id) REFERENCES foco(id),

    -- Claves foráneas: los usuarios tienen que existir en la tabla usuario.
    -- Por esto un usuario con historial no se puede borrar: se desactiva (activo = 0).
    CONSTRAINT fk_reclamo_usuario_en_proceso
        FOREIGN KEY (usuario_en_proceso_id) REFERENCES usuario(id),
    CONSTRAINT fk_reclamo_usuario_resuelto
        FOREIGN KEY (usuario_resuelto_id) REFERENCES usuario(id),

    -- Índice para que la búsqueda por dirección (calle + altura) sea rápida.
    -- No es UNIQUE porque la misma dirección puede tener varios tickets en el tiempo.
    INDEX idx_direccion (calle_id, altura)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla vecino: cada persona que reclamó, asociada a un ticket
-- ---------------------------------------------------------------------
CREATE TABLE vecino (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(50) NOT NULL,
    apellido   VARCHAR(50) NOT NULL,
    telefono   VARCHAR(20) NOT NULL,
    nro_ticket INT NOT NULL,
    fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT NULL,                     -- trazabilidad: qué empleado cargó este reclamo

    -- Clave foránea: el vecino queda conectado al ticket por nro_ticket
    CONSTRAINT fk_vecino_reclamo
        FOREIGN KEY (nro_ticket) REFERENCES reclamo(nro_ticket),

    -- Clave foránea: el usuario que lo cargó tiene que existir
    CONSTRAINT fk_vecino_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuario(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla correccion: registro de cada dato corregido por el administrador.
-- Una fila por cada campo que cambió: quién, cuándo, qué había antes,
-- qué quedó y por qué. Nunca se modifica ni se borra (es el historial).
-- ---------------------------------------------------------------------
CREATE TABLE correccion (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id     INT NOT NULL,             -- quién hizo la corrección
    nro_ticket     INT NOT NULL,             -- ticket corregido
    vecino_id      INT NULL,                 -- vecino corregido (NULL si se corrigió la dirección)
    campo          VARCHAR(30)  NOT NULL,    -- 'Dirección', 'Nombre', 'Apellido' o 'Teléfono'
    valor_anterior VARCHAR(150) NOT NULL,
    valor_nuevo    VARCHAR(150) NOT NULL,
    motivo         VARCHAR(200) NOT NULL,    -- por qué se corrigió (obligatorio)

    CONSTRAINT fk_correccion_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuario(id),
    CONSTRAINT fk_correccion_reclamo
        FOREIGN KEY (nro_ticket) REFERENCES reclamo(nro_ticket),
    CONSTRAINT fk_correccion_vecino
        FOREIGN KEY (vecino_id) REFERENCES vecino(id)
) ENGINE=InnoDB;

-- =====================================================================
-- Datos de ejemplo
-- =====================================================================

-- 10 calles de ejemplo
INSERT INTO calle (nombre) VALUES
    ('Av. San Martín'),
    ('Belgrano'),
    ('Rivadavia'),
    ('Mitre'),
    ('Sarmiento'),
    ('Moreno'),
    ('Av. Libertad'),
    ('9 de Julio'),
    ('25 de Mayo'),
    ('Urquiza');

-- Focos de ejemplo: para cada calle, tramos de 50 números hasta el 2000:
--   1-49, 50-99, 100-149, ..., 1900-1949, 1950-2000   (40 focos por calle)
-- En vez de escribir 400 filas a mano, se generan con una consulta:
--   * La subconsulta "t" arma los números k = 0 a 39 combinando un dígito
--     de unidades (0 a 9) con uno de decenas (0 a 3): k = unidad + 10 * decena.
--   * Cada k es un tramo: desde = k * 50 y hasta = k * 50 + 49
--     (el primero arranca en 1 y el último termina en 2000).
--   * CROSS JOIN con calle repite los 40 tramos para cada calle.
-- ORDER BY hace que los números de foco queden ordenados por calle y altura:
-- la calle 1 tiene los focos 1 a 40, la calle 2 del 41 al 80, y así.
INSERT INTO foco (calle_id, altura_desde, altura_hasta)
SELECT c.id,
       IF(t.k = 0,  1,    t.k * 50),
       IF(t.k = 39, 2000, t.k * 50 + 49)
FROM calle c
CROSS JOIN (SELECT u.n + 10 * d.n AS k
            FROM (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                  UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) u
            CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) d) t
ORDER BY c.id, t.k;

-- Al cargar muchas filas de una vez, MySQL reserva números de a lotes y
-- puede saltear algunos. Con esto el próximo foco que agregue el
-- administrador será el #401 (el siguiente al último que existe).
ALTER TABLE foco AUTO_INCREMENT = 1;

-- Usuarios de ejemplo para la demo (van antes que los reclamos, porque los reclamos los referencian).
-- Las claves están cifradas con password_hash() de PHP. Las contraseñas de prueba son:
--   gonzalo -> Admin2026     (administrador)  id 1
--   carla   -> Oficina2026   (oficina)        id 2
--   raul    -> Mante2026     (mantenimiento)  id 3
INSERT INTO usuario (nombre, apellido, usuario, clave, rol, activo) VALUES
    ('Gonzalo', 'Navarro', 'gonzalo', '$2y$10$BRSiDMrO136DEYOHdHTcGe6HBW21HoPi0v4Am9OLnEHPPFgefZW3.', 'administrador', 1),
    ('Carla',   'Medina',  'carla',   '$2y$10$XtZo9iah9WXRDzUdXF2E2uOSS3Ii9JBBHCZlhRheDrqUViu3Qizoy', 'oficina',       1),
    ('Raúl',    'Sosa',    'raul',    '$2y$10$VuCGPbKpx7LViNiwJIPDpOR7ShROWI6anSp90Cyx/FuD5e4zVo4Wi', 'mantenimiento', 1);

-- Algunos tickets de ejemplo, para que las pantallas no arranquen vacías.
-- Solo el ticket 1 está Resuelto, así que es el único con trabajo realizado.
-- Raúl (id 3) pasó a En proceso los tickets 1 y 2, y resolvió el 1.
INSERT INTO reclamo (calle_id, altura, fecha, estado, tipo_trabajo, detalle_trabajo, fecha_resolucion,
                     usuario_en_proceso_id, usuario_resuelto_id) VALUES
    (1, 1200, '2026-10-10 09:15:00', 'Resuelto',   'Cambio de lámpara quemada', NULL, '2026-10-11 16:30:00', 3, 3),     -- ticket 1
    (3,  450, '2026-10-13 10:30:00', 'En proceso', NULL, NULL, NULL,                                         3, NULL),  -- ticket 2
    (5,  800, '2026-10-14 08:45:00', 'Pendiente',  NULL, NULL, NULL,                                         NULL, NULL),  -- ticket 3
    (1, 1200, '2026-10-15 11:00:00', 'Pendiente',  NULL, NULL, NULL,                                         NULL, NULL);  -- ticket 4: mismo foco que el 1, se rompió de nuevo

-- A cada ticket le asignamos su foco: el de su calle cuyo tramo contiene la altura.
-- (Ticket 1 y 4 -> foco 25, Av. San Martín 1200-1249; ticket 2 -> foco 90; ticket 3 -> foco 177)
UPDATE reclamo r
JOIN foco f ON f.calle_id = r.calle_id
           AND r.altura BETWEEN f.altura_desde AND f.altura_hasta
SET r.foco_id = f.id
WHERE r.foco_id IS NULL;

-- Vecinos de ejemplo (el ticket 3 tiene 3 vecinos, así se ve la prioridad).
-- Casi todos los cargó Carla (id 2); a Silvia la cargó Gonzalo (id 1), que como administrador también puede.
INSERT INTO vecino (nombre, apellido, telefono, nro_ticket, fecha, usuario_id) VALUES
    ('Laura',   'Gómez',     '3415551234', 1, '2026-10-10 09:15:00', 2),
    ('Carlos',  'Pérez',     '3415552345', 2, '2026-10-13 10:30:00', 2),
    ('Marta',   'Díaz',      '3415553456', 3, '2026-10-14 08:45:00', 2),
    ('Jorge',   'Fernández', '3415554567', 3, '2026-10-14 09:20:00', 2),
    ('Silvia',  'Romero',    '3415555678', 3, '2026-10-14 11:05:00', 1),
    ('Ana',     'López',     '3415556789', 4, '2026-10-15 11:00:00', 2);

-- Una corrección de ejemplo: Gonzalo (id 1) corrigió el teléfono de Jorge Fernández (vecino 4, ticket 3)
INSERT INTO correccion (fecha, usuario_id, nro_ticket, vecino_id, campo, valor_anterior, valor_nuevo, motivo) VALUES
    ('2026-10-14 15:00:00', 1, 3, 4, 'Teléfono', '3415554576', '3415554567', 'El vecino llamó para avisar que el número estaba mal anotado');
