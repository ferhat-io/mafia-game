-- Bendes: kas, rechten, sollicitaties, prikbord, misdaden, oorlogen en wapenkamer.

ALTER TABLE gangs
  ADD announcement TEXT NULL AFTER description,
  ADD cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ADD crystals INT UNSIGNED NOT NULL DEFAULT 0,
  ADD respect INT UNSIGNED NOT NULL DEFAULT 100,
  ADD capacity SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  ADD leader_id INT UNSIGNED NULL,
  ADD underboss_id INT UNSIGNED NULL,
  ADD KEY gangs_respect (respect),
  ADD CONSTRAINT gangs_leader FOREIGN KEY (leader_id) REFERENCES users (id) ON DELETE SET NULL,
  ADD CONSTRAINT gangs_underboss FOREIGN KEY (underboss_id) REFERENCES users (id) ON DELETE SET NULL;

CREATE TABLE gang_rights (
  gang_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  permission VARCHAR(20) NOT NULL,
  PRIMARY KEY (gang_id, user_id, permission),
  CONSTRAINT gang_rights_gang FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_rights_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gang_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  motivation VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  UNIQUE KEY gang_applications_once (user_id, gang_id),
  CONSTRAINT gang_applications_gang FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_applications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gang_id INT UNSIGNED NOT NULL,
  kind ENUM('members', 'vault', 'armory', 'crime', 'war', 'settings') NOT NULL,
  icon VARCHAR(40) NOT NULL,
  message VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY gang_events_gang (gang_id, kind, id),
  CONSTRAINT gang_events_gang_fk FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gang_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  KEY gang_posts_gang (gang_id, id),
  CONSTRAINT gang_posts_gang_fk FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_posts_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_crimes (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  icon VARCHAR(40) NOT NULL,
  members_needed SMALLINT UNSIGNED NOT NULL,
  cash_min BIGINT UNSIGNED NOT NULL,
  cash_max BIGINT UNSIGNED NOT NULL,
  success_chance TINYINT UNSIGNED NOT NULL DEFAULT 50,
  start_text VARCHAR(500) NOT NULL,
  success_text VARCHAR(500) NOT NULL,
  fail_text VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE gang_jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gang_id INT UNSIGNED NOT NULL,
  crime_id SMALLINT UNSIGNED NOT NULL,
  starter_id INT UNSIGNED NULL,
  outcome ENUM('busy', 'success', 'failed', 'cancelled') NOT NULL DEFAULT 'busy',
  cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  report TEXT NULL,
  started_at DATETIME NOT NULL,
  ready_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  KEY gang_jobs_gang (gang_id, outcome),
  KEY gang_jobs_ready (outcome, ready_at),
  CONSTRAINT gang_jobs_gang_fk FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_jobs_crime_fk FOREIGN KEY (crime_id) REFERENCES gang_crimes (id) ON DELETE CASCADE,
  CONSTRAINT gang_jobs_starter_fk FOREIGN KEY (starter_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE gang_wars (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attacker_id INT UNSIGNED NOT NULL,
  defender_id INT UNSIGNED NOT NULL,
  attacker_wins INT UNSIGNED NOT NULL DEFAULT 0,
  defender_wins INT UNSIGNED NOT NULL DEFAULT 0,
  surrender_by INT UNSIGNED NULL,
  surrender_message VARCHAR(255) NOT NULL DEFAULT '',
  started_at DATETIME NOT NULL,
  UNIQUE KEY gang_wars_pair (attacker_id, defender_id),
  CONSTRAINT gang_wars_attacker FOREIGN KEY (attacker_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_wars_defender FOREIGN KEY (defender_id) REFERENCES gangs (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_fights (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  winner_id INT UNSIGNED NOT NULL,
  loser_id INT UNSIGNED NOT NULL,
  winner_gang_id INT UNSIGNED NULL,
  loser_gang_id INT UNSIGNED NULL,
  respect SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY gang_fights_winner (winner_gang_id, id),
  KEY gang_fights_loser (loser_gang_id, id),
  CONSTRAINT gang_fights_winner_fk FOREIGN KEY (winner_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT gang_fights_loser_fk FOREIGN KEY (loser_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT gang_fights_winner_gang FOREIGN KEY (winner_gang_id) REFERENCES gangs (id) ON DELETE SET NULL,
  CONSTRAINT gang_fights_loser_gang FOREIGN KEY (loser_gang_id) REFERENCES gangs (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE gang_items (
  gang_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  PRIMARY KEY (gang_id, item_id),
  CONSTRAINT gang_items_gang FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_items_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gang_loans (
  gang_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  lent_at DATETIME NOT NULL,
  PRIMARY KEY (gang_id, user_id, item_id),
  CONSTRAINT gang_loans_gang FOREIGN KEY (gang_id) REFERENCES gangs (id) ON DELETE CASCADE,
  CONSTRAINT gang_loans_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT gang_loans_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;
