-- Vista docente para editar las guías existentes.
-- Seleccioná la base de datos del sitio antes de ejecutar. Se puede ejecutar de nuevo.
-- Luego, la administración asigna materias en Panel > Usuarios > Editar usuario.

CREATE TABLE IF NOT EXISTS docente_guias (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  modulo VARCHAR(80) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY docente_guias_user_id_modulo_unique (user_id, modulo),
  CONSTRAINT docente_guias_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ediciones_guias (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  modulo VARCHAR(80) NOT NULL,
  pagina VARCHAR(100) NOT NULL,
  contenido LONGTEXT NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY ediciones_guias_modulo_pagina_unique (modulo, pagina),
  CONSTRAINT ediciones_guias_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historial_ediciones_guias (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  modulo VARCHAR(80) NOT NULL,
  pagina VARCHAR(100) NOT NULL,
  contenido LONGTEXT NOT NULL,
  version INT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  KEY historial_ediciones_guias_modulo_pagina_index (modulo, pagina),
  CONSTRAINT historial_ediciones_guias_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
