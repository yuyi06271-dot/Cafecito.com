USE cafecito;

ALTER TABLE orders
  ADD COLUMN payment_method ENUM('card','cash') NOT NULL DEFAULT 'card'
  AFTER payment_status;
