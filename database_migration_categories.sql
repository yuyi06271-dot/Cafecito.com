USE cafecito;

ALTER TABLE products
  ADD COLUMN category ENUM(
    'Bebidas calientes',
    'Frappuccino',
    'Bebidas frías',
    'Bebidas base té',
    'Mercancía',
    'Alimentos',
    'Postres'
  ) NOT NULL DEFAULT 'Bebidas calientes' AFTER tag;

UPDATE products
SET category = CASE
  WHEN name = 'Croissant de mantequilla' THEN 'Alimentos'
  WHEN name = 'Matcha latte' THEN 'Bebidas base té'
  ELSE 'Bebidas calientes'
END;
