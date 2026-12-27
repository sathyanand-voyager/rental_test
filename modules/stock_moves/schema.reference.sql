-- Reference only. Install consolidated database/schema.sql.
CREATE TABLE stock_moves (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  part_id BIGINT UNSIGNED NOT NULL,
  move_kind VARCHAR(64) NOT NULL,
  quantity BIGINT NOT NULL,
  reference VARCHAR(255) NOT NULL,
  job_id BIGINT UNSIGNED NULL,
  move_date DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE stock_moves ADD CONSTRAINT fk_stock_moves_part_id FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id);
ALTER TABLE stock_moves ADD CONSTRAINT fk_stock_moves_job_id FOREIGN KEY(tenant_id,job_id) REFERENCES work_orders(tenant_id,id);
