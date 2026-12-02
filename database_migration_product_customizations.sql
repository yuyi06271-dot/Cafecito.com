USE cafecito;

SET @has_product_id = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'customization_questions'
    AND COLUMN_NAME = 'product_id'
);
SET @migration_sql = IF(
  @has_product_id = 0,
  'ALTER TABLE customization_questions ADD COLUMN product_id BIGINT UNSIGNED NULL AFTER id',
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
  @has_product_index = 0,
  'ALTER TABLE customization_questions ADD KEY customization_questions_product (product_id)',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_product_fk = (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'customization_questions_product_fk'
);
SET @migration_sql = IF(
  @has_product_fk = 0,
  'ALTER TABLE customization_questions ADD CONSTRAINT customization_questions_product_fk FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

DELIMITER //
DROP PROCEDURE IF EXISTS migrate_customization_questions_to_products//
CREATE PROCEDURE migrate_customization_questions_to_products()
BEGIN
  DECLARE finished BOOLEAN DEFAULT FALSE;
  DECLARE v_question_id BIGINT UNSIGNED;
  DECLARE v_product_id BIGINT UNSIGNED;
  DECLARE copied_question_id BIGINT UNSIGNED;
  DECLARE question_product_cursor CURSOR FOR
    SELECT q.id, p.id
    FROM customization_questions q
    JOIN products p ON p.category = q.category
    WHERE q.product_id IS NULL
    ORDER BY q.id, p.id;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET finished = TRUE;

  OPEN question_product_cursor;
  mapping_loop: LOOP
    FETCH question_product_cursor INTO v_question_id, v_product_id;
    IF finished THEN
      LEAVE mapping_loop;
    END IF;

    UPDATE customization_questions
    SET product_id = v_product_id
    WHERE id = v_question_id AND customization_questions.product_id IS NULL;

    IF ROW_COUNT() = 0 THEN
      INSERT INTO customization_questions (category, product_id, prompt, created_at)
      SELECT q.category, v_product_id, q.prompt, q.created_at
      FROM customization_questions q
      WHERE q.id = v_question_id;
      SET copied_question_id = LAST_INSERT_ID();

      INSERT INTO customization_options (question_id, label, extra_price, sort_order)
      SELECT copied_question_id, label, extra_price, sort_order
      FROM customization_options
      WHERE customization_options.question_id = v_question_id;
    END IF;
  END LOOP;
  CLOSE question_product_cursor;
END//
CALL migrate_customization_questions_to_products()//
DROP PROCEDURE migrate_customization_questions_to_products//
DELIMITER ;
