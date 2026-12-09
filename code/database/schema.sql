-- BU Blood Bank Management System
-- Import this file in phpMyAdmin (or: mysql -u root < database/schema.sql)
-- Demo dates are relative to the import date, so the dashboard always looks current.

DROP DATABASE IF EXISTS bu_blood_bank;
CREATE DATABASE bu_blood_bank CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bu_blood_bank;

-- One table for all four roles. `code` holds the role's own ID:
-- Student ID (donor), Patient ID (patient), Employee ID (manager), Admin ID (admin).
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role           ENUM('donor','patient','manager','admin') NOT NULL,
  code           VARCHAR(30)  NOT NULL UNIQUE,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(120) NOT NULL UNIQUE,
  phone          VARCHAR(20)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  blood_group    ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NULL,
  dob            DATE NULL,
  address        VARCHAR(255) NULL,
  designation    VARCHAR(80)  NULL,
  status         ENUM('active','pending','blocked') NOT NULL DEFAULT 'active',
  reset_token    CHAR(64) NULL,
  reset_expires  DATETIME NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (role), INDEX (blood_group)
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donor_id        INT UNSIGNED NOT NULL,
  blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  preferred_date  DATE NOT NULL,
  preferred_time  TIME NOT NULL,
  contact         VARCHAR(20) NOT NULL,
  status          ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  note            VARCHAR(255) NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE donations (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donor_id        INT UNSIGNED NOT NULL,
  appointment_id  INT UNSIGNED NULL,
  blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  donation_date   DATE NOT NULL,
  quantity_ml     SMALLINT UNSIGNED NOT NULL,
  status          ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  remarks         VARCHAR(255) NULL,
  verified_by     INT UNSIGNED NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE blood_requests (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT UNSIGNED NOT NULL,
  blood_group      ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  units_required   TINYINT UNSIGNED NOT NULL,
  required_date    DATE NOT NULL,
  hospital         VARCHAR(150) NOT NULL,
  contact          VARCHAR(20) NOT NULL,
  urgency          ENUM('normal','urgent') NOT NULL DEFAULT 'normal',
  status           ENUM('pending','approved','rejected','issued','received','cancelled') NOT NULL DEFAULT 'pending',
  staff_note       VARCHAR(255) NULL,
  handled_by       INT UNSIGNED NULL,
  issued_at        DATETIME NULL,
  received_at      DATETIME NULL,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- One row = one blood bag.
CREATE TABLE blood_units (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_code         VARCHAR(20) NOT NULL UNIQUE,
  blood_group       ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  volume_ml         SMALLINT UNSIGNED NOT NULL DEFAULT 450,
  collection_date   DATE NOT NULL,
  expiry_date       DATE NOT NULL,
  storage_location  VARCHAR(60) NOT NULL,
  status            ENUM('available','issued','expired','discarded') NOT NULL DEFAULT 'available',
  reason            VARCHAR(255) NULL,
  donation_id       INT UNSIGNED NULL,
  request_id        INT UNSIGNED NULL,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE SET NULL,
  FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE SET NULL,
  INDEX (blood_group, status, expiry_date)
) ENGINE=InnoDB;

-- Minimum bags per group before the board shows "Low".
CREATE TABLE stock_thresholds (
  blood_group  ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') PRIMARY KEY,
  min_units    TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

INSERT INTO stock_thresholds VALUES
('A+',6),('A-',3),('B+',8),('B-',3),('AB+',3),('AB-',2),('O+',8),('O-',4);

-- ---------------------------------------------------------------
-- Demo data. Every demo account uses the password: password123
-- ---------------------------------------------------------------
SET @pw = '$2y$10$17EyI8jMBa5he854Am8O4.6mJV6G3J8exoquB0IuthqQQFNPSz0tu';

INSERT INTO users (role, code, name, email, phone, password_hash, blood_group, dob, address, designation, status) VALUES
('admin',   'ADM-001',      'System Admin',        'admin@bu.edu.bd',   '01700000001', @pw, NULL, NULL, 'Bangladesh University, Mohammadpur', 'Administrator', 'active'),
('manager', 'EMP-1021',     'Rafiq Hasan',         'manager@bu.edu.bd', '01700000002', @pw, NULL, NULL, 'Medical Centre, BU',  'Inventory Manager', 'active'),
('donor',   '202321066010', 'Onnona Akter Fahima', 'donor@bu.edu.bd',   '01811000010', @pw, 'B+',  '2003-04-12', 'Mohammadpur, Dhaka', NULL, 'active'),
('donor',   '202321066021', 'Jannatul Jannat',     'jannat@bu.edu.bd',  '01811000021', @pw, 'O-',  '2002-11-02', 'Shyamoli, Dhaka',    NULL, 'active'),
('donor',   '202321066031', 'Kaniz Ferdaous',      'kaniz@bu.edu.bd',   '01811000031', @pw, 'A+',  '2003-01-25', 'Adabor, Dhaka',      NULL, 'active'),
('patient', 'P-2026-0001',  'Abdul Karim',         'patient@bu.edu.bd', '01911000001', @pw, NULL, NULL, 'Dhanmondi, Dhaka', NULL, 'active'),
('manager', 'EMP-1044',     'Nusrat Jahan',        'nusrat@bu.edu.bd',  '01700000003', @pw, NULL, NULL, 'Medical Centre, BU', 'Lab Technologist', 'pending');

-- Donations (verified ones created bags below)
INSERT INTO donations (donor_id, blood_group, donation_date, quantity_ml, status, remarks, verified_by) VALUES
(3, 'B+', CURDATE() - INTERVAL 150 DAY, 450, 'verified', 'Campus drive', 2),
(4, 'O-', CURDATE() - INTERVAL 20 DAY,  450, 'verified', 'Walk-in',      2),
(5, 'A+', CURDATE() - INTERVAL 3 DAY,   350, 'pending',  'Donated at medical centre', NULL);

INSERT INTO appointments (donor_id, blood_group, preferred_date, preferred_time, contact, status) VALUES
(3, 'B+', CURDATE() + INTERVAL 2 DAY, '10:30:00', '01811000010', 'pending');

INSERT INTO blood_units (unit_code, blood_group, volume_ml, collection_date, expiry_date, storage_location, status, donation_id) VALUES
('BU-0001','O-',450, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 15 DAY, 'Fridge 1 / Shelf A', 'available', 2),
('BU-0002','O-',450, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 5 DAY,  'Fridge 1 / Shelf A', 'available', NULL),
('BU-0003','O+',450, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 25 DAY, 'Fridge 1 / Shelf B', 'available', NULL),
('BU-0004','O+',450, CURDATE() - INTERVAL 12 DAY, CURDATE() + INTERVAL 23 DAY, 'Fridge 1 / Shelf B', 'available', NULL),
('BU-0005','O+',450, CURDATE() - INTERVAL 28 DAY, CURDATE() + INTERVAL 7 DAY,  'Fridge 1 / Shelf B', 'available', NULL),
('BU-0006','A+',450, CURDATE() - INTERVAL 8 DAY,  CURDATE() + INTERVAL 27 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0007','A+',450, CURDATE() - INTERVAL 9 DAY,  CURDATE() + INTERVAL 26 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0008','A+',350, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 20 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0009','A+',450, CURDATE() - INTERVAL 16 DAY, CURDATE() + INTERVAL 19 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0010','A+',450, CURDATE() - INTERVAL 2 DAY,  CURDATE() + INTERVAL 33 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0011','A+',450, CURDATE() - INTERVAL 4 DAY,  CURDATE() + INTERVAL 31 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0012','A+',450, CURDATE() - INTERVAL 6 DAY,  CURDATE() + INTERVAL 29 DAY, 'Fridge 2 / Shelf A', 'available', NULL),
('BU-0013','B+',450, CURDATE() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 30 DAY, 'Fridge 2 / Shelf B', 'available', NULL),
('BU-0014','B+',450, CURDATE() - INTERVAL 11 DAY, CURDATE() + INTERVAL 24 DAY, 'Fridge 2 / Shelf B', 'available', NULL),
('BU-0015','B+',450, CURDATE() - INTERVAL 14 DAY, CURDATE() + INTERVAL 21 DAY, 'Fridge 2 / Shelf B', 'available', NULL),
('BU-0016','B-',450, CURDATE() - INTERVAL 7 DAY,  CURDATE() + INTERVAL 28 DAY, 'Fridge 3 / Shelf A', 'available', NULL),
('BU-0017','AB+',450,CURDATE() - INTERVAL 3 DAY,  CURDATE() + INTERVAL 32 DAY, 'Fridge 3 / Shelf B', 'available', NULL),
('BU-0018','AB+',450,CURDATE() - INTERVAL 13 DAY, CURDATE() + INTERVAL 22 DAY, 'Fridge 3 / Shelf B', 'available', NULL),
('BU-0019','AB+',450,CURDATE() - INTERVAL 18 DAY, CURDATE() + INTERVAL 17 DAY, 'Fridge 3 / Shelf B', 'available', NULL),
('BU-0020','AB+',450,CURDATE() - INTERVAL 21 DAY, CURDATE() + INTERVAL 14 DAY, 'Fridge 3 / Shelf B', 'available', NULL),
('BU-0021','B+',450, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 5 DAY, 'Fridge 2 / Shelf B', 'available', NULL),
('BU-0022','A-',450, CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 25 DAY,'Fridge 3 / Shelf A', 'discarded', NULL);

UPDATE blood_units SET reason = 'Bag seal damaged' WHERE unit_code = 'BU-0022';

INSERT INTO blood_requests (patient_id, blood_group, units_required, required_date, hospital, contact, urgency, status) VALUES
(6, 'O+', 2, CURDATE() + INTERVAL 1 DAY, 'Dhaka Medical College Hospital, Ward 7', '01911000001', 'urgent', 'pending'),
(6, 'A-', 1, CURDATE() + INTERVAL 4 DAY, 'Popular Medical College Hospital',      '01911000001', 'normal', 'pending');
