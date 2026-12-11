-- Gemeenschap: forum, krant, polls, aankondigingen, stemmen, meldingen en contact.

CREATE TABLE forum_boards (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  icon VARCHAR(40) NOT NULL,
  read_role ENUM('member', 'staff', 'admin') NOT NULL DEFAULT 'member',
  topic_role ENUM('member', 'staff', 'admin') NOT NULL DEFAULT 'member',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE forum_topics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  board_id SMALLINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  author_name VARCHAR(20) NOT NULL,
  title VARCHAR(80) NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  last_post_at DATETIME NOT NULL,
  KEY forum_topics_board (board_id, is_pinned, last_post_at),
  CONSTRAINT forum_topics_board_fk FOREIGN KEY (board_id) REFERENCES forum_boards (id),
  CONSTRAINT forum_topics_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE forum_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  author_name VARCHAR(20) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  edited_by VARCHAR(20) NULL,
  KEY forum_posts_topic (topic_id, id),
  KEY forum_posts_user (user_id, created_at),
  CONSTRAINT forum_posts_topic_fk FOREIGN KEY (topic_id) REFERENCES forum_topics (id) ON DELETE CASCADE,
  CONSTRAINT forum_posts_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE news_articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  body TEXT NOT NULL,
  image VARCHAR(40) NOT NULL DEFAULT '',
  author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY news_articles_created (created_at),
  CONSTRAINT news_articles_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE newspaper_ads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(60) NOT NULL,
  body VARCHAR(400) NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY newspaper_ads_expires (expires_at),
  CONSTRAINT newspaper_ads_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE polls (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(200) NOT NULL,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  KEY polls_closed (closed_at),
  CONSTRAINT polls_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE poll_options (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  poll_id INT UNSIGNED NOT NULL,
  label VARCHAR(120) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT poll_options_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE poll_votes (
  poll_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (poll_id, user_id),
  CONSTRAINT poll_votes_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE,
  CONSTRAINT poll_votes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT poll_votes_option FOREIGN KEY (option_id) REFERENCES poll_options (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  body TEXT NOT NULL,
  author_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT announcements_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tot welke aankondiging een speler gelezen heeft.
CREATE TABLE announcement_reads (
  user_id INT UNSIGNED PRIMARY KEY,
  last_id INT UNSIGNED NOT NULL,
  CONSTRAINT announcement_reads_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vote_claims (
  user_id INT UNSIGNED NOT NULL,
  site VARCHAR(40) NOT NULL,
  claimed_on DATE NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, site, claimed_on),
  CONSTRAINT vote_claims_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT UNSIGNED NULL,
  reported_id INT UNSIGNED NULL,
  post_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  status ENUM('open', 'handled', 'rejected') NOT NULL DEFAULT 'open',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY player_reports_status (status, created_at),
  CONSTRAINT player_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT player_reports_reported FOREIGN KEY (reported_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT player_reports_post FOREIGN KEY (post_id) REFERENCES forum_posts (id) ON DELETE SET NULL,
  CONSTRAINT player_reports_handler FOREIGN KEY (handled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(60) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(120) NOT NULL,
  body TEXT NOT NULL,
  ip VARCHAR(45) NOT NULL,
  status ENUM('open', 'handled') NOT NULL DEFAULT 'open',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY contact_messages_ip (ip, created_at),
  KEY contact_messages_status (status, created_at),
  CONSTRAINT contact_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT contact_messages_handler FOREIGN KEY (handled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;
