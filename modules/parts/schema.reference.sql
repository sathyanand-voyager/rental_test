-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE parts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  sku VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  unit_cost DECIMAL(18,3) NOT NULL,
  reorder_level BIGINT NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,sku,branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE parts ADD CONSTRAINT fk_parts_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
