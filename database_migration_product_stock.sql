USE cafecito;

ALTER TABLE products
  ADD COLUMN stock_quantity INT UNSIGNED NULL AFTER is_available;
