-- Reference only; install consolidated schema.sql.
CREATE TABLE overtime_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  attendance_id BIGINT UNSIGNED NOT NULL,
  standard_minutes BIGINT NOT NULL,
  hourly_rate DECIMAL(18,3) NOT NULL,
  multiplier_percent DECIMAL(18,3) NOT NULL,
  overtime_minutes BIGINT NULL,
  overtime_amount DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,attendance_id) REFERENCES attendance(tenant_id,id),
  UNIQUE KEY overtime_attendance(tenant_id,attendance_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
