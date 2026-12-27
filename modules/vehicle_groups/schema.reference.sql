-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE vehicle_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(255) NOT NULL,
  seats BIGINT NOT NULL,
  daily_rate DECIMAL(18,3) NOT NULL,
  weekly_rate DECIMAL(18,3) NOT NULL,
  monthly_rate DECIMAL(18,3) NOT NULL,
  included_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  deposit DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

