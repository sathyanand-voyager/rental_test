-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE vehicle_exchanges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  replacement_vehicle_id BIGINT UNSIGNED NOT NULL,
  old_odometer BIGINT NOT NULL,
  new_odometer BIGINT NOT NULL,
  old_condition TEXT NOT NULL,
  new_condition TEXT NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,replacement_vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

