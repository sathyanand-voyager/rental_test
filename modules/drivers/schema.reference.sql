-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE drivers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  licence_no VARCHAR(255) NOT NULL,
  licence_expiry DATE NOT NULL,
  phone VARCHAR(255) NULL,
  employee_ref VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE drivers ADD CONSTRAINT fk_drivers_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
ALTER TABLE drivers ADD COLUMN employee_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(tenant_id, employee_id) REFERENCES employees(tenant_id,id);
