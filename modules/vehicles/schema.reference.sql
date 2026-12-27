-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'available',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  vin VARCHAR(255) NOT NULL,
  plate VARCHAR(255) NOT NULL,
  make VARCHAR(255) NOT NULL,
  model VARCHAR(255) NOT NULL,
  model_year BIGINT NOT NULL,
  odometer BIGINT NOT NULL,
  purchase_cost DECIMAL(18,3) NOT NULL,
  purchase_date DATE NOT NULL,
  registration_expiry DATE NOT NULL,
  insurance_expiry DATE NOT NULL,
  service_due_date DATE NULL,
  service_due_km BIGINT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY vin_unique(tenant_id,vin),
  UNIQUE KEY plate_unique(tenant_id,plate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);
