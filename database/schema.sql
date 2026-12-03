CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
 username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','tecnico','consulta') NOT NULL DEFAULT 'consulta', active BOOLEAN NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rooms (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL UNIQUE,
 description TEXT NOT NULL,
 responsible VARCHAR(120) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
CREATE TABLE equipment (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(50) NOT NULL UNIQUE,
 type VARCHAR(60) NOT NULL, brand VARCHAR(100) NOT NULL DEFAULT '', model VARCHAR(120) NOT NULL DEFAULT '',
 room_id INT UNSIGNED NULL, FOREIGN KEY(room_id) REFERENCES rooms(id),
 serial VARCHAR(120) NULL UNIQUE, location VARCHAR(120) NOT NULL, responsible VARCHAR(120) NOT NULL DEFAULT '',
 status ENUM('Operativo','En diagnóstico','En reparación','Fuera de servicio','Baja') NOT NULL DEFAULT 'Operativo',
 acquired_on DATE NULL, warranty_until DATE NULL, notes TEXT NOT NULL,
 version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE components (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, equipment_id INT UNSIGNED NOT NULL,
 category VARCHAR(60) NOT NULL, description VARCHAR(255) NOT NULL, serial VARCHAR(120) NOT NULL DEFAULT '',
 installed_on DATE NULL, removed_on DATE NULL, notes TEXT NOT NULL,
 FOREIGN KEY(equipment_id) REFERENCES equipment(id)
) ENGINE=InnoDB;
CREATE TABLE software (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, equipment_id INT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL, version VARCHAR(80) NOT NULL DEFAULT '', category VARCHAR(60) NOT NULL,
 license VARCHAR(120) NOT NULL DEFAULT '', installed_on DATE NULL, notes TEXT NOT NULL,
 FOREIGN KEY(equipment_id) REFERENCES equipment(id)
) ENGINE=InnoDB;
CREATE TABLE interfaces (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, equipment_id INT UNSIGNED NOT NULL,
 name VARCHAR(80) NOT NULL, mac VARCHAR(17) NULL UNIQUE, ip VARCHAR(45) NULL,
 allocation ENUM('DHCP','Estática') NOT NULL DEFAULT 'DHCP', mask VARCHAR(45) NOT NULL DEFAULT '',
 gateway VARCHAR(45) NOT NULL DEFAULT '', dns VARCHAR(255) NOT NULL DEFAULT '',
 hostname VARCHAR(120) NOT NULL DEFAULT '', vlan VARCHAR(30) NOT NULL DEFAULT '', switch_port VARCHAR(120) NOT NULL DEFAULT '',
 notes TEXT NOT NULL, FOREIGN KEY(equipment_id) REFERENCES equipment(id)
) ENGINE=InnoDB;
CREATE TABLE maintenance (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, equipment_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 performed_on DATE NOT NULL, scope ENUM('Hardware','Software','Mixto') NOT NULL,
 kind ENUM('Preventivo','Correctivo') NOT NULL, description TEXT NOT NULL, result TEXT NOT NULL,
 parts TEXT NOT NULL, cost DECIMAL(12,2) NOT NULL DEFAULT 0, next_due DATE NULL,
 cancelled BOOLEAN NOT NULL DEFAULT 0, cancellation_reason VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(equipment_id) REFERENCES equipment(id), FOREIGN KEY(user_id) REFERENCES users(id),
 INDEX(next_due)
) ENGINE=InnoDB;
CREATE TABLE diagnostics (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, equipment_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 diagnosed_on DATE NOT NULL, symptom TEXT NOT NULL, tests TEXT NOT NULL, conclusion TEXT NOT NULL,
 priority ENUM('Baja','Media','Alta','Crítica') NOT NULL DEFAULT 'Media',
 status ENUM('Abierto','En proceso','Resuelto') NOT NULL DEFAULT 'Abierto', resolution TEXT NOT NULL,
 closed_by INT UNSIGNED NULL, closed_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(equipment_id) REFERENCES equipment(id), FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(closed_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE guides (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, category VARCHAR(60) NOT NULL,
 body TEXT NOT NULL, user_id INT UNSIGNED NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE downloads (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, version VARCHAR(80) NOT NULL DEFAULT '',
 os VARCHAR(80) NOT NULL, category VARCHAR(60) NOT NULL, relative_path VARCHAR(500) NOT NULL,
 license VARCHAR(120) NOT NULL DEFAULT '', sha256 VARCHAR(64) NOT NULL DEFAULT '', description TEXT NOT NULL
) ENGINE=InnoDB;
CREATE TABLE audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, action VARCHAR(60) NOT NULL,
 entity VARCHAR(40) NOT NULL, entity_id INT UNSIGNED NULL, detail MEDIUMTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(80) NOT NULL, ip VARCHAR(45) NOT NULL,
 attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(username,attempted_at), INDEX(ip,attempted_at)
) ENGINE=InnoDB;

-- ET10: ejecutar sobre et10_equipos antes de reemplazar el código.
-- Conserva todos los datos importados. MariaDB 10.4+. Puede repetirse.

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

CREATE TABLE IF NOT EXISTS equipment_credentials (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 equipment_id INT UNSIGNED NULL,
 room_id INT UNSIGNED NULL,
 username VARCHAR(120) NOT NULL,
 secret VARBINARY(8192) NOT NULL,
 FOREIGN KEY (equipment_id) REFERENCES equipment(id),
 FOREIGN KEY (room_id) REFERENCES rooms(id),
 CHECK ((equipment_id IS NULL) <> (room_id IS NULL)),
 UNIQUE (equipment_id, username),
 UNIQUE (room_id, username)
) ENGINE=InnoDB;
