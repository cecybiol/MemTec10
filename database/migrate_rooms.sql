-- MariaDB 10.6+. Ejecutar sobre la base existente; no usar schema.sql.
CREATE TABLE IF NOT EXISTS rooms (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL UNIQUE,
 description TEXT NOT NULL,
 responsible VARCHAR(120) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

ALTER TABLE equipment MODIFY type VARCHAR(60) NOT NULL;
ALTER TABLE equipment ADD COLUMN IF NOT EXISTS room_id INT UNSIGNED NULL REFERENCES rooms(id);
INSERT INTO rooms(name,description,responsible)
 SELECT DISTINCT COALESCE(NULLIF(TRIM(location),''),'Sin asignar'),'Ubicación recuperada del inventario',''
 FROM equipment
 ON DUPLICATE KEY UPDATE name=VALUES(name);
UPDATE equipment e JOIN rooms r ON r.name=COALESCE(NULLIF(TRIM(e.location),''),'Sin asignar')
 SET e.room_id=r.id, e.location=r.name WHERE e.room_id IS NULL;
