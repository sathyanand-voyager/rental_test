-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  incident_id BIGINT UNSIGNED NOT NULL,
  policy_id BIGINT UNSIGNED NOT NULL,
  claim_ref VARCHAR(255) NOT NULL,
  claim_amount DECIMAL(18,3) NOT NULL,
  settled_amount DECIMAL(18,3) NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE claims ADD CONSTRAINT fk_claims_incident_id FOREIGN KEY(tenant_id,incident_id) REFERENCES incidents(tenant_id,id);
ALTER TABLE claims ADD CONSTRAINT fk_claims_policy_id FOREIGN KEY(tenant_id,policy_id) REFERENCES insurance(tenant_id,id);
