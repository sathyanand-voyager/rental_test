-- Reference only; install consolidated schema.sql.
CREATE TABLE renewal_proposals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  current_end DATE NOT NULL,
  proposed_end DATE NOT NULL,
  monthly_rate DECIMAL(18,3) NOT NULL,
  valid_until DATE NOT NULL,
  amendment_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,amendment_id) REFERENCES lease_amendments(tenant_id,id),
  UNIQUE KEY renewal_cycle(tenant_id,contract_id,current_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
