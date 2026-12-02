USE cafecito;

ALTER TABLE products
  ADD COLUMN product_key VARCHAR(64) NULL AFTER name,
  ADD COLUMN ingredients TEXT NULL AFTER description,
  ADD COLUMN image_path VARCHAR(255) NULL AFTER price;

UPDATE products
SET product_key = CONCAT('LEGACY-', id)
WHERE product_key IS NULL OR product_key = '';

UPDATE products
SET ingredients = ''
WHERE ingredients IS NULL;

ALTER TABLE products
  MODIFY COLUMN product_key VARCHAR(64) NOT NULL,
  MODIFY COLUMN ingredients TEXT NOT NULL,
  ADD UNIQUE KEY products_product_key_unique (product_key);
