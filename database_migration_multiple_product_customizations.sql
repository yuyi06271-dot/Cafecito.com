USE cafecito;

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

SET @has_product_id = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND COLUMN_NAME = 'product_id'
);
SET @migration_sql = IF(
  @has_product_id > 0,
  'INSERT IGNORE INTO customization_question_products (question_id, product_id) SELECT id, product_id FROM customization_questions WHERE product_id IS NOT NULL',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_product_fk = (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND CONSTRAINT_NAME = 'customization_questions_product_fk'
);
SET @migration_sql = IF(
  @has_product_fk > 0,
  'ALTER TABLE customization_questions DROP FOREIGN KEY customization_questions_product_fk',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_product_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND INDEX_NAME = 'customization_questions_product'
);
SET @migration_sql = IF(
  @has_product_index > 0,
  'ALTER TABLE customization_questions DROP INDEX customization_questions_product',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_product_column = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND COLUMN_NAME = 'product_id'
);
SET @migration_sql = IF(
  @has_product_column > 0,
  'ALTER TABLE customization_questions DROP COLUMN product_id',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_category_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND INDEX_NAME = 'customization_questions_category'
);
SET @migration_sql = IF(
  @has_category_index > 0,
  'ALTER TABLE customization_questions DROP INDEX customization_questions_category',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_category_column = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND COLUMN_NAME = 'category'
);
SET @migration_sql = IF(
  @has_category_column > 0,
  'ALTER TABLE customization_questions DROP COLUMN category',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
