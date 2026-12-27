-- Reference only; install consolidated database/schema.sql.
CREATE TABLE garage_bays (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  UNIQUE KEY bay_name(tenant_id,branch_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
