USE autocare_pro;

-- Keep the existing single-service columns on bookings for legacy compatibility.
-- This table stores each selected service and its price as booked.
CREATE TABLE IF NOT EXISTS booking_services (
  booking_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  service_name_snapshot VARCHAR(120) NOT NULL,
  price_snapshot DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (booking_id, service_id),
  CONSTRAINT booking_services_booking_fk FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT booking_services_service_fk FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

-- Preserve each existing booking as a one-service request.
INSERT INTO booking_services (booking_id, service_id, service_name_snapshot, price_snapshot)
SELECT b.id, b.service_id, b.service_name_snapshot, b.price_snapshot
FROM bookings AS b
LEFT JOIN booking_services AS bs
  ON bs.booking_id = b.id AND bs.service_id = b.service_id
WHERE bs.booking_id IS NULL;
