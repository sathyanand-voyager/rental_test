-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE incidents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  incident_at DATETIME NOT NULL,
  description TEXT NOT NULL,
  reference VARCHAR(255) NULL,
  estimate DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE incidents ADD CONSTRAINT fk_incidents_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE incidents ADD CONSTRAINT fk_incidents_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);
