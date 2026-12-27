-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE disputes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  invoice_id BIGINT UNSIGNED NOT NULL,
  reason TEXT NOT NULL,
  disputed_amount DECIMAL(18,3) NOT NULL,
  resolution TEXT NULL,
  opened_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE disputes ADD CONSTRAINT fk_disputes_invoice_id FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id);
