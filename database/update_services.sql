USE autocare_pro;

-- Add the admin payment attribution field when upgrading an older database.
ALTER TABLE payments ADD COLUMN IF NOT EXISTS recorded_by_admin TINYINT UNSIGNED NULL;

-- Add its foreign key only once, so this update script can be imported repeatedly.
SET @has_payments_admin_fk = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'payments'
    AND CONSTRAINT_NAME = 'payments_admin_fk'
);
SET @add_payments_admin_fk = IF(
  @has_payments_admin_fk = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_admin_fk FOREIGN KEY (recorded_by_admin) REFERENCES admins(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE payments_admin_fk_statement FROM @add_payments_admin_fk;
EXECUTE payments_admin_fk_statement;
DEALLOCATE PREPARE payments_admin_fk_statement;

-- Rename legacy rows when possible. If both names already exist, hide the old
-- row without deleting it so existing booking references remain intact.
UPDATE services AS legacy JOIN services AS current_service ON current_service.name='General Service'
SET legacy.active=0 WHERE legacy.name='Full Service';
UPDATE services SET name='General Service' WHERE name='Full Service' AND active=1;
UPDATE services AS legacy JOIN services AS current_service ON current_service.name='Brake Service'
SET legacy.active=0 WHERE legacy.name='Brake Inspection';
UPDATE services SET name='Brake Service' WHERE name='Brake Inspection' AND active=1;

-- Refresh existing approved services and add missing entries. Safe to rerun.
UPDATE services SET description='Engine oil and filter replacement for smooth, reliable performance.', price=499.00, active=1 WHERE name='Oil Change';
UPDATE services SET description='Brake inspection and servicing to help keep every stop safe.', price=499.00, active=1 WHERE name='Brake Service';
UPDATE services SET description='Battery health check and terminal inspection.', price=299.00, active=1 WHERE name='Battery Check';
UPDATE services SET description='Tire replacement to help restore grip and safe handling.', price=499.00, active=1 WHERE name='Tire Replacement';
UPDATE services SET description='Computer-assisted checks to identify engine issues.', price=499.00, active=1 WHERE name='Engine Diagnostic';
UPDATE services SET description='Routine checks and scheduled maintenance to keep your vehicle dependable.', price=1499.00, active=1 WHERE name='General Service';
UPDATE services SET description='Air conditioning inspection, cleaning, and repair for reliable cabin cooling.', price=999.00, active=1 WHERE name='AC Service & Repair';
UPDATE services SET description='Exterior wash and interior cleaning to keep your vehicle fresh.', price=399.00, active=1 WHERE name='Car Wash & Cleaning';

INSERT INTO services (name, description, price, active) SELECT 'Oil Change', 'Engine oil and filter replacement for smooth, reliable performance.', 499.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Oil Change');
INSERT INTO services (name, description, price, active) SELECT 'Brake Service', 'Brake inspection and servicing to help keep every stop safe.', 499.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Brake Service');
INSERT INTO services (name, description, price, active) SELECT 'Battery Check', 'Battery health check and terminal inspection.', 299.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Battery Check');
INSERT INTO services (name, description, price, active) SELECT 'Tire Replacement', 'Tire replacement to help restore grip and safe handling.', 499.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Tire Replacement');
INSERT INTO services (name, description, price, active) SELECT 'Engine Diagnostic', 'Computer-assisted checks to identify engine issues.', 499.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Engine Diagnostic');
INSERT INTO services (name, description, price, active) SELECT 'General Service', 'Routine checks and scheduled maintenance to keep your vehicle dependable.', 1499.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='General Service');
INSERT INTO services (name, description, price, active) SELECT 'AC Service & Repair', 'Air conditioning inspection, cleaning, and repair for reliable cabin cooling.', 999.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='AC Service & Repair');
INSERT INTO services (name, description, price, active) SELECT 'Car Wash & Cleaning', 'Exterior wash and interior cleaning to keep your vehicle fresh.', 399.00, 1 WHERE NOT EXISTS (SELECT 1 FROM services WHERE name='Car Wash & Cleaning');
