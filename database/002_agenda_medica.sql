CREATE TABLE IF NOT EXISTS agenda_medica (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 medico_id INT NOT NULL,
 titulo VARCHAR(100) NOT NULL,
 inicio DATETIME NOT NULL,
 fin DATETIME NOT NULL,
 estado ENUM('programada','completada','cancelada') NOT NULL DEFAULT 'programada',
 creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (medico_id) REFERENCES user(pk_user) ON DELETE RESTRICT,
 CONSTRAINT chk_agenda_intervalo CHECK (fin > inicio),
 INDEX idx_agenda_medico_fecha (medico_id,inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO migraciones(version) VALUES ('002_agenda_medica');
