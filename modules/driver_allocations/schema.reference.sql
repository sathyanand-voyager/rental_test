-- Reference only; install consolidated schema.sql.
CREATE TABLE driver_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  trip_id BIGINT UNSIGNED NOT NULL,
  notes TEXT NULL,
  selected_driver_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,trip_id) REFERENCES trips(tenant_id,id),
  FOREIGN KEY(tenant_id,selected_driver_id) REFERENCES drivers(tenant_id,id),
  UNIQUE KEY trip_once(tenant_id,trip_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
