-- Pro features: season/weekend/one-way pricing, EV fields, handover and return photos and signatures
CREATE TABLE price_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  percent DECIMAL(18,3) NULL,
  amount DECIMAL(18,3) NULL,
  date_from DATE NULL,
  date_to DATE NULL,
  branch_id BIGINT UNSIGNED NULL,
  to_branch_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,to_branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE attachments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(32) NOT NULL,
  file_name VARCHAR(80) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY scoped_id(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE reservations ADD COLUMN drop_branch_id BIGINT UNSIGNED NULL;
-- MariaDB rejects this on a referenced table with checks on; the new column is empty, so no row is skipped.
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE reservations ADD CONSTRAINT fk_reservation_drop FOREIGN KEY(tenant_id,drop_branch_id) REFERENCES branches(tenant_id,id);
SET FOREIGN_KEY_CHECKS=1;
ALTER TABLE vehicles ADD COLUMN fuel_type VARCHAR(64) NULL, ADD COLUMN battery_kwh BIGINT NULL;
