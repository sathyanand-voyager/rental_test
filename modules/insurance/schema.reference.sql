-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE insurance (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  policy_no VARCHAR(255) NOT NULL,
  starts_on DATE NOT NULL,
  expires_on DATE NOT NULL,
  premium DECIMAL(18,3) NOT NULL,
  excess DECIMAL(18,3) NOT NULL,
  coverage TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE insurance ADD CONSTRAINT fk_insurance_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE insurance ADD CONSTRAINT fk_insurance_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);
