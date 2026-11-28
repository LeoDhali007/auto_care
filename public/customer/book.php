<?php
require_once dirname(__DIR__, 2) . '/app/config/config.php';
$user = require_customer();
verify_csrf();

$errors = [];
$selectedServiceIds = [];
$rawServiceIds = $_POST['service_ids'] ?? (isset($_POST['service_id']) ? [$_POST['service_id']] : []);
if (is_array($rawServiceIds)) {
    foreach ($rawServiceIds as $rawId) {
        if (is_scalar($rawId) && ctype_digit((string)$rawId) && (int)$rawId > 0) {
            $selectedServiceIds[] = (int)$rawId;
        }
    }
}
$selectedServiceIds = array_values(array_unique($selectedServiceIds));

$vehicleQuery = db()->prepare('SELECT id,make,model,registration_number FROM vehicles WHERE customer_id=? ORDER BY id');
$vehicleQuery->execute([$user['id']]);
$vehicles = $vehicleQuery->fetchAll();
$services = db()->query("SELECT id,name,price FROM services WHERE active=1 ORDER BY FIELD(name,'Oil Change','Brake Service','Battery Check','Tire Replacement','Engine Diagnostic','General Service','AC Service & Repair','Car Wash & Cleaning'),id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $problem = trim($_POST['problem_description'] ?? '');

    $vehicleQuery = db()->prepare('SELECT * FROM vehicles WHERE id=? AND customer_id=?');
    $vehicleQuery->execute([$vehicleId, $user['id']]);
    $vehicle = $vehicleQuery->fetch();

    $selectedServices = [];
    if (!$selectedServiceIds) {
        $errors[] = 'Select at least one service.';
    } elseif (count($selectedServiceIds) > count($services)) {
        $errors[] = 'Choose from the available services and try again.';
    } else {
        $placeholders = implode(',', array_fill(0, count($selectedServiceIds), '?'));
        $serviceQuery = db()->prepare("SELECT id,name,price FROM services WHERE active=1 AND id IN ($placeholders)");
        $serviceQuery->execute($selectedServiceIds);
        $selectedServices = $serviceQuery->fetchAll();
        $serviceOrder = array_flip($selectedServiceIds);
        usort($selectedServices, static function (array $left, array $right) use ($serviceOrder): int {
            return $serviceOrder[(int)$left['id']] <=> $serviceOrder[(int)$right['id']];
        });
        if (count($selectedServices) !== count($selectedServiceIds)) {
            $errors[] = 'One or more selected services are unavailable. Please choose again.';
        }
    }

    if (!$vehicle) $errors[] = 'Select one of your vehicles.';
    if (!valid_date($appointmentDate) || $appointmentDate < date('Y-m-d')) $errors[] = 'Choose a valid appointment date.';
    if ($problem === '' || mb_strlen($problem) > 2000) $errors[] = 'Describe the problem (up to 2,000 characters).';

    if (!$errors) {
        $pdo = db();
        $firstService = $selectedServices[0];
        $totalCents = array_sum(array_map(static fn(array $service): int => (int)round((float)$service['price'] * 100), $selectedServices));
        $totalPrice = number_format($totalCents / 100, 2, '.', '');
        $serviceSnapshots = [];
        foreach ($selectedServices as $service) {
            $serviceSnapshots[] = [
                'id' => (int)$service['id'],
                'name' => $service['name'],
                'price' => $service['price'],
            ];
        }

        $pdo->beginTransaction();
        try {
            $bookingQuery = $pdo->prepare('INSERT INTO bookings(customer_id,vehicle_id,service_id,registration_snapshot,service_name_snapshot,price_snapshot,appointment_date,problem_description) VALUES(?,?,?,?,?,?,?,?)');
            $bookingQuery->execute([
                $user['id'], $vehicle['id'], $firstService['id'], $vehicle['registration_number'],
                $firstService['name'], $totalPrice, $appointmentDate, $problem,
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $bookingServiceQuery = $pdo->prepare('INSERT INTO booking_services(booking_id,service_id,service_name_snapshot,price_snapshot) VALUES(?,?,?,?)');
            foreach ($serviceSnapshots as $service) {
                $bookingServiceQuery->execute([$bookingId, $service['id'], $service['name'], $service['price']]);
            }

            $paymentQuery = $pdo->prepare('INSERT INTO payments(booking_id,amount) VALUES(?,?)');
            $paymentQuery->execute([$bookingId, $totalPrice]);
            $pdo->commit();

            $phoneQuery = db()->prepare('SELECT phone FROM customers WHERE id=?');
            $phoneQuery->execute([$user['id']]);
            $mailData = [
                'id' => $bookingId,
                'customer' => $user['name'],
                'phone' => $phoneQuery->fetchColumn() ?: '',
                'registration_snapshot' => $vehicle['registration_number'],
                'service_name_snapshot' => implode(', ', array_column($serviceSnapshots, 'name')),
                'appointment_date' => $appointmentDate,
                'problem_description' => $problem,
            ];
            send_admin_booking_email($mailData);
            flash('Your service request was submitted successfully.');
            redirect('customer/index.php?new_booking=' . $bookingId . '#my-service-requests');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Booking could not be saved. Please try again.';
            error_log($exception->getMessage());
        }
    }
}

$title = 'Book a service';
require dirname(__DIR__, 2) . '/app/includes/header.php';
?>
<div class="container"><div class="panel form-card booking-card">
  <h1 class="h3 fw-bold">Book Your Service</h1>
  <p class="text-secondary">Appointments take place at the service centre. Payment is cash at the garage.</p>
  <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
  <?php if (!$vehicles): ?><div class="alert alert-info">Add a vehicle before booking. <a href="<?= e(url('customer/vehicles.php')) ?>">Manage vehicles</a></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="vehicle-select">Vehicle</label>
      <select class="form-select" id="vehicle-select" name="vehicle_id" required>
        <option value="">Choose the vehicle for this appointment</option>
        <?php foreach ($vehicles as $vehicleOption): ?>
          <option value="<?= (int)$vehicleOption['id'] ?>" <?= (int)($_POST['vehicle_id'] ?? 0) === (int)$vehicleOption['id'] ? 'selected' : '' ?>><?= e(trim($vehicleOption['make'] . ' ' . $vehicleOption['model'])) ?> &middot; <?= e($vehicleOption['registration_number']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-text">Only vehicles saved to your account can be booked.</div>
    </div>
    <div class="mb-3">
      <span class="form-label d-block">Services</span>
      <div class="booking-service-options" role="group" aria-label="Available services">
        <?php foreach ($services as $service): ?>
          <div class="booking-service-option">
            <input class="form-check-input" type="checkbox" id="service-<?= (int)$service['id'] ?>" name="service_ids[]" value="<?= (int)$service['id'] ?>" data-name="<?= e($service['name']) ?>" data-price="<?= e((string)$service['price']) ?>" <?= in_array((int)$service['id'], $selectedServiceIds, true) ? 'checked' : '' ?>>
            <label class="booking-service-label" for="service-<?= (int)$service['id'] ?>"><span><?= e($service['name']) ?></span><strong>₹<?= number_format((float)$service['price'], 2) ?></strong></label>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="form-text" id="service-help">Select or deselect any service with one click. You can choose more than one.</div>
      <div class="booking-price-summary mt-2" id="service-price-summary" aria-live="polite">
        <div>
          <span class="booking-selected-label">Selected services</span>
          <ul class="booking-selected-list" id="selected-service-list"><li>None selected</li></ul>
        </div>
        <strong>Total: <span id="selected-service-price">₹0</span></strong>
      </div>
      <div class="form-text">Payment is collected in cash at the service centre.</div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="appointment-date">Appointment date</label>
      <input class="form-control" id="appointment-date" type="date" name="appointment_date" min="<?= e(date('Y-m-d')) ?>" required value="<?= e($_POST['appointment_date'] ?? '') ?>">
      <div class="form-text">Choose today or a future date. The garage will confirm your appointment.</div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="problem-description">Problem description</label>
      <textarea class="form-control" id="problem-description" name="problem_description" rows="4" maxlength="2000" required placeholder="Tell us what you noticed, such as a sound, warning light, or performance issue."><?= e($_POST['problem_description'] ?? '') ?></textarea>
      <div class="form-text">A short description helps our team prepare before you arrive.</div>
    </div>
    <button class="btn btn-primary" <?= !$vehicles || !$services ? 'disabled' : '' ?>>Submit booking</button>
  </form>
</div></div>
<script>
(function () {
  var checkboxes = Array.from(document.querySelectorAll('input[name="service_ids[]"]'));
  if (!checkboxes.length) return;
  var list = document.getElementById('selected-service-list');
  var price = document.getElementById('selected-service-price');
  var currency = new Intl.NumberFormat('en-IN', {style: 'currency', currency: 'INR', maximumFractionDigits: 0});

  function updatePrice() {
    var selected = checkboxes.filter(function (checkbox) { return checkbox.checked; });
    list.textContent = '';
    if (!selected.length) {
      var emptyItem = document.createElement('li');
      emptyItem.textContent = 'None selected';
      list.appendChild(emptyItem);
      price.textContent = '₹0';
      return;
    }
    var total = 0;
    selected.forEach(function (checkbox) {
      var amount = Number(checkbox.dataset.price || 0);
      total += amount;
      var item = document.createElement('li');
      item.textContent = checkbox.dataset.name + ' — ' + currency.format(amount);
      list.appendChild(item);
    });
    price.textContent = currency.format(total);
  }

  checkboxes.forEach(function (checkbox) { checkbox.addEventListener('change', updatePrice); });
  updatePrice();
})();
</script>
<?php require dirname(__DIR__, 2) . '/app/includes/footer.php'; ?>
