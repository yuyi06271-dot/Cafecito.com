USE cafecito;

ALTER TABLE products
  MODIFY COLUMN price DECIMAL(8,2) UNSIGNED NULL,
  ADD COLUMN small_price DECIMAL(8,2) UNSIGNED NULL AFTER price,
  ADD COLUMN medium_price DECIMAL(8,2) UNSIGNED NULL AFTER small_price,
  ADD COLUMN large_price DECIMAL(8,2) UNSIGNED NULL AFTER medium_price;

UPDATE products
SET price = NULL,
    small_price = NULL,
    medium_price = NULL,
    large_price = NULL
WHERE category IN ('Bebidas calientes', 'Frappuccino', 'Bebidas frías', 'Bebidas base té');
