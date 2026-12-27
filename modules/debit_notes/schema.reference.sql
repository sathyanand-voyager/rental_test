-- Reference only; install consolidated schema.sql.
CREATE TABLE debit_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  invoice_id BIGINT UNSIGNED NOT NULL,
  net_amount DECIMAL(18,3) NOT NULL,
  issued_on DATE NOT NULL,
  reason TEXT NOT NULL,
  new_invoice_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id),
  FOREIGN KEY(tenant_id,new_invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
