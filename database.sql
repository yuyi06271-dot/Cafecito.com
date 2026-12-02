SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cafecito
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE cafecito;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'cliente', 'cajero', 'barista', 'cocinero', 'vendedor', 'encargado') NOT NULL DEFAULT 'cliente',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  product_key VARCHAR(64) NOT NULL,
  description VARCHAR(180) NOT NULL,
  ingredients TEXT NOT NULL,
  price DECIMAL(8,2) UNSIGNED NULL,
  small_price DECIMAL(8,2) UNSIGNED NULL,
  medium_price DECIMAL(8,2) UNSIGNED NULL,
  large_price DECIMAL(8,2) UNSIGNED NULL,
  image_path VARCHAR(255) NULL,
  emoji VARCHAR(8) NOT NULL DEFAULT '☕',
  tag VARCHAR(40) NOT NULL DEFAULT 'RECIÉN HECHO',
  category ENUM(
    'Bebidas calientes',
    'Frappuccino',
    'Bebidas frías',
    'Bebidas base té',
    'Mercancía',
    'Alimentos',
    'Postres'
  ) NOT NULL DEFAULT 'Bebidas calientes',
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  stock_quantity INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY products_product_key_unique (product_key),
  KEY products_available (is_available)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customization_questions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  prompt VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customization_question_products (
  question_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (question_id, product_id),
  KEY customization_question_products_product (product_id),
  CONSTRAINT customization_question_products_question_fk
    FOREIGN KEY (question_id) REFERENCES customization_questions (id) ON DELETE CASCADE,
  CONSTRAINT customization_question_products_product_fk
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customization_options (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  question_id BIGINT UNSIGNED NOT NULL,
  label VARCHAR(100) NOT NULL,
  extra_price DECIMAL(8,2) UNSIGNED NOT NULL DEFAULT 0,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY customization_options_question_order (question_id, sort_order),
  CONSTRAINT customization_options_question_fk
    FOREIGN KEY (question_id) REFERENCES customization_questions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS banners (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  eyebrow VARCHAR(50) NOT NULL,
  title VARCHAR(100) NOT NULL,
  description VARCHAR(240) NOT NULL,
  button_text VARCHAR(40) NOT NULL,
  button_url VARCHAR(500) NOT NULL,
  image_path VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY banners_active_updated (is_active, updated_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  total DECIMAL(10,2) UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'en_espera',
  payment_status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  payment_method ENUM('card','cash') NOT NULL DEFAULT 'card',
  payment_intent_id VARCHAR(255) NULL,
  customer_phone CHAR(10) NOT NULL DEFAULT '',
  service_type ENUM('recoger','comer_ahi') NOT NULL DEFAULT 'recoger',
  cashier_id BIGINT UNSIGNED NULL,
  delivered_at DATETIME NULL,
  customer_received_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY orders_payment_intent_unique (payment_intent_id),
  KEY orders_user_created (user_id, created_at),
  KEY orders_status_created (status, created_at),
  CONSTRAINT orders_user_fk FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT orders_cashier_fk FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  product_name VARCHAR(100) NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  unit_price DECIMAL(8,2) UNSIGNED NOT NULL,
  station ENUM('barista','cocinero','vendedor') NOT NULL DEFAULT 'barista',
  station_status ENUM('en_espera','preparando','listo','confirmado') NOT NULL DEFAULT 'en_espera',
  station_started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  station_ready_at DATETIME NULL,
  station_employee_id BIGINT UNSIGNED NULL,
  cashier_confirmed_at DATETIME NULL,
  cashier_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY order_items_order (order_id),
  KEY order_items_station_status (station, station_status),
  CONSTRAINT order_items_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT order_items_product_fk FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL,
  CONSTRAINT order_items_station_employee_fk FOREIGN KEY (station_employee_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT order_items_cashier_fk FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_station_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NULL,
  actor_id BIGINT UNSIGNED NOT NULL,
  action ENUM('paid','ready','cashier_confirmed','delivered','customer_received') NOT NULL,
  elapsed_seconds INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY order_station_events_order (order_id, created_at),
  KEY order_station_events_actor (actor_id, action, created_at),
  CONSTRAINT order_station_events_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT order_station_events_item_fk FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE SET NULL,
  CONSTRAINT order_station_events_actor_fk FOREIGN KEY (actor_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS internal_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reporter_id BIGINT UNSIGNED NOT NULL,
  report_type ENUM('customer','supplies') NOT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY internal_reports_type_created (report_type, created_at),
  CONSTRAINT internal_reports_reporter_fk FOREIGN KEY (reporter_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_item_customizations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_item_id BIGINT UNSIGNED NOT NULL,
  question_text VARCHAR(160) NOT NULL,
  option_text VARCHAR(100) NOT NULL,
  extra_price DECIMAL(8,2) UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY order_item_customizations_item (order_item_id),
  CONSTRAINT order_item_customizations_item_fk
    FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  position VARCHAR(40) NOT NULL,
  secondary_roles VARCHAR(255) NOT NULL DEFAULT '',
  date_joined DATE NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  work_schedule VARCHAR(255) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  birth_date DATE NULL,
  emergency_contact VARCHAR(100) NOT NULL DEFAULT '',
  emergency_phone VARCHAR(30) NOT NULL DEFAULT '',
  medical_coverage TINYINT(1) NOT NULL DEFAULT 0,
  photo_path VARCHAR(255) NULL,
  employment_status ENUM('active','leave','inactive') NOT NULL DEFAULT 'active',
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY staff_profiles_user_unique (user_id),
  KEY staff_profiles_position_status (position, employment_status),
  CONSTRAINT staff_profiles_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  staff_profile_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY staff_documents_profile (staff_profile_id),
  CONSTRAINT staff_documents_profile_fk FOREIGN KEY (staff_profile_id) REFERENCES staff_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO products (name, product_key, description, ingredients, price, image_path, emoji, tag, category)
SELECT 'Latte de la casa', 'LATTE-001', 'Espresso doble · leche cremosa', 'Espresso, leche', 4.50, NULL, '☕', 'EL FAVORITO', 'Bebidas calientes'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Latte de la casa');

INSERT INTO products (name, product_key, description, ingredients, price, image_path, emoji, tag, category)
SELECT 'Croissant de mantequilla', 'CROI-001', 'Dorado, suave y artesanal', 'Harina de trigo, mantequilla, levadura', 3.80, NULL, '🥐', 'RECIÉN HORNEADO', 'Alimentos'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Croissant de mantequilla');

INSERT INTO products (name, product_key, description, ingredients, price, image_path, emoji, tag, category)
SELECT 'Matcha latte', 'MATCHA-001', 'Matcha ceremonial · leche a elegir', 'Matcha ceremonial, leche', 5.00, NULL, '🍵', 'UN TOQUE VERDE', 'Bebidas base té'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Matcha latte');
