-- ============================================================
--  Pharmacy Management System - Database
--  Import this file in phpMyAdmin (Import tab) or MySQL CLI.
--  Default login is created automatically on first visit to
--  login.php  =>  username: admin   password: Admin@123
-- ============================================================
CREATE DATABASE IF NOT EXISTS pharmacy_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacy_db;

DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS medicines;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    first_name      VARCHAR(50)  NOT NULL,
    last_name       VARCHAR(50)  NOT NULL,
    sex             ENUM('Male','Female') NOT NULL,
    username        VARCHAR(40)  NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    phone           VARCHAR(20)  NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    profile_picture VARCHAR(255) NULL,
    user_type       ENUM('admin','pharmacist','cashier') NOT NULL DEFAULT 'cashier',
    user_status     ENUM('active','not active') NOT NULL DEFAULT 'not active',
    remember_token  VARCHAR(64)  NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    icon        VARCHAR(10) NOT NULL DEFAULT '💊'
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100) NULL,
    phone          VARCHAR(20)  NOT NULL,
    email          VARCHAR(100) NULL,
    address        VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE medicines (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    generic_name  VARCHAR(100) NULL,
    category_id   INT NULL,
    supplier_id   INT NULL,
    description   TEXT NULL,
    price         DECIMAL(10,2) NOT NULL,
    quantity      INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 10,
    expiry_date   DATE NOT NULL,
    image         VARCHAR(255) NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone     VARCHAR(20)  NOT NULL,
    email     VARCHAR(100) NULL,
    address   VARCHAR(200) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE sales (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no     VARCHAR(20) NOT NULL UNIQUE,
    customer_id    INT NULL,
    user_id        INT NULL,
    total          DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash','EVC Plus','Card') NOT NULL DEFAULT 'Cash',
    sale_date      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE sale_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sale_id     INT NOT NULL,
    medicine_id INT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    quantity    INT NOT NULL,
    unit_price  DECIMAL(10,2) NOT NULL,
    subtotal    DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id)     REFERENCES sales(id)     ON DELETE CASCADE,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE announcements (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(150) NOT NULL,
    body         TEXT NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------- Sample data ----------------
INSERT INTO categories (name, description, icon) VALUES
('Pain Relief',      'Analgesics and anti-inflammatory medicines', '💊'),
('Antibiotics',      'Medicines that fight bacterial infections',  '🧪'),
('Vitamins',         'Supplements and daily nutrition',            '🍊'),
('Cold & Flu',       'Relief for cough, cold and flu symptoms',    '🤧'),
('Digestive Health', 'Antacids and stomach care',                  '🫄'),
('First Aid',        'Antiseptics, dressings and bandages',        '🩹');

INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES
('Hormuud Pharma Supplies', 'Abdi Warsame',  '0615000111', 'sales@hormuudpharma.com', 'Bakaara Market, Mogadishu'),
('Shifa Medical Traders',   'Hodan Ali',     '0615000222', 'info@shifamedical.com',   'Hodan District, Mogadishu'),
('Nabad Health Import',     'Mohamed Yusuf', '0615000333', 'contact@nabadhealth.com', 'Wadajir, Mogadishu');

INSERT INTO medicines (name, generic_name, category_id, supplier_id, description, price, quantity, reorder_level, expiry_date) VALUES
('Paracetamol 500mg',  'Paracetamol',        1, 1, 'Fast relief from mild to moderate pain and fever.',          1.50, 240, 40, '2028-03-31'),
('Ibuprofen 400mg',    'Ibuprofen',          1, 1, 'Anti-inflammatory for headache, muscle and joint pain.',     2.25, 120, 30, '2027-11-30'),
('Amoxicillin 500mg',  'Amoxicillin',        2, 2, 'Broad-spectrum antibiotic. Prescription required.',          4.80,  85, 25, '2027-08-15'),
('Azithromycin 250mg', 'Azithromycin',       2, 2, 'Antibiotic for respiratory and skin infections.',            6.40,   18, 20, '2027-05-20'),
('Vitamin C 1000mg',   'Ascorbic Acid',      3, 3, 'Immune support effervescent tablets.',                       3.50, 150, 30, '2028-01-31'),
('Multivitamin Daily', 'Multivitamin',       3, 3, 'Complete daily vitamins and minerals.',                      8.90,  60, 20, '2028-06-30'),
('Cough Syrup 100ml',  'Dextromethorphan',   4, 1, 'Soothing syrup for dry and irritating cough.',               4.20,  45, 15, '2027-02-28'),
('Cetirizine 10mg',    'Cetirizine',         4, 2, 'Antihistamine for allergy and runny nose.',                  2.10,   9, 20, '2027-09-30'),
('Omeprazole 20mg',    'Omeprazole',         5, 3, 'Reduces stomach acid, relieves heartburn.',                  5.75,  70, 20, '2027-12-31'),
('Antacid Chewables',  'Calcium Carbonate',  5, 1, 'Quick relief from indigestion and acidity.',                 2.80, 110, 25, '2028-04-30'),
('Antiseptic Solution','Povidone Iodine',    6, 2, 'Wound cleaning and disinfection 100ml.',                     3.20,  55, 15, '2028-02-28'),
('Adhesive Bandages',  'Bandage Strips',     6, 3, 'Box of 50 assorted waterproof bandages.',                    2.60,  95, 20, '2029-01-31');

INSERT INTO customers (full_name, phone, email, address) VALUES
('Walk-in Customer', '0000000000', NULL,                   'N/A'),
('Amina Hassan',     '0617111222', 'amina@example.com',    'Hodan, Mogadishu'),
('Farah Abdullahi',  '0617333444', 'farah@example.com',    'Waberi, Mogadishu'),
('Ladan Omar',       '0617555666', NULL,                   'Hamar Weyne, Mogadishu');

INSERT INTO announcements (title, body, is_published) VALUES
('Welcome to PharmaCare Pharmacy',  'Your trusted neighbourhood pharmacy. Genuine medicines, friendly pharmacists, honest prices.', 1),
('Open every day',                  'We are open Saturday to Thursday 8:00 AM - 10:00 PM and Friday 3:00 PM - 10:00 PM.',          1),
('Free blood pressure check',       'Visit our pharmacist for a free blood pressure and glucose screening every Monday morning.', 1);
