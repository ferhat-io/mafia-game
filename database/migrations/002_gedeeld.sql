-- Gedeeld door alle onderdelen: voorwerpen, spelerstand, overdrachten, instellingen en crons.

CREATE TABLE settings (
  name VARCHAR(80) PRIMARY KEY,
  value TEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE cron_runs (
  name VARCHAR(80) PRIMARY KEY,
  ran_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE item_types (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  icon VARCHAR(40) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL DEFAULT '',
  buy_price BIGINT UNSIGNED NOT NULL DEFAULT 0,
  sell_price BIGINT UNSIGNED NOT NULL DEFAULT 0,
  is_buyable TINYINT(1) NOT NULL DEFAULT 1,
  weapon_power INT UNSIGNED NOT NULL DEFAULT 0,
  armor_power INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT items_type FOREIGN KEY (type_id) REFERENCES item_types (id)
) ENGINE=InnoDB;

CREATE TABLE item_effects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id INT UNSIGNED NOT NULL,
  stat VARCHAR(30) NOT NULL,
  amount INT NOT NULL,
  unit ENUM('fixed', 'percent') NOT NULL DEFAULT 'fixed',
  CONSTRAINT item_effects_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inventory (
  user_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (user_id, item_id),
  CONSTRAINT inventory_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT inventory_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transfers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('cash', 'crystals', 'item', 'bank', 'cyber') NOT NULL,
  from_id INT UNSIGNED NOT NULL,
  to_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NULL,
  amount BIGINT UNSIGNED NOT NULL,
  from_ip VARCHAR(45) NOT NULL DEFAULT '',
  to_ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY transfers_from (from_id, created_at),
  KEY transfers_to (to_id, created_at)
) ENGINE=InnoDB;

ALTER TABLE players
  ADD cyber_bank BIGINT UNSIGNED NULL AFTER bank,
  ADD weapon_id INT UNSIGNED NULL,
  ADD second_weapon_id INT UNSIGNED NULL,
  ADD armor_id INT UNSIGNED NULL,
  ADD travel_until DATETIME NULL,
  ADD bodyguard_until DATETIME NULL,
  ADD fed_jail_until DATETIME NULL,
  ADD fed_jail_reason VARCHAR(255) NOT NULL DEFAULT '',
  ADD mail_ban_until DATETIME NULL,
  ADD forum_ban_until DATETIME NULL,
  ADD job_rank_id INT UNSIGNED NULL,
  ADD course_id INT UNSIGNED NULL,
  ADD course_until DATETIME NULL,
  ADD gang_id INT UNSIGNED NULL,
  ADD gang_joined_at DATETIME NULL,
  ADD company_points INT UNSIGNED NOT NULL DEFAULT 0,
  ADD street_turns INT UNSIGNED NOT NULL DEFAULT 25,
  ADD fights_won INT UNSIGNED NOT NULL DEFAULT 0,
  ADD fights_lost INT UNSIGNED NOT NULL DEFAULT 0,
  ADD CONSTRAINT players_weapon FOREIGN KEY (weapon_id) REFERENCES items (id) ON DELETE SET NULL,
  ADD CONSTRAINT players_second_weapon FOREIGN KEY (second_weapon_id) REFERENCES items (id) ON DELETE SET NULL,
  ADD CONSTRAINT players_armor FOREIGN KEY (armor_id) REFERENCES items (id) ON DELETE SET NULL;

ALTER TABLE users ADD avatar VARCHAR(120) NULL AFTER gender;

ALTER TABLE crimes ADD loot_item_id INT UNSIGNED NULL AFTER loot;

DROP TABLE loot;
