-- Cashier variance, petty cash, agent voucher
ALTER TABLE cash_sessions ADD COLUMN expected_cash DECIMAL(14,3) NULL, ADD COLUMN variance VARCHAR(32) NULL;
ALTER TABLE reservations ADD COLUMN voucher_no VARCHAR(64) NULL;
CREATE TABLE cash_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  session_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(64) NOT NULL,
  amount DECIMAL(14,3) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY session(tenant_id,session_id),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
