-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE contracts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  reservation_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  rate_total DECIMAL(18,3) NOT NULL,
  deposit_required DECIMAL(18,3) NOT NULL,
  included_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  next_bill_date DATE NULL,
  period_rate DECIMAL(18,3) NULL,
  out_odometer BIGINT NOT NULL,
  in_odometer BIGINT NULL,
  extra_charges DECIMAL(18,3) NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE contracts ADD CONSTRAINT fk_contracts_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
ALTER TABLE contracts ADD CONSTRAINT fk_contracts_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE contracts ADD CONSTRAINT fk_contracts_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE contracts ADD CONSTRAINT fk_contracts_reservation_id FOREIGN KEY(tenant_id,reservation_id) REFERENCES reservations(tenant_id,id);
ALTER TABLE contracts ADD COLUMN replacement_km BIGINT NULL, ADD COLUMN return_branch_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(tenant_id, return_branch_id) REFERENCES branches(tenant_id,id);
