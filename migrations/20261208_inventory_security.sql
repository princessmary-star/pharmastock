USE pharmastock;

ALTER TABLE medicines
  ADD COLUMN supplier_contact_enc TEXT NULL,
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE medicine_batches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT UNSIGNED NOT NULL,
  expiry_date DATE NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (medicine_id, expiry_date),
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO medicine_batches (medicine_id, expiry_date, quantity)
SELECT id, expiry_date, quantity
FROM medicines
WHERE quantity > 0;

ALTER TABLE stock_movements
  ADD COLUMN batch_id INT UNSIGNED NULL,
  ADD CONSTRAINT fk_stock_movements_batch
    FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON DELETE SET NULL;
