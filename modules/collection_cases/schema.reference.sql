-- Reference only; install consolidated schema.sql.
CREATE TABLE collection_cases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  collection_id BIGINT UNSIGNED NOT NULL,
  reference VARCHAR(255) NOT NULL,
  owner VARCHAR(255) NOT NULL,
  next_review_on DATE NOT NULL,
  reason TEXT NOT NULL,
  resolution TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,collection_id) REFERENCES collections(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
