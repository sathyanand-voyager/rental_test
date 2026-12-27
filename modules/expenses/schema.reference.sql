-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE expenses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  vendor_id BIGINT UNSIGNED NULL,
  category VARCHAR(64) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  expense_on DATE NOT NULL,
  reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE expenses ADD CONSTRAINT fk_expenses_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE expenses ADD CONSTRAINT fk_expenses_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE expenses ADD CONSTRAINT fk_expenses_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);
