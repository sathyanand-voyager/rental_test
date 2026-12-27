-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE bank_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'unmatched',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  reference VARCHAR(255) NOT NULL,
  received_on DATE NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE bank_lines ADD CONSTRAINT fk_bank_lines_payment_id FOREIGN KEY(tenant_id,payment_id) REFERENCES payments(tenant_id,id);
