-- Section cross-check: extras, damage approval, tyre/battery, EV charging, brokers, commissions, waitlist, enquiry details
CREATE TABLE rental_extras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  basis VARCHAR(64) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE contract_extras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  extra_id BIGINT UNSIGNED NOT NULL,
  quantity BIGINT NOT NULL,
  basis VARCHAR(255) NULL,
  amount DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,extra_id) REFERENCES rental_extras(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE damage_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'reported',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  estimate DECIMAL(18,3) NOT NULL,
  liability DECIMAL(18,3) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE tyre_battery_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'recorded',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  item VARCHAR(64) NOT NULL,
  action VARCHAR(64) NOT NULL,
  serial_no VARCHAR(255) NULL,
  done_on DATE NOT NULL,
  odometer BIGINT NULL,
  cost DECIMAL(18,3) NULL,
  vendor_id BIGINT UNSIGNED NULL,
  warranty_until DATE NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE charging_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'recorded',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  charged_at DATETIME NOT NULL,
  location VARCHAR(255) NOT NULL,
  kwh DECIMAL(18,3) NOT NULL,
  cost DECIMAL(18,3) NOT NULL,
  battery_from BIGINT NULL,
  battery_to BIGINT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE brokers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(255) NULL,
  email VARCHAR(255) NULL,
  commission_percent DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  broker_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  base_amount DECIMAL(18,3) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,broker_id) REFERENCES brokers(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE waitlist (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'waiting',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE reservations ADD COLUMN broker_id BIGINT UNSIGNED NULL;
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE reservations ADD CONSTRAINT fk_reservations_broker_id FOREIGN KEY(tenant_id,broker_id) REFERENCES brokers(tenant_id,id);
SET FOREIGN_KEY_CHECKS=1;
ALTER TABLE leads ADD COLUMN group_id BIGINT UNSIGNED NULL;
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE leads ADD CONSTRAINT fk_leads_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);
SET FOREIGN_KEY_CHECKS=1;
ALTER TABLE leads ADD COLUMN service_type VARCHAR(64) NULL;
ALTER TABLE leads ADD COLUMN pickup_date DATE NULL;
ALTER TABLE leads ADD COLUMN pickup_branch_id BIGINT UNSIGNED NULL;
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE leads ADD CONSTRAINT fk_leads_pickup_branch_id FOREIGN KEY(tenant_id,pickup_branch_id) REFERENCES branches(tenant_id,id);
SET FOREIGN_KEY_CHECKS=1;
ALTER TABLE vehicle_exchanges ADD COLUMN upgrade_fee DECIMAL(18,3) NULL;
