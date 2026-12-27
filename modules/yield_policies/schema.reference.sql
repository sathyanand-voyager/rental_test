-- Reference only; install consolidated database/schema.sql.
CREATE TABLE yield_policies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  low_threshold BIGINT NOT NULL,
  high_threshold BIGINT NOT NULL,
  discount_percent DECIMAL(18,3) NOT NULL,
  uplift_percent DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
