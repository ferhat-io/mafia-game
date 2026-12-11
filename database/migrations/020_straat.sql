-- De straat: gevechten, vechttent, ladder, achterbuurt, huurmoorden en brandstichting.

CREATE TABLE tent_fighters (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL,
  level SMALLINT UNSIGNED NOT NULL,
  strength INT UNSIGNED NOT NULL,
  agility INT UNSIGNED NOT NULL,
  guard_skill INT UNSIGNED NOT NULL,
  weapon_name VARCHAR(60) NOT NULL,
  weapon_power INT UNSIGNED NOT NULL,
  armor_power INT UNSIGNED NOT NULL,
  health INT UNSIGNED NOT NULL,
  reward BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tent_wins (
  user_id INT UNSIGNED NOT NULL,
  fighter_id SMALLINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, fighter_id),
  CONSTRAINT tent_wins_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT tent_wins_fighter FOREIGN KEY (fighter_id) REFERENCES tent_fighters (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fights (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attacker_id INT UNSIGNED NOT NULL,
  defender_id INT UNSIGNED NULL,
  fighter_id SMALLINT UNSIGNED NULL,
  outcome ENUM('won', 'lost', 'draw', 'guarded') NOT NULL,
  finish ENUM('mug', 'beat', 'leave') NULL,
  cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  xp BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ladder_points SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  report TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY fights_attacker (attacker_id, created_at),
  KEY fights_defender (defender_id, created_at),
  CONSTRAINT fights_attacker_fk FOREIGN KEY (attacker_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fights_defender_fk FOREIGN KEY (defender_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fights_fighter_fk FOREIGN KEY (fighter_id) REFERENCES tent_fighters (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ladders (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL UNIQUE,
  min_level SMALLINT UNSIGNED NOT NULL,
  max_level SMALLINT UNSIGNED NULL,
  prize_cash BIGINT UNSIGNED NOT NULL,
  prize_crystals INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE ladder_members (
  user_id INT UNSIGNED PRIMARY KEY,
  ladder_id SMALLINT UNSIGNED NOT NULL,
  score INT UNSIGNED NOT NULL,
  wins INT UNSIGNED NOT NULL DEFAULT 0,
  losses INT UNSIGNED NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL,
  KEY ladder_members_score (ladder_id, score),
  CONSTRAINT ladder_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT ladder_members_ladder FOREIGN KEY (ladder_id) REFERENCES ladders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ladder_results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ladder_id SMALLINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  ended_on DATE NOT NULL,
  place SMALLINT UNSIGNED NOT NULL,
  score INT UNSIGNED NOT NULL,
  cash BIGINT UNSIGNED NOT NULL,
  crystals INT UNSIGNED NOT NULL,
  KEY ladder_results_week (ladder_id, ended_on),
  CONSTRAINT ladder_results_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT ladder_results_ladder FOREIGN KEY (ladder_id) REFERENCES ladders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE street_searches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  place VARCHAR(20) NOT NULL,
  outcome ENUM('nothing', 'cash', 'item', 'crystals', 'jail', 'hospital') NOT NULL,
  amount INT UNSIGNED NOT NULL DEFAULT 0,
  message VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY street_searches_user (user_id, created_at),
  CONSTRAINT street_searches_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE hit_jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  target_id INT UNSIGNED NOT NULL,
  cost BIGINT UNSIGNED NOT NULL,
  is_anonymous TINYINT(1) NOT NULL,
  minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY hit_jobs_user (user_id, created_at),
  KEY hit_jobs_target (target_id, created_at),
  CONSTRAINT hit_jobs_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT hit_jobs_target_fk FOREIGN KEY (target_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE arsons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  target_id INT UNSIGNED NOT NULL,
  is_success TINYINT(1) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY arsons_user (user_id, created_at),
  KEY arsons_target (target_id, created_at),
  CONSTRAINT arsons_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT arsons_target_fk FOREIGN KEY (target_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
