-- =====================================================================
-- Mejora: registrar el trabajo realizado al resolver un ticket
-- Agrega las columnas nuevas a una base que YA EXISTE, sin borrar datos.
--
-- Usalo solo si ya tenías la base cargada y no querés perder lo que cargaste.
-- Si importás base_reclamos.sql desde cero, no hace falta: ya trae estas columnas.
-- =====================================================================

USE reclamos_alumbrado;

-- ALTER TABLE modifica la estructura de una tabla existente.
-- Las columnas nuevas aceptan NULL porque los tickets abiertos todavía no tienen trabajo.
ALTER TABLE reclamo
    ADD COLUMN tipo_trabajo ENUM('Cambio de lámpara quemada',
                                 'Recambio a luz LED',
                                 'Reparación de cableado',
                                 'Poda de ramas que tapan la luz',
                                 'Otro') NULL AFTER estado,
    ADD COLUMN detalle_trabajo  VARCHAR(100) NULL AFTER tipo_trabajo,
    ADD COLUMN fecha_resolucion DATETIME NULL AFTER detalle_trabajo;

-- Completamos el ticket de ejemplo 1 igual que en base_reclamos.sql
UPDATE reclamo
SET tipo_trabajo = 'Cambio de lámpara quemada',
    fecha_resolucion = '2026-10-11 16:30:00'
WHERE nro_ticket = 1 AND estado = 'Resuelto' AND tipo_trabajo IS NULL;
