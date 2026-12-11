-- Werk: banen, school, bankverrichtingen en bedrijven.

CREATE TABLE jobs (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  icon VARCHAR(40) NOT NULL,
  boss VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE job_ranks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  wage INT UNSIGNED NOT NULL,
  strength_gain INT UNSIGNED NOT NULL DEFAULT 0,
  labour_gain INT UNSIGNED NOT NULL DEFAULT 0,
  iq_gain INT UNSIGNED NOT NULL DEFAULT 0,
  strength_min INT UNSIGNED NOT NULL DEFAULT 0,
  labour_min INT UNSIGNED NOT NULL DEFAULT 0,
  iq_min INT UNSIGNED NOT NULL DEFAULT 0,
  KEY job_ranks_job (job_id, wage),
  CONSTRAINT job_ranks_job_fk FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE job_contracts (
  user_id INT UNSIGNED PRIMARY KEY,
  started_at DATETIME NOT NULL,
  paid_at DATETIME NOT NULL,
  KEY job_contracts_paid (paid_at),
  CONSTRAINT job_contracts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  icon VARCHAR(40) NOT NULL,
  description VARCHAR(255) NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  days SMALLINT UNSIGNED NOT NULL,
  strength INT UNSIGNED NOT NULL DEFAULT 0,
  agility INT UNSIGNED NOT NULL DEFAULT 0,
  guard_skill INT UNSIGNED NOT NULL DEFAULT 0,
  labour INT UNSIGNED NOT NULL DEFAULT 0,
  iq INT UNSIGNED NOT NULL DEFAULT 0,
  rob_skill INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE course_completions (
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  finished_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT course_completions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT course_completions_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bank_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  account ENUM('bank', 'cyber') NOT NULL,
  kind ENUM('open', 'deposit', 'withdraw', 'interest', 'sent', 'received') NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  fee BIGINT UNSIGNED NOT NULL DEFAULT 0,
  other_name VARCHAR(20) NULL,
  created_at DATETIME NOT NULL,
  KEY bank_entries_user (user_id, account, id),
  CONSTRAINT bank_entries_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE work_nights (
  task VARCHAR(40) NOT NULL,
  night DATE NOT NULL,
  PRIMARY KEY (task, night)
) ENGINE=InnoDB;

CREATE TABLE company_types (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  icon VARCHAR(40) NOT NULL,
  description VARCHAR(255) NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  start_spots SMALLINT UNSIGNED NOT NULL,
  growth SMALLINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE company_ranks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  wage INT UNSIGNED NOT NULL,
  strength_gain DECIMAL(8,2) NOT NULL DEFAULT 0,
  labour_gain DECIMAL(8,2) NOT NULL DEFAULT 0,
  iq_gain DECIMAL(8,2) NOT NULL DEFAULT 0,
  KEY company_ranks_type (type_id, wage),
  CONSTRAINT company_ranks_type_fk FOREIGN KEY (type_id) REFERENCES company_types (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE companies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type_id SMALLINT UNSIGNED NOT NULL,
  director_id INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(40) NOT NULL UNIQUE,
  description VARCHAR(500) NOT NULL DEFAULT '',
  is_hiring TINYINT(1) NOT NULL DEFAULT 1,
  spots SMALLINT UNSIGNED NOT NULL,
  cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  security INT UNSIGNED NOT NULL DEFAULT 0,
  rating INT UNSIGNED NOT NULL DEFAULT 0,
  customers BIGINT UNSIGNED NOT NULL DEFAULT 0,
  profit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  customers_before BIGINT UNSIGNED NOT NULL DEFAULT 0,
  profit_before BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY companies_type (type_id, rating),
  CONSTRAINT companies_type_fk FOREIGN KEY (type_id) REFERENCES company_types (id),
  CONSTRAINT companies_director FOREIGN KEY (director_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE company_members (
  user_id INT UNSIGNED PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  rank_id INT UNSIGNED NOT NULL,
  wage INT UNSIGNED NOT NULL,
  owed BIGINT UNSIGNED NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL,
  KEY company_members_company (company_id),
  CONSTRAINT company_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT company_members_company_fk FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT company_members_rank FOREIGN KEY (rank_id) REFERENCES company_ranks (id)
) ENGINE=InnoDB;

CREATE TABLE company_applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY company_applications_once (company_id, user_id),
  CONSTRAINT company_applications_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE,
  CONSTRAINT company_applications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE company_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY company_logs_company (company_id, id),
  CONSTRAINT company_logs_company_fk FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE company_robberies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  company_id INT UNSIGNED NOT NULL,
  is_success TINYINT(1) NOT NULL,
  cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY company_robberies_user (user_id, created_at),
  CONSTRAINT company_robberies_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT company_robberies_company FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE players
  ADD CONSTRAINT players_job_rank FOREIGN KEY (job_rank_id) REFERENCES job_ranks (id) ON DELETE SET NULL,
  ADD CONSTRAINT players_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE SET NULL;
