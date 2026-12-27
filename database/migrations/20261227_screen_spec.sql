-- Automobile screens matched to the live screen spec (27 Dec 2026)
ALTER TABLE reservations ADD COLUMN transaction_date DATE NULL, ADD COLUMN extra_attributes TEXT NULL;
ALTER TABLE inspections ADD COLUMN txn_date DATE NULL, ADD COLUMN txn_time VARCHAR(255) NULL, ADD COLUMN extra_km_charge DECIMAL(18,3) NULL, ADD COLUMN late_charge DECIMAL(18,3) NULL, ADD COLUMN fuel_charge DECIMAL(18,3) NULL, ADD COLUMN damage_details TEXT NULL;
ALTER TABLE deposits ADD COLUMN settlement_date DATE NULL, ADD COLUMN settlement_mode VARCHAR(64) NULL, ADD COLUMN settlement_reference VARCHAR(255) NULL, ADD COLUMN settlement_notes TEXT NULL;
UPDATE price_list_charges SET basis='Fixed' WHERE basis='Per rental';
UPDATE price_list_charges SET basis='Per Day' WHERE basis='Per day';
ALTER TABLE vehicles ADD COLUMN vehicle_name VARCHAR(255) NULL, ADD COLUMN vehicle_attributes TEXT NULL;
ALTER TABLE customers ADD COLUMN code VARCHAR(255) NULL, ADD COLUMN title VARCHAR(64) NULL, ADD COLUMN first_name VARCHAR(255) NULL, ADD COLUMN middle_name VARCHAR(255) NULL, ADD COLUMN last_name VARCHAR(255) NULL, ADD COLUMN date_of_birth DATE NULL, ADD COLUMN gender VARCHAR(64) NULL, ADD COLUMN alternate_phone VARCHAR(255) NULL, ADD COLUMN alternate_email VARCHAR(255) NULL, ADD COLUMN legal_name VARCHAR(255) NULL, ADD COLUMN trade_name VARCHAR(255) NULL, ADD COLUMN company_display_name VARCHAR(255) NULL, ADD COLUMN social_links TEXT NULL;
ALTER TABLE geographic_areas ADD COLUMN postal_codes TEXT NULL;
ALTER TABLE mechanics ADD COLUMN employee_id BIGINT UNSIGNED NULL;
ALTER TABLE drivers ADD COLUMN code VARCHAR(255) NULL;
CREATE TABLE customer_addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  address_type VARCHAR(64) NOT NULL,
  line1 VARCHAR(255) NOT NULL,
  line2 VARCHAR(255) NULL,
  line3 VARCHAR(255) NULL,
  city VARCHAR(255) NULL,
  district VARCHAR(255) NULL,
  state VARCHAR(255) NULL,
  postal_code VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE customer_feedback (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  feedback_date DATE NOT NULL,
  rating VARCHAR(64) NOT NULL,
  comments TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE customer_complaints (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  complaint_date DATE NOT NULL,
  complaint TEXT NOT NULL,
  assigned_to VARCHAR(255) NULL,
  resolution TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE record_files (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  module VARCHAR(40) NOT NULL,
  record_id BIGINT UNSIGNED NOT NULL,
  file_name VARCHAR(80) NOT NULL,
  original_name VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY by_record(tenant_id,module,record_id),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
