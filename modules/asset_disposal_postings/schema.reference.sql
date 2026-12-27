-- Reference only; install consolidated schema.sql.
CREATE TABLE asset_disposal_postings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  disposal_id BIGINT UNSIGNED NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  posting_on DATE NOT NULL,
  receipt_reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,disposal_id) REFERENCES disposals(tenant_id,id),
  FOREIGN KEY(tenant_id,asset_id) REFERENCES fixed_assets(tenant_id,id),
  UNIQUE KEY disposal_once(tenant_id,disposal_id),
  UNIQUE KEY asset_once(tenant_id,asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
