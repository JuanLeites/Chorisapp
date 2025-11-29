-- Schema para Grocery POS (corregido)
CREATE DATABASE IF NOT EXISTS grocery_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE grocery_pos;

-- settings
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- users
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- materials
CREATE TABLE IF NOT EXISTS materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  unit VARCHAR(50) NOT NULL,
  stock DECIMAL(12,4) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- material_purchases
CREATE TABLE IF NOT EXISTS material_purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  material_id INT NOT NULL,
  quantity DECIMAL(12,4) NOT NULL,
  unit_price DECIMAL(12,4) NOT NULL,
  total_price DECIMAL(14,4) NOT NULL,
  user_id INT NULL,
  status ENUM('paid','pending') NOT NULL DEFAULT 'paid',
  paid_at DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (material_id),
  INDEX (user_id),
  INDEX (status),
  CONSTRAINT fk_mp_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
  CONSTRAINT fk_mp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- products
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  price DECIMAL(12,4) NOT NULL DEFAULT 0,
  has_promo TINYINT(1) NOT NULL DEFAULT 0,
  promo_price DECIMAL(12,4) NOT NULL DEFAULT 0,
  promo_min_qty INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- product_recipe
CREATE TABLE IF NOT EXISTS product_recipe (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  material_id INT NOT NULL,
  quantity DECIMAL(12,4) NOT NULL,
  INDEX (product_id),
  INDEX (material_id),
  CONSTRAINT fk_pr_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_pr_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- cash_register
CREATE TABLE IF NOT EXISTS cash_register (
  id INT AUTO_INCREMENT PRIMARY KEY,
  opened_by INT NULL,
  opened_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  initial_amount DECIMAL(14,4) DEFAULT 0,
  closed_at DATETIME NULL,
  final_amount DECIMAL(14,4) DEFAULT 0,
  diff DECIMAL(14,4) DEFAULT 0,
  status ENUM('open','closed') DEFAULT 'open',
  INDEX (opened_by),
  CONSTRAINT fk_cash_opened_by FOREIGN KEY (opened_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- sales
CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cash_register_id INT NULL,
  user_id INT NULL,
  total DECIMAL(14,4) NOT NULL DEFAULT 0,
  payment_method ENUM('efectivo','transferencia','pendiente') NOT NULL DEFAULT 'efectivo',
  status ENUM('paid','pending') DEFAULT 'paid',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  INDEX (cash_register_id),
  INDEX (user_id),
  CONSTRAINT fk_sales_cash FOREIGN KEY (cash_register_id) REFERENCES cash_register(id) ON DELETE SET NULL,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- sales_items (CORREGIDO: product_id es NULLABLE para soportar ON DELETE SET NULL)
CREATE TABLE IF NOT EXISTS sales_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(12,4) NOT NULL,
  INDEX (sale_id),
  INDEX (product_id),
  CONSTRAINT fk_si_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_si_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- seed master key ejemplo (cambiar)
INSERT INTO settings (`key`,`value`) VALUES ('master_key','changeme') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
