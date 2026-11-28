<?php
require_once dirname(__DIR__, 2) . '/app/config/config.php';
$user = require_customer();
verify_csrf();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleNameModel = trim($_POST['vehicle_name_model'] ?? '');
    $registrationNumber = strtoupper(trim($_POST['registration_number'] ?? ''));

    if ($vehicleNameModel === '' || mb_strlen($vehicleNameModel) > 80) {
        $errors[] = 'Enter a vehicle name and model (up to 80 characters).';
    }
    if (!preg_match('/^[A-Z0-9 -]{3,30}$/', $registrationNumber)) {
        $errors[] = 'Enter a valid registration number.';
    }

    if (!$errors) {
        try {
            $query = db()->prepare('INSERT INTO vehicles(customer_id,make,model,registration_number) VALUES(?,?,?,?)');
            $query->execute([$user['id'], $vehicleNameModel, '', $registrationNumber]);
            flash('Vehicle added.');
            redirect('customer/vehicles.php');
        } catch (PDOException $exception) {
            $errors[] = 'That registration number is already on your account.';
        }
    }
}

$query = db()->prepare('SELECT * FROM vehicles WHERE customer_id=? ORDER BY id DESC');
$query->execute([$user['id']]);
$vehicles = $query->fetchAll();
$title = 'My vehicles';
require dirname(__DIR__, 2) . '/app/includes/header.php';
?>
<div class="container section-space">
  <h1 class="h2 fw-bold customer-vehicles-title">My vehicles</h1>
  <div class="row g-4 mt-1">
    <div class="col-lg-5">
      <div class="panel p-4">
        <h2 class="h5 fw-bold">Add a vehicle</h2>
        <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="vehicle-name-model">Vehicle Name and Model</label>
            <input class="form-control" id="vehicle-name-model" name="vehicle_name_model" maxlength="80" required value="<?= e($_POST['vehicle_name_model'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="registration-number">Registration number</label>
            <input class="form-control" id="registration-number" name="registration_number" maxlength="30" required value="<?= e($_POST['registration_number'] ?? '') ?>">
          </div>
          <button class="btn btn-primary">Save vehicle</button>
        </form>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="panel p-4">
        <h2 class="h5 fw-bold">Saved vehicles</h2>
        <?php foreach ($vehicles as $vehicle): ?>
          <div class="border-bottom py-3"><strong><?= e(trim($vehicle['make'] . ' ' . $vehicle['model'])) ?></strong><div class="text-secondary"><?= e($vehicle['registration_number']) ?></div></div>
        <?php endforeach; ?>
        <?php if (!$vehicles): ?><p class="text-secondary mb-0">No vehicles added.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/app/includes/footer.php'; ?>