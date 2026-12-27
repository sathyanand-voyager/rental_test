-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'new',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  contact VARCHAR(255) NULL,
  source VARCHAR(255) NULL,
  expected_value DECIMAL(18,3) NOT NULL,
  follow_up DATE NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE leads ADD CONSTRAINT fk_leads_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
