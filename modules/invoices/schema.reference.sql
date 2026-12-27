-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  subtotal DECIMAL(18,3) NOT NULL,
  tax_percent DECIMAL(18,3) NOT NULL,
  issued_on DATE NOT NULL,
  due_on DATE NOT NULL,
  source_key VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,source_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE invoices ADD CONSTRAINT fk_invoices_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
ALTER TABLE invoices ADD CONSTRAINT fk_invoices_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);
ALTER TABLE invoices ADD CONSTRAINT fk_invoices_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);
