-- DIANZ RESTAURANT database
-- Import in phpMyAdmin (http://localhost/phpmyadmin > Import) or run: mysql -u root < database.sql
-- CREATE DATABASE  dianz_restaurant CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;


CREATE TABLE  users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  role ENUM('staff','customer') NOT NULL DEFAULT 'customer',
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE  food_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  description VARCHAR(255) DEFAULT '',
  available TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE  orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  quantity INT NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  table_no VARCHAR(20) DEFAULT '',
  status ENUM('Pending','Preparing','Served','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO food_items (name, category, price, description) VALUES
('Rolex', 'Snacks', 3000, 'Chapati rolled with eggs and vegetables'),
('Chicken Luwombo', 'Main', 25000, 'Steamed chicken in banana leaves'),
('Matooke & Beef Stew', 'Main', 15000, 'Steamed matooke with beef stew'),
('Chips & Chicken', 'Main', 18000, 'Fried chips with grilled chicken'),
('Passion Fruit Juice', 'Drinks', 4000, 'Fresh passion fruit juice'),
('Tea', 'Drinks', 2000, 'Hot milk tea');
