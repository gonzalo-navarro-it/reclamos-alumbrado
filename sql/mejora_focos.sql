-- =====================================================================
-- Mejora: identificador de foco
-- Agrega la tabla foco y la columna reclamo.foco_id a una base que
-- YA EXISTE, sin borrar datos.
--
-- Requisito: haber aplicado antes las migraciones anteriores.
-- Ejecutalo UNA sola vez: si lo repetís, el ALTER TABLE da error porque
-- la columna ya existe (sin romper nada).
-- Si importás base_reclamos.sql desde cero, no hace falta.
-- =====================================================================

USE reclamos_alumbrado;

-- 1) Tabla foco: cada foco cubre un tramo de alturas de una calle
CREATE TABLE IF NOT EXISTS foco (
    id           INT AUTO_INCREMENT PRIMARY KEY,   -- n° de foco
    calle_id     INT NOT NULL,
    altura_desde INT UNSIGNED NOT NULL,
    altura_hasta INT UNSIGNED NOT NULL,

    CONSTRAINT fk_foco_calle
        FOREIGN KEY (calle_id) REFERENCES calle(id),
    CONSTRAINT chk_foco_tramo
        CHECK (altura_desde <= altura_hasta),
    INDEX idx_foco_tramo (calle_id, altura_desde, altura_hasta)
) ENGINE=InnoDB;

-- 2) Focos de ejemplo: tramos de 50 números hasta el 2000 para cada calle
--    que ya existe (1-49, 50-99, ..., 1950-2000). Misma consulta que en
--    base_reclamos.sql. El WHERE NOT EXISTS evita cargarlos dos veces.
INSERT INTO foco (calle_id, altura_desde, altura_hasta)
SELECT c.id,
       IF(t.k = 0,  1,    t.k * 50),
       IF(t.k = 39, 2000, t.k * 50 + 49)
FROM calle c
CROSS JOIN (SELECT u.n + 10 * d.n AS k
            FROM (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                  UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) u
            CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) d) t
WHERE NOT EXISTS (SELECT 1 FROM foco)
ORDER BY c.id, t.k;

-- Al cargar muchas filas de una vez, MySQL reserva números de a lotes y
-- puede saltear algunos: así el próximo foco es el siguiente al último.
ALTER TABLE foco AUTO_INCREMENT = 1;

-- 3) Columna foco_id en reclamo. Queda NULL para los tickets que no caigan
--    en ningún tramo (por ejemplo, alturas mayores a 2000).
ALTER TABLE reclamo
    ADD COLUMN foco_id INT NULL AFTER altura,
    ADD CONSTRAINT fk_reclamo_foco
        FOREIGN KEY (foco_id) REFERENCES foco(id);

-- 4) A cada ticket existente le asignamos su foco según su calle y altura
UPDATE reclamo r
JOIN foco f ON f.calle_id = r.calle_id
           AND r.altura BETWEEN f.altura_desde AND f.altura_hasta
SET r.foco_id = f.id
WHERE r.foco_id IS NULL;
