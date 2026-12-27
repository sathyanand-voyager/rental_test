-- Reference only; install consolidated schema.sql.
CREATE TABLE warranty_claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  work_order_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  claim_ref VARCHAR(255) NOT NULL,
  claimed_amount DECIMAL(18,3) NOT NULL,
  approved_amount DECIMAL(18,3) NOT NULL,
  notes TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  UNIQUE KEY warranty_ref(tenant_id,vendor_id,claim_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
