-- =====================================================================
-- Mejora: panel de administrador - registro de correcciones
-- Agrega la tabla correccion a una base que YA EXISTE, sin borrar datos.
--
-- Requisito: haber aplicado antes mejora_login.sql y mejora_trazabilidad.sql.
-- Se puede ejecutar más de una vez sin problema.
-- Si importás base_reclamos.sql desde cero, no hace falta.
-- =====================================================================

USE reclamos_alumbrado;

-- Registro de cada dato corregido por el administrador.
-- Una fila por cada campo que cambió: quién, cuándo, qué había antes,
-- qué quedó y por qué. Nunca se modifica ni se borra (es el historial).
CREATE TABLE IF NOT EXISTS correccion (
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

-- No se carga la corrección de ejemplo de base_reclamos.sql: acá describiría
-- un cambio que nunca se hizo sobre tus datos reales.
