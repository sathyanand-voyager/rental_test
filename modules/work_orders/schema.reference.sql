-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE work_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  description TEXT NOT NULL,
  estimated_cost DECIMAL(18,3) NOT NULL,
  actual_cost DECIMAL(18,3) NULL,
  scheduled_on DATE NOT NULL,
  completed_on DATE NULL,
  next_service_date DATE NULL,
  next_service_km BIGINT NULL,
  technician VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE work_orders ADD CONSTRAINT fk_work_orders_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);
ALTER TABLE work_orders ADD CONSTRAINT fk_work_orders_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);
