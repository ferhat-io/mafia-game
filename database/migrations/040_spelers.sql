-- Spelers: profiel, post, contacten, uitnodigingen en herstel van het wachtwoord.

ALTER TABLE users
  ADD bio VARCHAR(500) NULL AFTER avatar,
  ADD register_ip VARCHAR(45) NOT NULL DEFAULT '' AFTER last_ip,
  ADD name_changed_at DATETIME NULL;

CREATE TABLE name_changes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  old_name VARCHAR(20) NOT NULL,
  new_name VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY name_changes_old (old_name, created_at),
  CONSTRAINT name_changes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_contacts (
  user_id INT UNSIGNED NOT NULL,
  other_id INT UNSIGNED NOT NULL,
  kind ENUM('contact', 'friend', 'blocked', 'muted') NOT NULL,
  note VARCHAR(160) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, kind, other_id),
  KEY player_contacts_other (other_id, kind),
  CONSTRAINT player_contacts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT player_contacts_other_fk FOREIGN KEY (other_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_ratings (
  user_id INT UNSIGNED NOT NULL,
  rater_id INT UNSIGNED NOT NULL,
  score TINYINT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, rater_id),
  CONSTRAINT player_ratings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT player_ratings_rater FOREIGN KEY (rater_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE profile_comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  message VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY profile_comments_user (user_id, id),
  KEY profile_comments_author (author_id, created_at),
  CONSTRAINT profile_comments_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT profile_comments_author_fk FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  subject VARCHAR(60) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  read_at DATETIME NULL,
  sender_deleted TINYINT(1) NOT NULL DEFAULT 0,
  receiver_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY messages_receiver (receiver_id, receiver_deleted, read_at),
  KEY messages_sender (sender_id, created_at),
  CONSTRAINT messages_sender_fk FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT messages_receiver_fk FOREIGN KEY (receiver_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Welke berichten al gemeld zijn; de melding zelf staat in player_reports.
CREATE TABLE message_reports (
  message_id BIGINT UNSIGNED PRIMARY KEY,
  reporter_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT message_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  token_hash CHAR(64) NULL UNIQUE,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY password_resets_ip (ip, created_at),
  CONSTRAINT password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE referrals (
  user_id INT UNSIGNED PRIMARY KEY,
  inviter_id INT UNSIGNED NOT NULL,
  crystals INT UNSIGNED NOT NULL DEFAULT 0,
  user_ip VARCHAR(45) NOT NULL DEFAULT '',
  inviter_ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY referrals_inviter (inviter_id, created_at),
  KEY referrals_ip (user_ip),
  CONSTRAINT referrals_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT referrals_inviter_fk FOREIGN KEY (inviter_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE saved_searches (
  user_id INT UNSIGNED PRIMARY KEY,
  filters VARCHAR(500) NOT NULL,
  CONSTRAINT saved_searches_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
