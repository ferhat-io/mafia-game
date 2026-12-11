-- Basis van de bendes, zodat profielen en lijsten er al naar kunnen verwijzen.

CREATE TABLE gangs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL UNIQUE,
  tag VARCHAR(6) NOT NULL DEFAULT '',
  description TEXT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

ALTER TABLE players ADD CONSTRAINT players_gang FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE SET NULL;
