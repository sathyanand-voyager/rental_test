-- Counter workflow: damage marking, keys, delivery proof, promo codes
ALTER TABLE inspections ADD COLUMN keys_count INT UNSIGNED NULL, ADD COLUMN damage_zones TEXT NULL;
ALTER TABLE vehicle_movements ADD COLUMN receiver_name VARCHAR(255) NULL;
ALTER TABLE reservations ADD COLUMN promo_code VARCHAR(64) NULL;
CREATE TABLE promo_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  code VARCHAR(64) NOT NULL,
  percent DECIMAL(14,3) NOT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  UNIQUE KEY promo_code(tenant_id,code),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
