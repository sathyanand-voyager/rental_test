-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE purchase_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vendor_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NULL,
  description TEXT NOT NULL,
  quantity BIGINT NOT NULL,
  unit_cost DECIMAL(18,3) NOT NULL,
  expected_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);
ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_part_id FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id);
