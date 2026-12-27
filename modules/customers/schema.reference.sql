-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  email VARCHAR(255) NULL,
  phone VARCHAR(255) NULL,
  document_ref VARCHAR(255) NULL,
  document_expiry DATE NULL,
  credit_limit DECIMAL(18,3) NOT NULL,
  payment_days BIGINT NOT NULL,
  billing_address TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE customers ADD COLUMN portal_enabled VARCHAR(4) NULL;
