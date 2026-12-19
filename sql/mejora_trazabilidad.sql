-- =====================================================================
-- Mejora: trazabilidad (qué usuario hizo cada cosa)
-- Agrega las columnas nuevas a una base que YA EXISTE, sin borrar datos.
--
-- Requisito: haber aplicado antes mejora_login.sql (necesita la tabla usuario)
-- y mejora_trabajo_realizado.sql (las columnas nuevas van después de fecha_resolucion).
-- Ejecutalo UNA sola vez: si lo repetís, da error porque las columnas ya existen.
-- Si importás base_reclamos.sql desde cero, no hace falta.
-- =====================================================================

USE reclamos_alumbrado;

-- vecino: qué empleado cargó cada reclamo.
-- NULL porque los reclamos cargados antes de esta mejora no tienen ese dato.
ALTER TABLE vecino
    ADD COLUMN usuario_id INT NULL AFTER fecha,
    ADD CONSTRAINT fk_vecino_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuario(id);

-- reclamo: quién lo pasó a En proceso y quién lo resolvió
ALTER TABLE reclamo
    ADD COLUMN usuario_en_proceso_id INT NULL AFTER fecha_resolucion,
    ADD COLUMN usuario_resuelto_id   INT NULL AFTER usuario_en_proceso_id,
    ADD CONSTRAINT fk_reclamo_usuario_en_proceso
        FOREIGN KEY (usuario_en_proceso_id) REFERENCES usuario(id),
    ADD CONSTRAINT fk_reclamo_usuario_resuelto
        FOREIGN KEY (usuario_resuelto_id) REFERENCES usuario(id);

-- Completamos los datos de ejemplo igual que en base_reclamos.sql.
-- Solo se tocan las filas de ejemplo (tickets 1 a 4, vecinos 1 a 6) que todavía estén vacías;
-- lo que cargaste vos queda como "No registrado", porque no hay forma de saber quién fue.
UPDATE vecino
SET usuario_id = (SELECT id FROM usuario WHERE usuario = 'carla')
WHERE id IN (1, 2, 3, 4, 6) AND usuario_id IS NULL;

UPDATE vecino
SET usuario_id = (SELECT id FROM usuario WHERE usuario = 'gonzalo')
WHERE id = 5 AND usuario_id IS NULL;

UPDATE reclamo
SET usuario_en_proceso_id = (SELECT id FROM usuario WHERE usuario = 'raul')
WHERE nro_ticket IN (1, 2) AND estado IN ('En proceso', 'Resuelto') AND usuario_en_proceso_id IS NULL;

UPDATE reclamo
SET usuario_resuelto_id = (SELECT id FROM usuario WHERE usuario = 'raul')
WHERE nro_ticket = 1 AND estado = 'Resuelto' AND usuario_resuelto_id IS NULL;
