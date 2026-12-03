-- ET10: ejecutar sobre et10_equipos antes de reemplazar el código.
-- Conserva todos los datos importados. MariaDB 10.4+. Puede repetirse.
USE et10_equipos;
SET NAMES utf8mb4;
ALTER TABLE diagnostics ADD COLUMN IF NOT EXISTS program_name VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE diagnostics ADD COLUMN IF NOT EXISTS area VARCHAR(20) NOT NULL DEFAULT 'Mixto';
ALTER TABLE diagnostics ADD COLUMN IF NOT EXISTS test_type VARCHAR(60) NOT NULL DEFAULT 'Diagnóstico';
ALTER TABLE diagnostics ADD COLUMN IF NOT EXISTS measured_result TEXT NULL;
ALTER TABLE diagnostics ADD COLUMN IF NOT EXISTS test_outcome VARCHAR(30) NOT NULL DEFAULT 'Pendiente';
ALTER TABLE maintenance MODIFY kind ENUM('Preventivo','Correctivo','De mejora') NOT NULL;
ALTER TABLE maintenance MODIFY performed_on DATE NULL;
ALTER TABLE maintenance ADD COLUMN IF NOT EXISTS stage VARCHAR(30) NOT NULL DEFAULT 'Realizado';
ALTER TABLE maintenance ADD COLUMN IF NOT EXISTS scheduled_on DATE NULL;
ALTER TABLE maintenance ADD COLUMN IF NOT EXISTS action_type VARCHAR(80) NOT NULL DEFAULT 'Otro';
ALTER TABLE maintenance ADD COLUMN IF NOT EXISTS version INT NOT NULL DEFAULT 1;

-- El nombre del programa se recupera únicamente cuando aparece en el texto original.
UPDATE diagnostics SET program_name=CASE
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%memtest%' THEN 'MemTest86'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%pidstat%' THEN 'pidstat'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%ncdu%' THEN 'ncdu'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%fio%' OR LOWER(symptom) LIKE '%fio%' THEN 'fio'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%stress-ng%' OR LOWER(symptom) LIKE '%stress-ng%' THEN 'stress-ng'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%iostat%' OR LOWER(symptom) LIKE '%iostat%' THEN 'iostat'
 WHEN LOWER(SUBSTRING_INDEX(tests,'Fuentes:',1)) LIKE '%smartctl%' THEN 'smartctl'
 ELSE '' END
WHERE program_name='';
UPDATE diagnostics SET area=CASE
 WHEN program_name IN('MemTest86','smartctl','fio','stress-ng') THEN 'Hardware'
 WHEN program_name IN('pidstat','ncdu','iostat') THEN 'Software'
 ELSE 'Mixto' END,
 test_type=CASE WHEN program_name='fio' THEN 'Benchmark'
 WHEN program_name IN('pidstat','iostat') THEN 'Monitoreo'
 WHEN program_name='ncdu' THEN 'Información del sistema' ELSE 'Diagnóstico' END
WHERE measured_result IS NULL;
-- Conservar el resultado declarado: no concluir que un equipo fue reparado.
UPDATE diagnostics SET measured_result=CASE
 WHEN tests LIKE '%Resultado:%' THEN TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(tests,'Resultado:',-1),'SO declarado:',1))
 ELSE conclusion END WHERE measured_result IS NULL;
UPDATE maintenance SET action_type='Limpieza' WHERE action_type='Otro' AND (LOWER(description) LIKE '%limpi%' OR LOWER(description) LIKE '%polvo%');


-- Categorías de presentación solicitadas; identidad e historial se conservan.
UPDATE components SET category=CASE category
 WHEN 'Procesador' THEN 'CPU' WHEN 'Placa madre' THEN 'Motherboard'
 WHEN 'Almacenamiento' THEN 'Memoria secundaria' WHEN 'Periférico' THEN 'Periféricos' ELSE category END;
UPDATE software SET category=CASE
 WHEN category='Sistema operativo' THEN category
 WHEN category IN('Oficina','Ofimática') THEN 'Oficina'
 WHEN category IN('Desarrollo','Programación') THEN 'Programación'
 WHEN LOWER(name) REGEXP 'firefox|fifrefox|chrome|chome|chromee|chromium|brave|opera|edge' THEN 'Navegación'
 WHEN category IN('Sistema','Seguridad','Controlador') OR LOWER(name) REGEXP 'ncdu|smartctl|memtest|stress-ng|sysstat|iostat|pidstat|sysbench|rescuezilla|clonezilla|fio' THEN 'Sistema'
 ELSE 'Específicos' END;

SELECT 'ACTUALIZACION DE FICHAS COMPLETADA' AS resultado;
