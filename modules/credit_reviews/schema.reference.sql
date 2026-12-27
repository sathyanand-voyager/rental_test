-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE credit_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  requested_limit DECIMAL(18,3) NOT NULL,
  payment_days BIGINT NOT NULL,
  risk VARCHAR(64) NOT NULL,
  reason TEXT NOT NULL,
  review_date DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE credit_reviews ADD CONSTRAINT fk_credit_reviews_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);
