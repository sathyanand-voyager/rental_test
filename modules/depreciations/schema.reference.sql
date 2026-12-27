-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE depreciations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  asset_id BIGINT UNSIGNED NOT NULL,
  period_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,asset_id) REFERENCES fixed_assets(tenant_id,id),
  UNIQUE KEY depreciation_month(tenant_id,asset_id,period_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

