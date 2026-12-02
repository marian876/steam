-- Seleccionar la base del proyecto y hacer una copia de seguridad antes de importar.
-- Requiere la tabla proyectos. Agrega las columnas para guardar la presentación por separado.
SET @pry_pres_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'proyectos' AND column_name = 'presentacion') = 0,
  'ALTER TABLE proyectos ADD COLUMN presentacion VARCHAR(255) NULL AFTER logo', 'SELECT 1');
PREPARE pry_pres_stmt FROM @pry_pres_sql; EXECUTE pry_pres_stmt; DEALLOCATE PREPARE pry_pres_stmt;

SET @pry_pres_nom_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'proyectos' AND column_name = 'presentacion_nombre') = 0,
  'ALTER TABLE proyectos ADD COLUMN presentacion_nombre VARCHAR(255) NULL AFTER presentacion', 'SELECT 1');
PREPARE pry_pres_nom_stmt FROM @pry_pres_nom_sql; EXECUTE pry_pres_nom_stmt; DEALLOCATE PREPARE pry_pres_nom_stmt;
