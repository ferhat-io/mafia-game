-- Winkels, marktplaats, kristalmarkt, spelerswinkels, VIP en casino.

CREATE TABLE shops (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  city_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  icon VARCHAR(40) NOT NULL DEFAULT 'store',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT shops_city FOREIGN KEY (city_id) REFERENCES cities (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shop_items (
  shop_id SMALLINT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (shop_id, item_id),
  CONSTRAINT shop_items_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
  CONSTRAINT shop_items_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE market_listings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  price BIGINT UNSIGNED NOT NULL,
  currency ENUM('cash', 'crystals') NOT NULL DEFAULT 'cash',
  created_at DATETIME NOT NULL,
  KEY market_listings_item (item_id, currency, price),
  CONSTRAINT market_listings_seller FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT market_listings_item_fk FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE crystal_listings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  KEY crystal_listings_price (price),
  CONSTRAINT crystal_listings_seller FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_shops (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(40) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  sign VARCHAR(30) NOT NULL,
  size INT UNSIGNED NOT NULL,
  cash BIGINT UNSIGNED NOT NULL DEFAULT 0,
  sold INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  CONSTRAINT player_shops_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_shop_items (
  shop_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  price BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (shop_id, item_id),
  CONSTRAINT player_shop_items_shop FOREIGN KEY (shop_id) REFERENCES player_shops (id) ON DELETE CASCADE,
  CONSTRAINT player_shop_items_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE player_shop_sales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shop_id INT UNSIGNED NOT NULL,
  buyer_id INT UNSIGNED NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  total BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  KEY player_shop_sales_shop (shop_id, created_at),
  CONSTRAINT player_shop_sales_shop_fk FOREIGN KEY (shop_id) REFERENCES player_shops (id) ON DELETE CASCADE,
  CONSTRAINT player_shop_sales_buyer FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT player_shop_sales_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Wie wat kocht, verkocht of te koop zette (voor het beheer).
CREATE TABLE item_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('shop_buy', 'shop_sell', 'market_add', 'market_remove', 'market_buy', 'player_shop_buy') NOT NULL,
  item_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  currency ENUM('cash', 'crystals') NOT NULL DEFAULT 'cash',
  created_at DATETIME NOT NULL,
  KEY item_logs_user (user_id, created_at),
  KEY item_logs_kind (kind, created_at),
  CONSTRAINT item_logs_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT item_logs_item_fk FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vip_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  pack VARCHAR(30) NOT NULL,
  price_cents INT UNSIGNED NOT NULL,
  payment VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY vip_orders_user (user_id, created_at),
  CONSTRAINT vip_orders_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE casino_plays (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  game VARCHAR(20) NOT NULL,
  bet BIGINT UNSIGNED NOT NULL,
  payout BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  KEY casino_plays_user (user_id, game, created_at),
  KEY casino_plays_date (created_at),
  CONSTRAINT casino_plays_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE casino_jackpots (
  machine VARCHAR(20) PRIMARY KEY,
  pot BIGINT UNSIGNED NOT NULL,
  winner_id INT UNSIGNED NULL,
  won_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  won_at DATETIME NULL,
  CONSTRAINT casino_jackpots_winner FOREIGN KEY (winner_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- De lopende hand blackjack van een speler.
CREATE TABLE casino_hands (
  user_id INT UNSIGNED PRIMARY KEY,
  bet BIGINT UNSIGNED NOT NULL,
  deck VARCHAR(255) NOT NULL,
  hand VARCHAR(80) NOT NULL,
  dealer VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT casino_hands_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;
