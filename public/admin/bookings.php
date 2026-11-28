<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
$admin = require_admin();
verify_csrf();
$statuses = ['Pending','Confirmed','In Progress','Completed','Cancelled'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['booking_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    $paid = ($_POST['payment_status'] ?? '') === 'Paid';

    if (!in_array($status, $statuses, true)) {
        $message = 'Invalid status.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('UPDATE bookings SET status=? WHERE id=?');
            $q->execute([$status, $id]);
            $q = $pdo->prepare("UPDATE payments SET status=?,recorded_at=CASE WHEN ?='Paid' THEN COALESCE(recorded_at,NOW()) ELSE NULL END,recorded_by_admin=CASE WHEN ?='Paid' THEN ? ELSE NULL END WHERE booking_id=?");
            $paymentStatus = $paid ? 'Paid' : 'Unpaid';
            $q->execute([$paymentStatus, $paymentStatus, $paymentStatus, $admin['id'], $id]);
            $pdo->commit();
            flash('Booking updated.');
            redirect('admin/bookings.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = 'Could not update booking.';
            error_log($exception->getMessage());
        }
    }
}

$rows = db()->query('SELECT b.*,c.full_name,c.email,c.phone,v.make,v.model,p.amount AS payment_amount,p.method AS payment_method,p.status AS payment_status,p.recorded_at FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN payments p ON p.booking_id=b.id ORDER BY b.created_at DESC,b.id DESC')->fetchAll();
$serviceRows = db()->query('SELECT booking_id,service_name_snapshot,price_snapshot FROM booking_services ORDER BY booking_id,service_name_snapshot')->fetchAll();
$servicesByBooking = [];
foreach ($serviceRows as $serviceRow) {
    $servicesByBooking[(int)$serviceRow['booking_id']][] = $serviceRow;
}
$title = 'Manage bookings';
require dirname(__DIR__,2).'/app/includes/header.php';
?>
<div class="container section-space admin-bookings-page">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><div class="eyebrow">Admin area</div><h1 class="h2 fw-bold mb-0">Bookings Management</h1></div><a class="btn btn-outline-primary" href="<?= e(url('admin/index.php')) ?>">Dashboard</a></div>
  <?php if ($message): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
  <div class="panel p-3 admin-bookings-panel"><div class="table-responsive admin-bookings-responsive"><table class="table align-middle admin-bookings-table"><thead><tr><th scope="col">Customer</th><th scope="col">Vehicle</th><th scope="col">Selected Services &amp; Prices</th><th scope="col">Appointment</th><th scope="col">Booking Status</th><th scope="col">Cash / Payment</th><th scope="col">Update</th></tr></thead><tbody>
  <?php foreach ($rows as $row): ?>
    <?php $paymentStatus = $row['payment_status'] ?? 'Unpaid'; $cashAmount = $row['payment_amount'] ?? $row['price_snapshot']; ?>
    <tr>
      <td><strong><?= e($row['full_name']) ?></strong><a class="admin-contact-link" href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a><small><?= e($row['phone']) ?></small></td>
      <td><strong><?= e(trim($row['make'].' '.$row['model'])) ?></strong><small>Registration: <?= e($row['registration_snapshot']) ?></small></td>
      <td><div class="d-flex flex-column gap-1"><?php foreach ($servicesByBooking[(int)$row['id']] ?? [['service_name_snapshot' => $row['service_name_snapshot'], 'price_snapshot' => $row['price_snapshot']]] as $bookingService): ?><div><strong><?= e($bookingService['service_name_snapshot']) ?></strong><small>₹<?= number_format((float)$bookingService['price_snapshot'], 2) ?></small></div><?php endforeach; ?></div><small>Request #<?= (int)$row['id'] ?></small></td>
      <td><?= e(date('M j, Y', strtotime($row['appointment_date']))) ?><small>Requested <?= e(date('M j, Y', strtotime($row['created_at']))) ?></small></td>
      <td><span class="booking-status <?= e(match ($row['status']) {'Pending'=>'status-pending','Confirmed'=>'status-confirmed','In Progress'=>'status-progress','Completed'=>'status-completed','Cancelled'=>'status-cancelled',default=>'status-pending'}) ?>"><?= e($row['status'] === 'Confirmed' ? 'Approved' : $row['status']) ?></span></td>
      <td class="cash-amount-cell"><strong class="cash-amount">₹<?= number_format((float)$cashAmount, 2) ?></strong><span class="payment-status <?= $paymentStatus === 'Paid' ? 'payment-paid' : 'payment-unpaid' ?>"><?= e($paymentStatus) ?></span><small><?= e($row['payment_method'] ?? 'Cash') ?><?= $row['recorded_at'] ? ' · '.e(date('M j, Y', strtotime($row['recorded_at']))) : ' · At garage' ?></small></td>
      <td><form method="post" class="booking-update-form"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$row['id'] ?>"><label class="visually-hidden" for="status-<?= (int)$row['id'] ?>">Booking status</label><select class="form-select form-select-sm" id="status-<?= (int)$row['id'] ?>" name="status"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $status === $row['status'] ? 'selected' : '' ?>><?= e($status === 'Confirmed' ? 'Approved' : $status) ?></option><?php endforeach; ?></select><label class="visually-hidden" for="payment-<?= (int)$row['id'] ?>">Cash payment status</label><select class="form-select form-select-sm" id="payment-<?= (int)$row['id'] ?>" name="payment_status"><option value="Unpaid" <?= $paymentStatus !== 'Paid' ? 'selected' : '' ?>>Cash unpaid</option><option value="Paid" <?= $paymentStatus === 'Paid' ? 'selected' : '' ?>>Cash paid</option></select><button class="btn btn-sm btn-primary">Save</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No bookings yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
</div>
<?php require dirname(__DIR__,2).'/app/includes/footer.php'; ?>
