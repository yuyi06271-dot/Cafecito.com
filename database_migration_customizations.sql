USE cafecito;

CREATE TABLE customization_questions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  category ENUM(
    'Bebidas calientes',
    'Frappuccino',
    'Bebidas frías',
    'Bebidas base té',
    'Mercancía',
    'Alimentos',
    'Postres'
  ) NOT NULL,
  prompt VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY customization_questions_category (category),
  KEY customization_questions_product (product_id),
  CONSTRAINT customization_questions_product_fk
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE customization_options (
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

CREATE TABLE order_item_customizations (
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
