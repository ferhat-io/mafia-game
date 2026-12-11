-- Beheer: logboek en notities van de crew, aanmeldingen en geblokkeerde spelers.

ALTER TABLE users
  ADD banned_until DATETIME NULL,
  ADD ban_reason VARCHAR(255) NOT NULL DEFAULT '',
  ADD logout_at DATETIME NULL;

-- Elke actie van de crew; de namen staan erbij voor als een account verdwijnt.
CREATE TABLE staff_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NULL,
  staff_name VARCHAR(20) NOT NULL,
  kind VARCHAR(20) NOT NULL,
  message VARCHAR(500) NOT NULL,
  target_id INT UNSIGNED NULL,
  target_name VARCHAR(20) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY staff_logs_staff (staff_id, created_at),
  KEY staff_logs_target (target_id, created_at),
  KEY staff_logs_kind (kind, created_at),
  CONSTRAINT staff_logs_staff_fk FOREIGN KEY (staff_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT staff_logs_target_fk FOREIGN KEY (target_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Notities over een speler; zonder speler horen ze bij het notitieblok van de crew.
CREATE TABLE staff_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  author_id INT UNSIGNED NULL,
  author_name VARCHAR(20) NOT NULL,
  body VARCHAR(1000) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY staff_notes_user (user_id, id),
  CONSTRAINT staff_notes_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT staff_notes_author_fk FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Wie zich wanneer aanmeldde, en vanaf welk adres.
CREATE TABLE logins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY logins_user (user_id, created_at),
  KEY logins_ip (ip, created_at),
  CONSTRAINT logins_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
