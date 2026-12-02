USE cafecito;

ALTER TABLE users
  MODIFY role ENUM('client','admin','cliente','cajero','barista','cocinero','vendedor','encargado')
  NOT NULL DEFAULT 'cliente';
UPDATE users SET role = 'cliente' WHERE role = 'client';
UPDATE users u
JOIN staff_profiles sp ON sp.user_id = u.id
SET u.role = CASE sp.position
  WHEN 'Administrador' THEN 'admin'
  WHEN 'Cajero' THEN 'cajero'
  WHEN 'Barista' THEN 'barista'
  WHEN 'Cocinero' THEN 'cocinero'
  WHEN 'Vendedor' THEN 'vendedor'
  WHEN 'Encargado' THEN 'encargado'
  ELSE u.role
END;
ALTER TABLE users
  MODIFY role ENUM('admin','cliente','cajero','barista','cocinero','vendedor','encargado')
  NOT NULL DEFAULT 'cliente';

ALTER TABLE orders
  MODIFY status VARCHAR(30) NOT NULL DEFAULT 'en_espera',
  ADD COLUMN payment_status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  ADD COLUMN payment_intent_id VARCHAR(255) NULL,
  ADD COLUMN customer_phone CHAR(10) NOT NULL DEFAULT '',
  ADD COLUMN service_type ENUM('recoger','comer_ahi') NOT NULL DEFAULT 'recoger',
  ADD COLUMN cashier_id BIGINT UNSIGNED NULL,
  ADD COLUMN delivered_at DATETIME NULL,
  ADD COLUMN customer_received_at DATETIME NULL,
  ADD UNIQUE KEY orders_payment_intent_unique (payment_intent_id),
  ADD KEY orders_status_created (status, created_at),
  ADD CONSTRAINT orders_cashier_fk FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE SET NULL;

ALTER TABLE order_items
  ADD COLUMN station ENUM('barista','cocinero','vendedor') NOT NULL DEFAULT 'barista',
  ADD COLUMN station_status ENUM('en_espera','preparando','listo','confirmado') NOT NULL DEFAULT 'en_espera',
  ADD COLUMN station_started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN station_ready_at DATETIME NULL,
  ADD COLUMN station_employee_id BIGINT UNSIGNED NULL,
  ADD COLUMN cashier_confirmed_at DATETIME NULL,
  ADD COLUMN cashier_id BIGINT UNSIGNED NULL,
  ADD KEY order_items_station_status (station, station_status),
  ADD CONSTRAINT order_items_station_employee_fk FOREIGN KEY (station_employee_id) REFERENCES users (id) ON DELETE SET NULL,
  ADD CONSTRAINT order_items_cashier_fk FOREIGN KEY (cashier_id) REFERENCES users (id) ON DELETE SET NULL;

UPDATE order_items oi
JOIN products p ON p.id = oi.product_id
SET oi.station = CASE
  WHEN p.category IN ('Bebidas calientes','Frappuccino','Bebidas frías','Bebidas base té') THEN 'barista'
  WHEN p.category = 'Mercancía' THEN 'vendedor'
  ELSE 'cocinero'
END;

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
