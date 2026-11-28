CREATE DATABASE IF NOT EXISTS autocare_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autocare_pro;

CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admins (
  id TINYINT UNSIGNED PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT single_admin CHECK (id = 1)
) ENGINE=InnoDB;

CREATE TABLE services (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  make VARCHAR(80) NOT NULL,
  model VARCHAR(80) NOT NULL,
  registration_number VARCHAR(30) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY customer_vehicle_registration (customer_id, registration_number),
  CONSTRAINT vehicles_customer_fk FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  registration_snapshot VARCHAR(30) NOT NULL,
  service_name_snapshot VARCHAR(120) NOT NULL,
  price_snapshot DECIMAL(10,2) NOT NULL,
  appointment_date DATE NOT NULL,
  problem_description TEXT NOT NULL,
  status ENUM('Pending','Confirmed','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT bookings_customer_fk FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT bookings_vehicle_fk FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
  CONSTRAINT bookings_service_fk FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE booking_services (
  booking_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  service_name_snapshot VARCHAR(120) NOT NULL,
  price_snapshot DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (booking_id, service_id),
  CONSTRAINT booking_services_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT booking_services_service_fk FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('Cash') NOT NULL DEFAULT 'Cash',
  status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  recorded_by_admin TINYINT UNSIGNED NULL,
  recorded_at DATETIME NULL,
  CONSTRAINT payments_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT payments_admin_fk FOREIGN KEY (recorded_by_admin) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO services (name, description, price, active) VALUES
('General Service', 'Routine checks and scheduled maintenance to keep your vehicle dependable.', 1499.00, 1),
('Oil Change', 'Engine oil service to support smooth performance and engine health.', 499.00, 1),
('Brake Service', 'Brake inspection and service for safe, confident stopping.', 499.00, 1),
('Battery Check', 'Battery health check and terminal inspection.', 299.00, 1),
('Tire Replacement', 'Tire replacement to help restore grip and safe handling.', 499.00, 1),
('Engine Diagnostic', 'Computer-assisted checks to identify engine issues.', 499.00, 1),
('AC Service & Repair', 'Air conditioning inspection, cleaning, and repair for reliable cabin cooling.', 999.00, 1),
('Car Wash & Cleaning', 'Exterior wash and interior cleaning to keep your vehicle fresh.', 399.00, 1);

CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  KEY sessions_last_activity (last_activity)
) ENGINE=InnoDB;
