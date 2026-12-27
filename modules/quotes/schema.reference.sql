-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE quotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  quoted_total DECIMAL(18,3) NOT NULL,
  valid_until DATE NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE quotes ADD CONSTRAINT fk_quotes_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
ALTER TABLE quotes ADD CONSTRAINT fk_quotes_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);
ALTER TABLE quotes ADD CONSTRAINT fk_quotes_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
