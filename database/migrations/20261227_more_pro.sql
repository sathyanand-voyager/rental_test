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
