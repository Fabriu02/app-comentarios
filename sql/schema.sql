-- App de Comentarios — esquema DDL (raíz)
-- Referencia: specs/001-publicar-comentarios/requirements.md
-- Módulos: comentarios, respuestas, consulta y orden, moderación y reportes.

CREATE DATABASE IF NOT EXISTS app_comentarios
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE app_comentarios;

-- Módulo de comentarios (entidad Comentario)
CREATE TABLE IF NOT EXISTS comments (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  author        VARCHAR(100) NOT NULL DEFAULT 'Anónimo',  -- RN-003 (autor por defecto)
  content       VARCHAR(500) NOT NULL,                     -- RN-001 (máximo 500 caracteres)
  is_spoiler    TINYINT(1)   NOT NULL DEFAULT 0,           -- F-COM-003 (spoiler)
  is_hidden     TINYINT(1)   NOT NULL DEFAULT 0,           -- D-02 / RN-005 (borrado lógico)
  report_count  INT          NOT NULL DEFAULT 0,           -- entidad: cantidad de reportes
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo de respuestas (entidad Respuesta)
-- La FK directa a comments garantiza estructuralmente un único nivel (RN-002).
CREATE TABLE IF NOT EXISTS replies (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  comment_id  INT NOT NULL,
  author      VARCHAR(100) NOT NULL DEFAULT 'Anónimo',     -- RN-003
  content     VARCHAR(500) NOT NULL,                       -- RN-001
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_replies_comment FOREIGN KEY (comment_id) REFERENCES comments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo de moderación y reportes (unicidad por token anónimo, D-01 / RN-006)
CREATE TABLE IF NOT EXISTS reports (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  comment_id    INT NOT NULL,
  session_token VARCHAR(64) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_comment FOREIGN KEY (comment_id) REFERENCES comments(id),
  CONSTRAINT uq_report UNIQUE (comment_id, session_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
