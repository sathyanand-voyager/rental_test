-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE inspections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  direction VARCHAR(64) NOT NULL,
  odometer BIGINT NOT NULL,
  fuel_percent BIGINT NOT NULL,
  condition_notes TEXT NOT NULL,
  photo_reference VARCHAR(255) NULL,
  signed_reference VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE inspections ADD CONSTRAINT fk_inspections_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);
