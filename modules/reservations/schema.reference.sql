-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE reservations (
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
  quote_id BIGINT UNSIGNED NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  channel VARCHAR(64) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE reservations ADD CONSTRAINT fk_reservations_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
ALTER TABLE reservations ADD CONSTRAINT fk_reservations_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE reservations ADD CONSTRAINT fk_reservations_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE reservations ADD CONSTRAINT fk_reservations_quote_id FOREIGN KEY(tenant_id,quote_id) REFERENCES quotes(tenant_id,id);
