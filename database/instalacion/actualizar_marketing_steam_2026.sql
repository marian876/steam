-- Marketing · STEAM Project 3° BATAN
-- Seleccionar la base del proyecto y hacer una copia de seguridad antes de importar.
-- Requiere las tablas del aula (aula_tareas, aula_entregas). Si faltan las de módulos, plazos o reentregas, las crea. Se puede importar más de una vez: no duplica nada.
-- 1) Columnas y tablas nuevas. 2) Plantillas por etapa. 3) Tareas y plazos 2027 para los grupos de 3° BATAN A y B que ya existan.
-- Si los grupos 2027 todavía no existen, las tareas se crean después desde Panel › Marketing STEAM › «Crear las 9 etapas».

-- 0) Tablas y columnas de SQL anteriores que este necesita, por si no se importaron.
CREATE TABLE IF NOT EXISTS archivos_modulos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  modulo VARCHAR(60) NOT NULL, titulo VARCHAR(180) NOT NULL,
  archivo VARCHAR(255) NOT NULL, nombre_original VARCHAR(255) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1, user_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY archivos_modulos_modulo_index (modulo),
  CONSTRAINT archivos_modulos_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aula_plazos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  docente_id BIGINT UNSIGNED NOT NULL,
  curso VARCHAR(40) NOT NULL, materia VARCHAR(100) NOT NULL, etapa VARCHAR(180) NOT NULL,
  descripcion TEXT NULL, vence_en DATETIME NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY aula_plazos_curso_vence_en_index (curso, vence_en),
  CONSTRAINT aula_plazos_docente_id_foreign FOREIGN KEY (docente_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'permite_nueva_entrega') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN permite_nueva_entrega TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;

-- 1) Columnas y tablas de Marketing STEAM.
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'etapa') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN etapa VARCHAR(20) NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'tipo') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN tipo VARCHAR(20) NOT NULL DEFAULT ''archivo''', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'fecha_a_confirmar') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN fecha_a_confirmar TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'cuestionario_aprobado_en') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN cuestionario_aprobado_en DATETIME NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND column_name = 'cuestionario_aprobado_por') = 0,
  'ALTER TABLE aula_tareas ADD COLUMN cuestionario_aprobado_por BIGINT UNSIGNED NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_entregas' AND column_name = 'paso') = 0,
  'ALTER TABLE aula_entregas ADD COLUMN paso VARCHAR(20) NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'aula_entregas' AND column_name = 'mejoras_aplicadas') = 0,
  'ALTER TABLE aula_entregas ADD COLUMN mejoras_aplicadas TEXT NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'archivos_modulos' AND column_name = 'etapa') = 0,
  'ALTER TABLE archivos_modulos ADD COLUMN etapa VARCHAR(20) NULL', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;
SET @mkt_sql = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'aula_tareas' AND index_name = 'aula_tareas_etapa_index') = 0,
  'ALTER TABLE aula_tareas ADD INDEX aula_tareas_etapa_index (etapa)', 'SELECT 1');
PREPARE mkt_stmt FROM @mkt_sql; EXECUTE mkt_stmt; DEALLOCATE PREPARE mkt_stmt;

CREATE TABLE IF NOT EXISTS aula_entrega_archivos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entrega_id BIGINT UNSIGNED NOT NULL,
  archivo VARCHAR(255) NOT NULL, nombre_original VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT aula_entrega_archivos_entrega_id_foreign FOREIGN KEY (entrega_id) REFERENCES aula_entregas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS p2p_escaneos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  curso VARCHAR(40) NOT NULL, instancia TINYINT UNSIGNED NOT NULL, fecha DATE NULL,
  archivo VARCHAR(255) NOT NULL, nombre_original VARCHAR(255) NOT NULL,
  subido_por BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT p2p_escaneos_subido_por_foreign FOREIGN KEY (subido_por) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS p2p_evaluaciones (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  escaneo_id BIGINT UNSIGNED NULL, pagina SMALLINT UNSIGNED NULL,
  instancia TINYINT UNSIGNED NOT NULL, fecha DATE NULL,
  grupo_evaluado_id BIGINT UNSIGNED NOT NULL, grupo_evaluador_id BIGINT UNSIGNED NULL,
  etapa_actual TEXT NULL, funciona_1 TEXT NULL, funciona_2 TEXT NULL,
  faltantes TEXT NULL, faltante_otro VARCHAR(255) NULL,
  gondola VARCHAR(20) NULL, gondola_porque TEXT NULL, recomendacion TEXT NULL,
  estrellas TINYINT UNSIGNED NULL, firmas TINYINT UNSIGNED NULL,
  confirmada TINYINT(1) NOT NULL DEFAULT 0,
  cargado_por BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY p2p_evaluaciones_grupo_evaluado_id_instancia_index (grupo_evaluado_id, instancia),
  CONSTRAINT p2p_evaluaciones_escaneo_id_foreign FOREIGN KEY (escaneo_id) REFERENCES p2p_escaneos(id),
  CONSTRAINT p2p_evaluaciones_grupo_evaluado_id_foreign FOREIGN KEY (grupo_evaluado_id) REFERENCES grupos(id),
  CONSTRAINT p2p_evaluaciones_grupo_evaluador_id_foreign FOREIGN KEY (grupo_evaluador_id) REFERENCES grupos(id),
  CONSTRAINT p2p_evaluaciones_cargado_por_foreign FOREIGN KEY (cargado_por) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Docente que figura como autor: el primer administrador.
SET @mkt_docente = (SELECT id FROM users WHERE rol = 'admin' ORDER BY id LIMIT 1);

-- 2) Plantillas por etapa (los archivos van en storage/app/private/materiales-modulos/marketing/).
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-0', '3rd Course – STEAM Guidelines for Marketing Subject (PDF)', 'materiales-modulos/marketing/STEAM_Guidelines_Marketing_3rd_BATAN.pdf', 'STEAM_Guidelines_Marketing_3rd_BATAN.pdf', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/STEAM_Guidelines_Marketing_3rd_BATAN.pdf');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-0', 'Brainstorming chart (Word)', 'materiales-modulos/marketing/Stage0_Brainstorming_Chart.docx', 'Stage0_Brainstorming_Chart.docx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage0_Brainstorming_Chart.docx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-1', 'Segmentation template (Word)', 'materiales-modulos/marketing/Stage1_Segmentation_Template.docx', 'Stage1_Segmentation_Template.docx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage1_Segmentation_Template.docx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-2', 'Cost chart in Gs. (Excel)', 'materiales-modulos/marketing/Stage2_Cost_Chart_Gs.xlsx', 'Stage2_Cost_Chart_Gs.xlsx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage2_Cost_Chart_Gs.xlsx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-3', 'Branding Identity Book template (Word)', 'materiales-modulos/marketing/Stage3_Branding_Identity_Book_Template.docx', 'Stage3_Branding_Identity_Book_Template.docx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage3_Branding_Identity_Book_Template.docx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-3', 'Colour and typography guide (Word)', 'materiales-modulos/marketing/Stage3_Colour_and_Typography_Guide.docx', 'Stage3_Colour_and_Typography_Guide.docx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage3_Colour_and_Typography_Guide.docx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-5', 'Survey guide (Word)', 'materiales-modulos/marketing/Stage5_Survey_Guide.docx', 'Stage5_Survey_Guide.docx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage5_Survey_Guide.docx');
INSERT INTO archivos_modulos (modulo, etapa, titulo, archivo, nombre_original, activo, user_id, created_at, updated_at)
  SELECT 'marketing', 'mkt-6', 'Media plan chart (Excel)', 'materiales-modulos/marketing/Stage6_Media_Plan_Chart.xlsx', 'Stage6_Media_Plan_Chart.xlsx', 1, @mkt_docente, NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND NOT EXISTS (SELECT 1 FROM archivos_modulos WHERE modulo = 'marketing' AND archivo = 'materiales-modulos/marketing/Stage6_Media_Plan_Chart.xlsx');

-- 3) Una tarea por etapa para cada grupo activo de 3° BATAN A y B de 2027.
-- mkt-0
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 0 · Kick-off and brainstorming', 'Marketing',
  'Choose a product idea for the theme "Materials Science, Design, Consumption and Quality of Life". Use the brainstorming chart to decide what it is made of, how it looks, why people would buy it and how it improves their daily lives.

Steps
1. Read the SIL STEAM document: rationale, SDGs and general objective.
2. Create the Group Folder in Teams and save every piece of evidence there.
3. Fill in the brainstorming chart: Materials Science, Design, Consumption and Quality of Life.
4. Choose one product and write one paragraph explaining the choice.

Deliverable: the completed brainstorming chart and the paragraph with your chosen idea.
Remember: your product must respond to an SDG and improve daily life. Being tasty or pretty is not enough.',
  '2027-03-19 23:59:00', 'mkt-0', 'archivo', 0, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-0');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 0 · Kick-off and brainstorming', NULL, '2027-03-19 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 0 · Kick-off and brainstorming' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 0 · Kick-off and brainstorming', NULL, '2027-03-19 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 0 · Kick-off and brainstorming' AND YEAR(p.vence_en) = 2027);
-- mkt-1
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 1 · Segmentation', 'Marketing',
  'Describe your brand''s customer segment: the general market and the specific target market.

Steps
1. Define the general market.
2. Define the specific target market using the five criteria: Geography, Demographics, Psychographics, Benefits sought and Usage rate.
3. Explain why this segment needs your product.

Deliverable: the text with both markets and the five criteria.
Remember: "for everyone" is not a target. Your target needs an age range, a socioeconomic level and a lifestyle.',
  '2027-03-31 23:59:00', 'mkt-1', 'archivo', 0, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-1');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 1 · Segmentation', NULL, '2027-03-31 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 1 · Segmentation' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 1 · Segmentation', NULL, '2027-03-31 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 1 · Segmentation' AND YEAR(p.vence_en) = 2027);
-- mkt-2
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 2 · Product', 'Marketing',
  'Describe your product features, explain what makes it different from others in the market and fill in the cost chart.

Steps
1. List the product features.
2. Answer: what makes your product different from others in the market?
3. Fill in the cost chart in guaraníes: product materials, packaging, labeling and promotion materials.

Deliverable: features, competitive advantage and cost chart.
Remember: use real prices. The cost chart will also be used for the price and in Accounting. Do not leave the packaging and the label out of the cost.',
  '2027-04-23 23:59:00', 'mkt-2', 'archivo', 0, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-2');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 2 · Product', NULL, '2027-04-23 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 2 · Product' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 2 · Product', NULL, '2027-04-23 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 2 · Product' AND YEAR(p.vence_en) = 2027);
-- mkt-3
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 3 · Branding Identity Book', 'Marketing',
  'Create your Branding Identity Book: brand name and mark, colours in three formats, typography and at least three mockups.

Steps
1. Brand name and mark. Discuss the brand''s "look and feel". Define the final name and whether the logo has a brand mark.
2. Colours. Use one to three colours: one main colour and one alternative colour for descriptive texts. Give each one in CMYK, RGB and HEX.
3. Typography. Choose about two fonts from Google Fonts or dafont: one for the brand name and one for texts. Explain the name, style and weight of each.
4. Mockups. Create at least three mockups of your own: merchandising and a realistic packaging with information labelling.

Deliverable: the Branding Identity Book as a PDF, shown in class at the end of May.
Remember: "realistic" means your group can really make it for the defense. From April on, start your macro document in Word and make sure every member has the updated files.',
  '2027-05-28 23:59:00', 'mkt-3', 'archivo', 0, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-3');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 3 · Branding Identity Book', NULL, '2027-05-28 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 3 · Branding Identity Book' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 3 · Branding Identity Book', NULL, '2027-05-28 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 3 · Branding Identity Book' AND YEAR(p.vence_en) = 2027);
-- mkt-4-1
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery', 'Marketing',
  'Bring your physical packaging with the real product inside. This is a first physical prototype of the packaging and the label.

Checklist (bring each item, not only the digital image)
- The container or package.
- The label, with product information: ingredients or materials, how to store it and warnings.
- The real product inside.

Upload to the platform
- Photos of the packaging: front, back and label (at least 3 photos). You may add the May digital mockup to compare.
- Which material you used and why it changed from the mockup, one line per change.

Remember: bringing the physical product is the delivery. The digital image alone does not count as progress.',
  '2027-07-02 23:59:00', 'mkt-4-1', 'fisica', 1, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-4-1');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery', 'Fecha a confirmar', '2027-07-02 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery', 'Fecha a confirmar', '2027-07-02 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · 1st physical delivery' AND YEAR(p.vence_en) = 2027);
-- mkt-4-2
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery', 'Marketing',
  'Bring an improved version of your physical packaging, with the real product inside. It must show the improvements suggested by your teacher and by your peers in the P2P evaluation.

Checklist
- The container or package.
- The complete information label.
- The real product inside.

Upload to the platform
- Photos of the packaging: front, back and label (at least 3 photos).
- The improvements you applied, one line per improvement (for example: "Bigger logo, as our peers suggested").

Remember: do not change to a generic container, like a zip bag, without explaining why.',
  '2027-09-16 23:59:00', 'mkt-4-2', 'fisica', 1, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-4-2');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery', 'Fecha a confirmar', '2027-09-16 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery', 'Fecha a confirmar', '2027-09-16 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · 2nd physical delivery' AND YEAR(p.vence_en) = 2027);
-- mkt-4-3
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)', 'Marketing',
  'Present your finished packaging with the real product at the defense.

Checklist
- The finished packaging.
- The complete information label.
- The real product inside.

Upload to the platform
- Photos of the final packaging: front, back and label (at least 3 photos).
- The improvements you applied since the 2nd delivery, one line per improvement.

At the defense, your group presents the five Marketing indicators, the macro document and the final packaging with the product.',
  '2027-11-12 23:59:00', 'mkt-4-3', 'fisica', 1, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-4-3');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)', 'Fecha a confirmar', '2027-11-12 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)', 'Fecha a confirmar', '2027-11-12 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 4 · Packaging Evolution Book · Final delivery (defense)' AND YEAR(p.vence_en) = 2027);
-- mkt-5
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 5 · Market Research (with Maths)', 'Marketing',
  'Plan and carry out a market research study about your product, together with Maths.

Steps
1. Research problem. What do you want to learn? State your hypothesis and objectives: level of interest, price range and brand perception.
2. Target audience. Use the buyer persona. Respondents must match the target''s age, gender and socioeconomic level, with a balance of about 50/50.
3. Survey design. Write 8 to 10 questions: closed and multiple choice, with only one or two open questions.
4. Approval. Upload the questionnaire here and wait for approval before sending it.
5. Implementation. Collect at least 60 answers with Google Forms or in person.
6. Data analysis. Tabulate the answers and show percentages in bar or pie charts.
7. Interpretation and conclusions. Explain what the data shows, whether the idea is confirmed or needs changes, and which decisions you will make.

Deliverables: first the questionnaire (step 1 on the platform); after approval, the report with tables, charts and conclusions (step 2).
No survey can be distributed without the approval of the Maths or the Marketing teacher. Do not survey only your classmates if your target is different.',
  '2027-08-27 23:59:00', 'mkt-5', 'encuesta', 1, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-5');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 5 · Market Research (with Maths)', 'Fecha a confirmar', '2027-08-27 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 5 · Market Research (with Maths)' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 5 · Market Research (with Maths)', 'Fecha a confirmar', '2027-08-27 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 5 · Market Research (with Maths)' AND YEAR(p.vence_en) = 2027);
-- mkt-6
INSERT INTO aula_tareas (grupo_id, docente_id, titulo, materia, consigna, vence_en, etapa, tipo, fecha_a_confirmar, permite_nueva_entrega, created_at, updated_at)
  SELECT g.id, @mkt_docente, 'Marketing · Stage 6 · Media Plan', 'Marketing',
  'Explain the advertising and PR tactics you will use, with the type of media, objective, content, frequency and estimated cost of each one.

Steps
1. Choose the channels: social media, paid ads, influencers, school events and others.
2. For each one, complete the media plan chart: media, type, objective, content or action, frequency and estimated cost.
3. Add up the total cost and check that it fits the budget from the Product stage.

Deliverable: the media plan chart with the total cost.
Remember: every action needs an objective. A free action is also data (Gs. 0). Do not list social networks without frequency or content.',
  '2027-10-15 23:59:00', 'mkt-6', 'archivo', 1, 0, NOW(), NOW()
  FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND @mkt_docente IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM aula_tareas t WHERE t.grupo_id = g.id AND t.etapa = 'mkt-6');
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN A', 'Marketing', 'Marketing · Stage 6 · Media Plan', 'Fecha a confirmar', '2027-10-15 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'A')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN A' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 6 · Media Plan' AND YEAR(p.vence_en) = 2027);
INSERT INTO aula_plazos (docente_id, curso, materia, etapa, descripcion, vence_en, created_at, updated_at)
  SELECT @mkt_docente, '3ro BATAN B', 'Marketing', 'Marketing · Stage 6 · Media Plan', 'Fecha a confirmar', '2027-10-15 23:59:00', NOW(), NOW() FROM DUAL
  WHERE @mkt_docente IS NOT NULL AND EXISTS (SELECT 1 FROM grupos g WHERE g.anio = 2027 AND g.activo = 1 AND g.curso LIKE '3%' AND UPPER(TRIM(g.especialidad)) = 'BATAN' AND UPPER(TRIM(g.seccion)) IN ('A','B') AND UPPER(TRIM(g.seccion)) = 'B')
  AND NOT EXISTS (SELECT 1 FROM aula_plazos p WHERE p.curso = '3ro BATAN B' AND p.materia = 'Marketing' AND p.etapa = 'Marketing · Stage 6 · Media Plan' AND YEAR(p.vence_en) = 2027);

