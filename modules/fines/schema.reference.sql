-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE fines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'new',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  external_ref VARCHAR(255) NOT NULL,
  violation_at DATETIME NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,external_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE fines ADD CONSTRAINT fk_fines_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE fines ADD CONSTRAINT fk_fines_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);
ALTER TABLE fines ADD CONSTRAINT fk_fines_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
