-- Reference only; install consolidated schema.sql.
CREATE TABLE chargebacks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  payment_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  fee DECIMAL(18,3) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  posting_on DATE NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,payment_id) REFERENCES payments(tenant_id,id),
  UNIQUE KEY cb_ref(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
