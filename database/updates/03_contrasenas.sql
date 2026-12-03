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
