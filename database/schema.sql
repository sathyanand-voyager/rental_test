-- New isolated schema. Import into an EMPTY dedicated database only.

SET NAMES utf8mb4;

CREATE TABLE tenants (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(190) NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'BHD',tax_percent DECIMAL(6,3) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,display_name VARCHAR(190) NOT NULL,password_hash VARCHAR(255) NOT NULL,role VARCHAR(24) NOT NULL,active TINYINT NOT NULL DEFAULT 1,failed_attempts INT NOT NULL DEFAULT 0,locked_until DATETIME NULL, FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,module VARCHAR(40) NOT NULL,record_id BIGINT UNSIGNED NOT NULL,action VARCHAR(40) NOT NULL,details JSON NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY tenant_log(tenant_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE outbox (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,event_type VARCHAR(80) NOT NULL,aggregate_id BIGINT UNSIGNED NOT NULL,payload JSON NOT NULL,status VARCHAR(20) NOT NULL DEFAULT 'pending',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY outbox_status(tenant_id,status,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  code VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  address TEXT NULL,
  phone VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  email VARCHAR(255) NULL,
  phone VARCHAR(255) NULL,
  document_ref VARCHAR(255) NULL,
  document_expiry DATE NULL,
  credit_limit DECIMAL(18,3) NOT NULL,
  payment_days BIGINT NOT NULL,
  billing_address TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE drivers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  licence_no VARCHAR(255) NOT NULL,
  licence_expiry DATE NOT NULL,
  phone VARCHAR(255) NULL,
  employee_ref VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'new',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  contact VARCHAR(255) NULL,
  source VARCHAR(255) NULL,
  expected_value DECIMAL(18,3) NOT NULL,
  follow_up DATE NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vehicle_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(255) NOT NULL,
  seats BIGINT NOT NULL,
  daily_rate DECIMAL(18,3) NOT NULL,
  weekly_rate DECIMAL(18,3) NOT NULL,
  monthly_rate DECIMAL(18,3) NOT NULL,
  included_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  deposit DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'available',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  vin VARCHAR(255) NOT NULL,
  plate VARCHAR(255) NOT NULL,
  make VARCHAR(255) NOT NULL,
  model VARCHAR(255) NOT NULL,
  model_year BIGINT NOT NULL,
  odometer BIGINT NOT NULL,
  purchase_cost DECIMAL(18,3) NOT NULL,
  purchase_date DATE NOT NULL,
  registration_expiry DATE NOT NULL,
  insurance_expiry DATE NOT NULL,
  service_due_date DATE NULL,
  service_due_km BIGINT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY vin_unique(tenant_id,vin),
  UNIQUE KEY plate_unique(tenant_id,plate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NOT NULL,
  daily_rate DECIMAL(18,3) NOT NULL,
  weekly_rate DECIMAL(18,3) NOT NULL,
  monthly_rate DECIMAL(18,3) NOT NULL,
  included_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  deposit DECIMAL(18,3) NOT NULL,
  priority BIGINT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE quotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  quoted_total DECIMAL(18,3) NOT NULL,
  valid_until DATE NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reservations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  quote_id BIGINT UNSIGNED NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  channel VARCHAR(64) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contracts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  reservation_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  rate_total DECIMAL(18,3) NOT NULL,
  deposit_required DECIMAL(18,3) NOT NULL,
  included_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  next_bill_date DATE NULL,
  period_rate DECIMAL(18,3) NULL,
  out_odometer BIGINT NOT NULL,
  in_odometer BIGINT NULL,
  extra_charges DECIMAL(18,3) NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE inspections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  direction VARCHAR(64) NOT NULL,
  odometer BIGINT NOT NULL,
  fuel_percent BIGINT NOT NULL,
  condition_notes TEXT NOT NULL,
  photo_reference VARCHAR(255) NULL,
  signed_reference VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transfers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  from_branch_id BIGINT UNSIGNED NOT NULL,
  to_branch_id BIGINT UNSIGNED NOT NULL,
  requested_on DATE NOT NULL,
  odometer BIGINT NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE deposits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  method VARCHAR(64) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  received_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  method VARCHAR(64) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  received_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE collections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  owner VARCHAR(255) NOT NULL,
  next_follow_up DATE NOT NULL,
  promise_date DATE NULL,
  promise_amount DECIMAL(18,3) NULL,
  notes TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE vendors (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  email VARCHAR(255) NULL,
  phone VARCHAR(255) NULL,
  payment_days BIGINT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  sku VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  unit_cost DECIMAL(18,3) NOT NULL,
  reorder_level BIGINT NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,sku,branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vendor_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NULL,
  description TEXT NOT NULL,
  quantity BIGINT NOT NULL,
  unit_cost DECIMAL(18,3) NOT NULL,
  expected_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE work_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  description TEXT NOT NULL,
  estimated_cost DECIMAL(18,3) NOT NULL,
  actual_cost DECIMAL(18,3) NULL,
  scheduled_on DATE NOT NULL,
  completed_on DATE NULL,
  next_service_date DATE NULL,
  next_service_km BIGINT NULL,
  technician VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE insurance (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  policy_no VARCHAR(255) NOT NULL,
  starts_on DATE NOT NULL,
  expires_on DATE NOT NULL,
  premium DECIMAL(18,3) NOT NULL,
  excess DECIMAL(18,3) NOT NULL,
  coverage TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE incidents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  incident_at DATETIME NOT NULL,
  description TEXT NOT NULL,
  reference VARCHAR(255) NULL,
  estimate DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE fines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'new',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  external_ref VARCHAR(255) NOT NULL,
  violation_at DATETIME NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,external_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trips (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  driver_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  pickup VARCHAR(255) NOT NULL,
  destination VARCHAR(255) NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  quoted_amount DECIMAL(18,3) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  entity_kind VARCHAR(64) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  document_type VARCHAR(255) NOT NULL,
  secure_location VARCHAR(255) NOT NULL,
  expires_on DATE NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  priority VARCHAR(64) NOT NULL,
  assigned_to VARCHAR(255) NOT NULL,
  due_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  discount_percent DECIMAL(18,3) NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bank_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'unmatched',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  reference VARCHAR(255) NOT NULL,
  received_on DATE NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY business_key(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  vendor_id BIGINT UNSIGNED NULL,
  category VARCHAR(64) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  expense_on DATE NOT NULL,
  reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE shifts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'planned',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  driver_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE disposals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  buyer VARCHAR(255) NOT NULL,
  expected_value DECIMAL(18,3) NOT NULL,
  sale_value DECIMAL(18,3) NULL,
  sale_date DATE NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE drivers ADD CONSTRAINT fk_drivers_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE leads ADD CONSTRAINT fk_leads_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);

ALTER TABLE rates ADD CONSTRAINT fk_rates_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);

ALTER TABLE rates ADD CONSTRAINT fk_rates_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE rates ADD CONSTRAINT fk_rates_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE quotes ADD CONSTRAINT fk_quotes_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE quotes ADD CONSTRAINT fk_quotes_group_id FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id);

ALTER TABLE quotes ADD CONSTRAINT fk_quotes_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE reservations ADD CONSTRAINT fk_reservations_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE reservations ADD CONSTRAINT fk_reservations_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE reservations ADD CONSTRAINT fk_reservations_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE reservations ADD CONSTRAINT fk_reservations_quote_id FOREIGN KEY(tenant_id,quote_id) REFERENCES quotes(tenant_id,id);

ALTER TABLE contracts ADD CONSTRAINT fk_contracts_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE contracts ADD CONSTRAINT fk_contracts_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE contracts ADD CONSTRAINT fk_contracts_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE contracts ADD CONSTRAINT fk_contracts_reservation_id FOREIGN KEY(tenant_id,reservation_id) REFERENCES reservations(tenant_id,id);

ALTER TABLE inspections ADD CONSTRAINT fk_inspections_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);

ALTER TABLE transfers ADD CONSTRAINT fk_transfers_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE transfers ADD CONSTRAINT fk_transfers_from_branch_id FOREIGN KEY(tenant_id,from_branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE transfers ADD CONSTRAINT fk_transfers_to_branch_id FOREIGN KEY(tenant_id,to_branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE deposits ADD CONSTRAINT fk_deposits_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE deposits ADD CONSTRAINT fk_deposits_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);

ALTER TABLE invoices ADD CONSTRAINT fk_invoices_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE invoices ADD CONSTRAINT fk_invoices_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);

ALTER TABLE invoices ADD CONSTRAINT fk_invoices_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE payments ADD CONSTRAINT fk_payments_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE payments ADD CONSTRAINT fk_payments_invoice_id FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id);

ALTER TABLE credit_reviews ADD CONSTRAINT fk_credit_reviews_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE collections ADD CONSTRAINT fk_collections_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE collections ADD CONSTRAINT fk_collections_invoice_id FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id);

ALTER TABLE disputes ADD CONSTRAINT fk_disputes_invoice_id FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id);

ALTER TABLE parts ADD CONSTRAINT fk_parts_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);

ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE purchase_orders ADD CONSTRAINT fk_purchase_orders_part_id FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id);

ALTER TABLE stock_moves ADD CONSTRAINT fk_stock_moves_part_id FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id);

ALTER TABLE stock_moves ADD CONSTRAINT fk_stock_moves_job_id FOREIGN KEY(tenant_id,job_id) REFERENCES work_orders(tenant_id,id);

ALTER TABLE work_orders ADD CONSTRAINT fk_work_orders_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE work_orders ADD CONSTRAINT fk_work_orders_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);

ALTER TABLE insurance ADD CONSTRAINT fk_insurance_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE insurance ADD CONSTRAINT fk_insurance_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);

ALTER TABLE incidents ADD CONSTRAINT fk_incidents_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE incidents ADD CONSTRAINT fk_incidents_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);

ALTER TABLE claims ADD CONSTRAINT fk_claims_incident_id FOREIGN KEY(tenant_id,incident_id) REFERENCES incidents(tenant_id,id);

ALTER TABLE claims ADD CONSTRAINT fk_claims_policy_id FOREIGN KEY(tenant_id,policy_id) REFERENCES insurance(tenant_id,id);

ALTER TABLE fines ADD CONSTRAINT fk_fines_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE fines ADD CONSTRAINT fk_fines_contract_id FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id);

ALTER TABLE fines ADD CONSTRAINT fk_fines_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE trips ADD CONSTRAINT fk_trips_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE trips ADD CONSTRAINT fk_trips_driver_id FOREIGN KEY(tenant_id,driver_id) REFERENCES drivers(tenant_id,id);

ALTER TABLE trips ADD CONSTRAINT fk_trips_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE trips ADD CONSTRAINT fk_trips_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE tickets ADD CONSTRAINT fk_tickets_customer_id FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id);

ALTER TABLE bank_lines ADD CONSTRAINT fk_bank_lines_payment_id FOREIGN KEY(tenant_id,payment_id) REFERENCES payments(tenant_id,id);

ALTER TABLE expenses ADD CONSTRAINT fk_expenses_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE expenses ADD CONSTRAINT fk_expenses_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

ALTER TABLE expenses ADD CONSTRAINT fk_expenses_vendor_id FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id);

ALTER TABLE shifts ADD CONSTRAINT fk_shifts_driver_id FOREIGN KEY(tenant_id,driver_id) REFERENCES drivers(tenant_id,id);

ALTER TABLE shifts ADD CONSTRAINT fk_shifts_branch_id FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id);

ALTER TABLE disposals ADD CONSTRAINT fk_disposals_vehicle_id FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

CREATE TABLE reminder_log (
 tenant_id BIGINT UNSIGNED NOT NULL,
 reminder_key VARCHAR(190) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(tenant_id,reminder_key),
 FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE extensions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,status VARCHAR(32) NOT NULL DEFAULT 'draft',
 version INT UNSIGNED NOT NULL DEFAULT 1,created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 contract_id BIGINT UNSIGNED NOT NULL,new_end DATETIME NOT NULL,reason TEXT NOT NULL,
 UNIQUE KEY scoped_id(tenant_id,id),KEY scope_status(tenant_id,status),
 FOREIGN KEY(tenant_id) REFERENCES tenants(id),FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE financial_periods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ledger_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  code VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  account_class VARCHAR(64) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  UNIQUE KEY tenant_code(tenant_id,code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE manual_journals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  debit_account_id BIGINT UNSIGNED NOT NULL,
  credit_account_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  posting_on DATE NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,debit_account_id) REFERENCES ledger_accounts(tenant_id,id),
  FOREIGN KEY(tenant_id,credit_account_id) REFERENCES ledger_accounts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE supplier_bills (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vendor_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  purchase_order_id BIGINT UNSIGNED NULL,
  supplier_reference VARCHAR(255) NOT NULL,
  subtotal DECIMAL(18,3) NOT NULL,
  tax_percent DECIMAL(18,3) NOT NULL,
  issued_on DATE NOT NULL,
  due_on DATE NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,purchase_order_id) REFERENCES purchase_orders(tenant_id,id),
  UNIQUE KEY supplier_bill_unique(tenant_id,vendor_id,supplier_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE supplier_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supplier_bill_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  method VARCHAR(64) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  paid_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,supplier_bill_id) REFERENCES supplier_bills(tenant_id,id),
  UNIQUE KEY supplier_payment_unique(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE credit_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  reason TEXT NOT NULL,
  issued_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE deposit_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deposit_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  allocated_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,deposit_id) REFERENCES deposits(tenant_id,id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE additional_drivers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  driver_id BIGINT UNSIGNED NOT NULL,
  fee DECIMAL(18,3) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,driver_id) REFERENCES drivers(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE return_branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  return_branch_id BIGINT UNSIGNED NOT NULL,
  fee DECIMAL(18,3) NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,return_branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vehicle_exchanges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  replacement_vehicle_id BIGINT UNSIGNED NOT NULL,
  old_odometer BIGINT NOT NULL,
  new_odometer BIGINT NOT NULL,
  old_condition TEXT NOT NULL,
  new_condition TEXT NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,replacement_vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fixed_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  acquired_on DATE NOT NULL,
  cost DECIMAL(18,3) NOT NULL,
  residual DECIMAL(18,3) NOT NULL,
  useful_months BIGINT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  UNIQUE KEY asset_vehicle(tenant_id,vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE depreciations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  asset_id BIGINT UNSIGNED NOT NULL,
  period_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,asset_id) REFERENCES fixed_assets(tenant_id,id),
  UNIQUE KEY depreciation_month(tenant_id,asset_id,period_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cash_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  opening_balance DECIMAL(18,3) NOT NULL,
  opened_on DATE NOT NULL,
  closing_count DECIMAL(18,3) NULL,
  closed_on DATE NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE employees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  employee_no VARCHAR(255) NOT NULL,
  job_title VARCHAR(255) NOT NULL,
  joined_on DATE NOT NULL,
  email VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  UNIQUE KEY employee_unique(tenant_id,employee_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attendance (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  employee_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,employee_id) REFERENCES employees(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE booking_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'new',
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
  vehicle_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE contracts ADD COLUMN replacement_km BIGINT NULL, ADD COLUMN return_branch_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(tenant_id, return_branch_id) REFERENCES branches(tenant_id,id);
ALTER TABLE customers ADD COLUMN portal_enabled VARCHAR(4) NULL;
ALTER TABLE drivers ADD COLUMN employee_id BIGINT UNSIGNED NULL, ADD FOREIGN KEY(tenant_id, employee_id) REFERENCES employees(tenant_id,id);
CREATE TABLE journal_headers (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,source_key VARCHAR(190) NOT NULL,posted_on DATE NOT NULL,description VARCHAR(255) NOT NULL,created_by BIGINT UNSIGNED NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY journal_scope(tenant_id,id),UNIQUE KEY journal_source(tenant_id,source_key),FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE journal_lines (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,journal_id BIGINT UNSIGNED NOT NULL,account_id BIGINT UNSIGNED NOT NULL,debit DECIMAL(18,3) NOT NULL,credit DECIMAL(18,3) NOT NULL,FOREIGN KEY(tenant_id,journal_id) REFERENCES journal_headers(tenant_id,id),FOREIGN KEY(tenant_id,account_id) REFERENCES ledger_accounts(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE portal_users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,customer_id BIGINT UNSIGNED NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,active TINYINT NOT NULL DEFAULT 1,failed_attempts INT NOT NULL DEFAULT 0,locked_until DATETIME NULL,FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE portal_actor_map (tenant_id BIGINT UNSIGNED PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,FOREIGN KEY(tenant_id) REFERENCES tenants(id),FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE notifications (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,outbox_id BIGINT UNSIGNED NOT NULL,event_type VARCHAR(80) NOT NULL,aggregate_id BIGINT UNSIGNED NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY notice_unique(tenant_id,outbox_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Integration Hub v1. Apply once to an existing isolated Artify360 database or use consolidated schema for new installations.
CREATE TABLE integration_connections (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, public_key CHAR(32) NOT NULL UNIQUE, kind VARCHAR(40) NOT NULL, label VARCHAR(100) NOT NULL, env_alias VARCHAR(40) NOT NULL, enabled TINYINT NOT NULL DEFAULT 0, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY integration_scope(tenant_id,id), UNIQUE KEY integration_alias(env_alias), FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE integration_jobs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, connection_id BIGINT UNSIGNED NOT NULL, operation VARCHAR(64) NOT NULL, request_key CHAR(32) NOT NULL UNIQUE, payload JSON NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'queued', attempts INT NOT NULL DEFAULT 0, available_at DATETIME NOT NULL, started_at DATETIME NULL, http_code INT NULL, provider_reference VARCHAR(190) NULL, result_code VARCHAR(40) NULL, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY integration_queue(tenant_id,status,available_at), FOREIGN KEY(tenant_id,connection_id) REFERENCES integration_connections(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE integration_inbox (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, connection_id BIGINT UNSIGNED NOT NULL, event_key VARCHAR(128) NOT NULL, event_type VARCHAR(64) NOT NULL, payload JSON NOT NULL, body_sha CHAR(64) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'received', review_note VARCHAR(255) NULL, reviewed_by BIGINT UNSIGNED NULL, reviewed_at DATETIME NULL, received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY inbox_once(connection_id,event_key), FOREIGN KEY(tenant_id,connection_id) REFERENCES integration_connections(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Advanced workflows. Apply once after integration hub migration.
CREATE TABLE yield_policies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  group_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  low_threshold BIGINT NOT NULL,
  high_threshold BIGINT NOT NULL,
  discount_percent DECIMAL(18,3) NOT NULL,
  uplift_percent DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lease_offers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(64) NOT NULL,
  starts_on DATE NOT NULL,
  months BIGINT NOT NULL,
  vehicle_cost DECIMAL(18,3) NOT NULL,
  residual_value DECIMAL(18,3) NOT NULL,
  annual_rate DECIMAL(18,3) NOT NULL,
  monthly_service DECIMAL(18,3) NOT NULL,
  markup_percent DECIMAL(18,3) NOT NULL,
  deposit_required DECIMAL(18,3) NOT NULL,
  monthly_km BIGINT NOT NULL,
  excess_km_rate DECIMAL(18,3) NOT NULL,
  valid_until DATE NOT NULL,
  monthly_quote DECIMAL(18,3) NULL,
  total_quote DECIMAL(18,3) NULL,
  contract_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lease_amendments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(64) NOT NULL,
  effective_on DATE NOT NULL,
  new_ends_on DATE NOT NULL,
  new_period_rate DECIMAL(18,3) NOT NULL,
  notes TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE garage_bays (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  UNIQUE KEY bay_name(tenant_id,branch_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE garage_slots (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  bay_id BIGINT UNSIGNED NOT NULL,
  work_order_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,bay_id) REFERENCES garage_bays(tenant_id,id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loyalty_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  kind VARCHAR(64) NOT NULL,
  points BIGINT NOT NULL,
  reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id),
  UNIQUE KEY loyalty_one_invoice(tenant_id,invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Automatic event routing is opt-in and excludes money movement and access-unlock calls.
CREATE TABLE integration_routes (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, connection_id BIGINT UNSIGNED NOT NULL, event_type VARCHAR(80) NOT NULL, operation VARCHAR(64) NOT NULL, last_outbox_id BIGINT UNSIGNED NOT NULL, enabled TINYINT NOT NULL DEFAULT 1, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY route_event(tenant_id,connection_id,event_type), FOREIGN KEY(tenant_id,connection_id) REFERENCES integration_connections(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Advanced workflows. Apply once after integration hub migration.
CREATE TABLE vehicle_acquisitions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vendor_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  vin VARCHAR(255) NOT NULL,
  plate VARCHAR(255) NOT NULL,
  make VARCHAR(255) NOT NULL,
  model VARCHAR(255) NOT NULL,
  model_year BIGINT NOT NULL,
  odometer BIGINT NOT NULL,
  purchase_cost DECIMAL(18,3) NOT NULL,
  purchase_date DATE NOT NULL,
  registration_expiry DATE NOT NULL,
  insurance_expiry DATE NOT NULL,
  residual DECIMAL(18,3) NOT NULL,
  useful_months BIGINT NOT NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  asset_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,asset_id) REFERENCES fixed_assets(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_calls (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  incident_id BIGINT UNSIGNED NOT NULL,
  treatment VARCHAR(64) NOT NULL,
  vendor_id BIGINT UNSIGNED NULL,
  assigned_resource VARCHAR(255) NOT NULL,
  estimated_arrival DATETIME NOT NULL,
  scheduled_on DATE NOT NULL,
  estimated_cost DECIMAL(18,3) NOT NULL,
  resolution TEXT NULL,
  work_order_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,incident_id) REFERENCES incidents(tenant_id,id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enterprise operational and finance extensions. Apply once.
CREATE TABLE rental_fee_policies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  grace_minutes BIGINT NOT NULL,
  late_hourly DECIMAL(18,3) NOT NULL,
  fuel_percent_rate DECIMAL(18,3) NOT NULL,
  name VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,group_id) REFERENCES vehicle_groups(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rental_charge_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(64) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE advance_receipts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  method VARCHAR(64) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  received_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  UNIQUE KEY receipt_ref(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE advance_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  receipt_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  allocated_on DATE NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,receipt_id) REFERENCES advance_receipts(tenant_id,id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bad_debts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  posting_on DATE NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE proforma_invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  subtotal DECIMAL(18,3) NOT NULL,
  tax_percent DECIMAL(18,3) NOT NULL,
  valid_until DATE NOT NULL,
  description TEXT NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,invoice_id) REFERENCES invoices(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE credit_exceptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  temporary_limit DECIMAL(18,3) NOT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE fuel_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NULL,
  recorded_on DATE NOT NULL,
  odometer BIGINT NOT NULL,
  litres DECIMAL(18,3) NOT NULL,
  total_cost DECIMAL(18,3) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  expense_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  FOREIGN KEY(tenant_id,expense_id) REFERENCES expenses(tenant_id,id),
  UNIQUE KEY fuel_ref(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE supplier_quotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vendor_id BIGINT UNSIGNED NOT NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  unit_cost DECIMAL(18,3) NOT NULL,
  quantity BIGINT NOT NULL,
  valid_until DATE NOT NULL,
  delivery_on DATE NOT NULL,
  reference VARCHAR(255) NOT NULL,
  purchase_order_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id),
  FOREIGN KEY(tenant_id,purchase_order_id) REFERENCES purchase_orders(tenant_id,id),
  UNIQUE KEY supplier_quote_ref(tenant_id,vendor_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE warranty_claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  work_order_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  claim_ref VARCHAR(255) NOT NULL,
  claimed_amount DECIMAL(18,3) NOT NULL,
  approved_amount DECIMAL(18,3) NOT NULL,
  notes TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id),
  FOREIGN KEY(tenant_id,vendor_id) REFERENCES vendors(tenant_id,id),
  UNIQUE KEY warranty_ref(tenant_id,vendor_id,claim_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE residual_valuations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  valued_on DATE NOT NULL,
  market_value DECIMAL(18,3) NOT NULL,
  source VARCHAR(255) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE collection_cases (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  collection_id BIGINT UNSIGNED NOT NULL,
  reference VARCHAR(255) NOT NULL,
  owner VARCHAR(255) NOT NULL,
  next_review_on DATE NOT NULL,
  reason TEXT NOT NULL,
  resolution TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,collection_id) REFERENCES collections(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE branch_budgets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(64) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE overtime_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  attendance_id BIGINT UNSIGNED NOT NULL,
  standard_minutes BIGINT NOT NULL,
  hourly_rate DECIMAL(18,3) NOT NULL,
  multiplier_percent DECIMAL(18,3) NOT NULL,
  overtime_minutes BIGINT NULL,
  overtime_amount DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,attendance_id) REFERENCES attendance(tenant_id,id),
  UNIQUE KEY overtime_attendance(tenant_id,attendance_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_activity (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, outcome VARCHAR(32) NOT NULL, logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY account_log(tenant_id,user_id,logged_at), FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE contract_fee_snapshots (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, contract_id BIGINT UNSIGNED NOT NULL, policy_id BIGINT UNSIGNED NOT NULL, grace_minutes BIGINT NOT NULL, late_hourly DECIMAL(18,3) NOT NULL, fuel_percent_rate DECIMAL(18,3) NOT NULL, returned_at DATETIME NULL, late_total DECIMAL(18,3) NOT NULL DEFAULT 0, fuel_total DECIMAL(18,3) NOT NULL DEFAULT 0, UNIQUE KEY contract_fees(tenant_id,contract_id), FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id), FOREIGN KEY(tenant_id,policy_id) REFERENCES rental_fee_policies(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enterprise operational and finance extensions. Apply once.
CREATE TABLE asset_disposal_postings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  disposal_id BIGINT UNSIGNED NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  posting_on DATE NOT NULL,
  receipt_reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,disposal_id) REFERENCES disposals(tenant_id,id),
  FOREIGN KEY(tenant_id,asset_id) REFERENCES fixed_assets(tenant_id,id),
  UNIQUE KEY disposal_once(tenant_id,disposal_id),
  UNIQUE KEY asset_once(tenant_id,asset_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE approval_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  user_id BIGINT NOT NULL,
  module_name VARCHAR(255) NOT NULL,
  maximum_amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enterprise operational and finance extensions. Apply once.
CREATE TABLE chargebacks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  payment_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  fee DECIMAL(18,3) NOT NULL,
  reference VARCHAR(255) NOT NULL,
  posting_on DATE NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,payment_id) REFERENCES payments(tenant_id,id),
  UNIQUE KEY cb_ref(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE subscription_pauses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  reason TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE technician_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  work_order_id BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  hourly_rate DECIMAL(18,3) NOT NULL,
  notes TEXT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id),
  FOREIGN KEY(tenant_id,employee_id) REFERENCES employees(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE collection_targets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  branch_id BIGINT UNSIGNED NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE driver_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  trip_id BIGINT UNSIGNED NOT NULL,
  notes TEXT NULL,
  selected_driver_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,trip_id) REFERENCES trips(tenant_id,id),
  FOREIGN KEY(tenant_id,selected_driver_id) REFERENCES drivers(tenant_id,id),
  UNIQUE KEY trip_once(tenant_id,trip_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE geofences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  latitude VARCHAR(255) NOT NULL,
  longitude VARCHAR(255) NOT NULL,
  radius_m BIGINT NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE location_readings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  latitude VARCHAR(255) NOT NULL,
  longitude VARCHAR(255) NOT NULL,
  recorded_at DATETIME NOT NULL,
  reference VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  UNIQUE KEY loc_ref(tenant_id,reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE agreement_acceptances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  contract_id BIGINT UNSIGNED NOT NULL,
  terms TEXT NOT NULL,
  snapshot_hash VARCHAR(255) NULL,
  snapshot_payload TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE geofence_alerts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, reading_id BIGINT UNSIGNED NOT NULL, geofence_id BIGINT UNSIGNED NOT NULL, distance_m BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY reading_zone(tenant_id,reading_id,geofence_id), FOREIGN KEY(tenant_id,reading_id) REFERENCES location_readings(tenant_id,id), FOREIGN KEY(tenant_id,geofence_id) REFERENCES geofences(tenant_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE agreement_signatures (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id BIGINT UNSIGNED NOT NULL, acceptance_id BIGINT UNSIGNED NOT NULL, portal_user_id BIGINT UNSIGNED NOT NULL, snapshot_hash VARCHAR(64) NOT NULL, signed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY acceptance_once(tenant_id,acceptance_id), FOREIGN KEY(tenant_id,acceptance_id) REFERENCES agreement_acceptances(tenant_id,id), FOREIGN KEY(portal_user_id) REFERENCES portal_users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Rental booking, handover and return fields (all optional, existing rows stay valid)
ALTER TABLE reservations ADD COLUMN rental_type VARCHAR(64) NULL, ADD COLUMN duration_type VARCHAR(64) NULL, ADD COLUMN rate_type VARCHAR(64) NULL, ADD COLUMN travel_type VARCHAR(64) NULL, ADD COLUMN distance_km BIGINT NULL, ADD COLUMN advance_amount DECIMAL(18,3) NULL, ADD COLUMN rental_charge DECIMAL(18,3) NULL, ADD COLUMN deposit_amount DECIMAL(18,3) NULL, ADD COLUMN tax_rate DECIMAL(18,3) NULL, ADD COLUMN tax_amount DECIMAL(18,3) NULL, ADD COLUMN total_amount DECIMAL(18,3) NULL;
ALTER TABLE inspections ADD COLUMN licence_no VARCHAR(255) NULL, ADD COLUMN chk_exterior VARCHAR(64) NULL, ADD COLUMN chk_interior VARCHAR(64) NULL, ADD COLUMN chk_tyres VARCHAR(64) NULL, ADD COLUMN chk_lights VARCHAR(64) NULL, ADD COLUMN chk_documents VARCHAR(64) NULL, ADD COLUMN chk_spare_tyre VARCHAR(64) NULL, ADD COLUMN chk_tools VARCHAR(64) NULL, ADD COLUMN chk_accessories VARCHAR(64) NULL, ADD COLUMN damage_charge DECIMAL(18,3) NULL, ADD COLUMN other_charge DECIMAL(18,3) NULL;

-- Artify360 workflow screens: workshop records, vehicle details and per-vehicle / travel-type pricing
CREATE TABLE workshop_enquiries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  enquiry_date DATE NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  source VARCHAR(255) NULL,
  service_type VARCHAR(64) NOT NULL,
  appointment_at DATETIME NULL,
  complaint TEXT NOT NULL,
  pickup_required VARCHAR(64) NULL,
  pickup_address TEXT NULL,
  work_order_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE service_reminders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  reminder_type VARCHAR(64) NOT NULL,
  due_date DATE NOT NULL,
  assigned_to VARCHAR(255) NULL,
  follow_up VARCHAR(64) NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,customer_id) REFERENCES customers(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE mechanics (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  mechanic_type VARCHAR(64) NOT NULL,
  code VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(255) NULL,
  role VARCHAR(255) NULL,
  specialization VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE spare_requisitions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  request_date DATE NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  required_by DATE NULL,
  part_id BIGINT UNSIGNED NOT NULL,
  quantity BIGINT NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,part_id) REFERENCES parts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE vehicles ADD COLUMN engine_no VARCHAR(255) NULL, ADD COLUMN capacity BIGINT NULL, ADD COLUMN location VARCHAR(255) NULL, ADD COLUMN geo_city VARCHAR(255) NULL;
ALTER TABLE rates ADD COLUMN vehicle_id BIGINT UNSIGNED NULL, ADD COLUMN travel_type VARCHAR(64) NULL, ADD CONSTRAINT fk_rates_vehicle FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id);

-- Workflow links: vehicle readiness, delivery and collection, spare issue to job card
CREATE TABLE vehicle_readiness (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  cleaned VARCHAR(64) NOT NULL,
  fuel_ok VARCHAR(64) NOT NULL,
  safety_ok VARCHAR(64) NOT NULL,
  work_order_id BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id),
  FOREIGN KEY(tenant_id,work_order_id) REFERENCES work_orders(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE vehicle_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'scheduled',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  reservation_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(64) NOT NULL,
  address TEXT NOT NULL,
  scheduled_at DATETIME NOT NULL,
  driver_id BIGINT UNSIGNED NULL,
  charge DECIMAL(18,3) NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,reservation_id) REFERENCES reservations(tenant_id,id),
  FOREIGN KEY(tenant_id,driver_id) REFERENCES drivers(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE spare_requisitions ADD COLUMN job_id BIGINT UNSIGNED NULL, ADD CONSTRAINT fk_requisition_job FOREIGN KEY(tenant_id,job_id) REFERENCES work_orders(tenant_id,id);

-- Artify360 General and vehicle masters
CREATE TABLE general_masters (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  list_type VARCHAR(64) NOT NULL,
  code VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE geographic_areas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  country VARCHAR(255) NOT NULL,
  state VARCHAR(255) NULL,
  district VARCHAR(255) NULL,
  city VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE attributes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  attribute_values TEXT NULL,
  geographic_details TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Artify360 Rental Pricing, standard charges and Legacy Rental Pricing
CREATE TABLE price_lists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  branch_id BIGINT UNSIGNED NOT NULL,
  location VARCHAR(255) NULL,
  effective_date DATE NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE price_list_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  price_list_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  rate_type VARCHAR(64) NOT NULL,
  price DECIMAL(18,3) NOT NULL,
  deposit_amount DECIMAL(18,3) NOT NULL,
  travel_type VARCHAR(64) NULL,
  rental_type VARCHAR(64) NULL,
  drive_charge DECIMAL(18,3) NULL,
  min_hours BIGINT NULL,
  max_hours BIGINT NULL,
  min_km BIGINT NULL,
  max_km BIGINT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,price_list_id) REFERENCES price_lists(tenant_id,id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE price_list_charges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  price_list_id BIGINT UNSIGNED NOT NULL,
  charge_type VARCHAR(255) NOT NULL,
  basis VARCHAR(64) NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,price_list_id) REFERENCES price_lists(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE legacy_rates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  rental_type VARCHAR(64) NULL,
  duration_type VARCHAR(64) NULL,
  rate_type VARCHAR(64) NOT NULL,
  rate DECIMAL(18,3) NOT NULL,
  deposit_amount DECIMAL(18,3) NOT NULL,
  tax_percent DECIMAL(18,3) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,vehicle_id) REFERENCES vehicles(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE reservations ADD COLUMN km_rate DECIMAL(18,3) NULL;

-- Pro features: season/weekend/one-way pricing, EV fields, handover and return photos and signatures
CREATE TABLE price_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  name VARCHAR(255) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  percent DECIMAL(18,3) NULL,
  amount DECIMAL(18,3) NULL,
  date_from DATE NULL,
  date_to DATE NULL,
  branch_id BIGINT UNSIGNED NULL,
  to_branch_id BIGINT UNSIGNED NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id),
  FOREIGN KEY(tenant_id,branch_id) REFERENCES branches(tenant_id,id),
  FOREIGN KEY(tenant_id,to_branch_id) REFERENCES branches(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE attachments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(32) NOT NULL,
  file_name VARCHAR(80) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY scoped_id(tenant_id,id),
  FOREIGN KEY(tenant_id,contract_id) REFERENCES contracts(tenant_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE reservations ADD COLUMN drop_branch_id BIGINT UNSIGNED NULL;
-- MariaDB rejects this on a referenced table with checks on; the new column is empty, so no row is skipped.
SET FOREIGN_KEY_CHECKS=0;
ALTER TABLE reservations ADD CONSTRAINT fk_reservation_drop FOREIGN KEY(tenant_id,drop_branch_id) REFERENCES branches(tenant_id,id);
SET FOREIGN_KEY_CHECKS=1;
ALTER TABLE vehicles ADD COLUMN fuel_type VARCHAR(64) NULL, ADD COLUMN battery_kwh BIGINT NULL;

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

-- Editable dropdown lists and document styles
CREATE TABLE dropdown_options (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  list_name VARCHAR(64) NOT NULL,
  value VARCHAR(255) NOT NULL,
  hide VARCHAR(64) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE document_templates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  doc_type VARCHAR(64) NOT NULL,
  title VARCHAR(255) NOT NULL,
  style VARCHAR(64) NOT NULL,
  colour VARCHAR(64) NOT NULL,
  company_name VARCHAR(255) NULL,
  company_details TEXT NULL,
  intro TEXT NULL,
  terms TEXT NULL,
  payment_details TEXT NULL,
  signature_label VARCHAR(255) NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

-- REST API access keys for every screen
CREATE TABLE api_keys (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  label VARCHAR(100) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  modules TEXT NOT NULL,
  can_write INT NOT NULL DEFAULT 0,
  active INT NOT NULL DEFAULT 1,
  last_used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY api_hash(key_hash),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE api_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  key_id BIGINT UNSIGNED NOT NULL,
  request_key VARCHAR(100) NOT NULL,
  body_sha CHAR(64) NOT NULL,
  response TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY api_once(key_id,request_key),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cashier variance, petty cash, agent voucher
ALTER TABLE cash_sessions ADD COLUMN expected_cash DECIMAL(14,3) NULL, ADD COLUMN variance VARCHAR(32) NULL;
ALTER TABLE reservations ADD COLUMN voucher_no VARCHAR(64) NULL;
CREATE TABLE cash_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  session_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(64) NOT NULL,
  amount DECIMAL(14,3) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY session(tenant_id,session_id),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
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
-- Currencies, Arabic documents, agent/corporate and utilisation rates, barcode, transport and auction
CREATE TABLE currencies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  code VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  rate VARCHAR(255) NOT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE customers ADD COLUMN currency_code VARCHAR(255) NULL, ADD COLUMN rate_discount DECIMAL(18,3) NULL;
ALTER TABLE brokers ADD COLUMN rate_discount DECIMAL(18,3) NULL;
ALTER TABLE document_templates ADD COLUMN title_ar VARCHAR(255) NULL, ADD COLUMN intro_ar TEXT NULL, ADD COLUMN terms_ar TEXT NULL;
ALTER TABLE price_adjustments ADD COLUMN min_utilisation BIGINT NULL;
ALTER TABLE parts ADD COLUMN barcode VARCHAR(255) NULL;
ALTER TABLE transfers ADD COLUMN transporter VARCHAR(255) NULL, ADD COLUMN transport_cost DECIMAL(18,3) NULL;
ALTER TABLE disposals ADD COLUMN sale_method VARCHAR(64) NULL, ADD COLUMN auction_date DATE NULL;
-- Foreign currency lock, branch tax, pooled billing, cheques, vehicle tenders
ALTER TABLE branches ADD COLUMN tax_percent DECIMAL(6,3) NULL;
ALTER TABLE customers ADD COLUMN parent_customer_id BIGINT UNSIGNED NULL;
ALTER TABLE payments ADD COLUMN currency_code VARCHAR(8) NULL;
ALTER TABLE payments ADD COLUMN currency_amount DECIMAL(18,3) NULL;
ALTER TABLE invoices ADD COLUMN currency_code VARCHAR(8) NULL;
ALTER TABLE invoices ADD COLUMN fx_rate VARCHAR(20) NULL;
CREATE TABLE cheques (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'received',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  cheque_no VARCHAR(255) NOT NULL,
  bank VARCHAR(255) NOT NULL,
  cheque_date DATE NOT NULL,
  amount DECIMAL(18,3) NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE vehicle_tenders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'draft',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  title VARCHAR(255) NOT NULL,
  group_id BIGINT UNSIGNED NOT NULL,
  quantity BIGINT NOT NULL,
  closing_date DATE NOT NULL,
  specification TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE tender_bids (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'submitted',
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  tender_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  make_model VARCHAR(255) NOT NULL,
  unit_price DECIMAL(18,3) NOT NULL,
  delivery_on DATE NOT NULL,
  notes TEXT NULL,
  UNIQUE KEY scoped_id(tenant_id,id),
  KEY scope_status(tenant_id,status),
  FOREIGN KEY(tenant_id) REFERENCES tenants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Online booking, kiosk, automation and price list currency. Apply once after 20261228_complete.sql.
CREATE TABLE web_settings (tenant_id BIGINT UNSIGNED PRIMARY KEY,public_code CHAR(12) NOT NULL UNIQUE,booking_enabled TINYINT NOT NULL DEFAULT 0,kiosk_enabled TINYINT NOT NULL DEFAULT 0,message_connection_id BIGINT UNSIGNED NULL,tpl_pickup VARCHAR(190) NULL,tpl_return VARCHAR(190) NULL,tpl_invoice VARCHAR(190) NULL,FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE web_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,bucket VARCHAR(20) NOT NULL,ip_hash CHAR(64) NOT NULL,created_at DATETIME NOT NULL,KEY web_attempts_find (tenant_id,bucket,ip_hash,created_at),FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE automation_runs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,tenant_id BIGINT UNSIGNED NOT NULL,ran_at DATETIME NOT NULL,summary TEXT NOT NULL,errors INT NOT NULL DEFAULT 0,KEY automation_recent (tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE price_lists ADD COLUMN currency_code VARCHAR(3) NULL;
