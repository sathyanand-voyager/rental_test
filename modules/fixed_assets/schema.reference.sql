-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE fixed_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  acquired_on DATE NOT NULL,
  cost DECIMAL(18,3) NOT NULL,
  residual DECIMAL(18,3) NOT NULL,
  useful_months BIGINT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  UNIQUE KEY asset_vehicle(tenant_id,vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

