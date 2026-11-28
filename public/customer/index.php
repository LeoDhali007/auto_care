<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
$user = require_customer();
$q = db()->prepare('SELECT id,make,model,registration_number FROM vehicles WHERE customer_id=? ORDER BY id DESC');
$q->execute([$user['id']]);
$vehicles = $q->fetchAll();
$q = db()->prepare('SELECT b.*,p.status AS payment_status,v.make,v.model FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id JOIN vehicles v ON v.id=b.vehicle_id WHERE b.customer_id=? ORDER BY b.created_at DESC,b.id DESC');
$q->execute([$user['id']]);
$bookings = $q->fetchAll();
if ($bookings) {
    $bookingIds = array_map(static fn(array $booking): int => (int)$booking['id'], $bookings);
    $placeholders = implode(',', array_fill(0, count($bookingIds), '?'));
    $serviceQuery = db()->prepare("SELECT booking_id,service_name_snapshot FROM booking_services WHERE booking_id IN ($placeholders) ORDER BY booking_id,service_id");
    $serviceQuery->execute($bookingIds);
    $serviceNamesByBooking = [];
    foreach ($serviceQuery->fetchAll() as $serviceRow) {
        $serviceNamesByBooking[(int)$serviceRow['booking_id']][] = $serviceRow['service_name_snapshot'];
    }
    foreach ($bookings as &$booking) {
        $serviceNames = $serviceNamesByBooking[(int)$booking['id']] ?? [];
        $booking['display_service_names'] = $serviceNames
            ? implode(', ', $serviceNames)
            : $booking['service_name_snapshot'];
    }
    unset($booking);
}
$today = date('Y-m-d');
$upcoming = array_values(array_filter($bookings, static fn(array $booking): bool => $booking['appointment_date'] >= $today && !in_array($booking['status'], ['Completed', 'Cancelled'], true)));
usort($upcoming, static fn(array $a, array $b): int => strcmp($a['appointment_date'], $b['appointment_date']));
$nextAppointment = $upcoming[0] ?? null;
$highlightBookingId = filter_input(INPUT_GET, 'new_booking', FILTER_VALIDATE_INT) ?: 0;
$statusClasses = ['Pending' => 'status-pending', 'Confirmed' => 'status-confirmed', 'In Progress' => 'status-progress', 'Completed' => 'status-completed', 'Cancelled' => 'status-cancelled'];
$statusLabels = ['Confirmed' => 'Approved'];
$title = 'My account';
require dirname(__DIR__,2).'/app/includes/header.php';
?>
<div class="container section-space customer-dashboard">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><div class="eyebrow">Customer area</div><h1 class="h2 fw-bold mb-0 customer-welcome-title">Welcome, <?= e($user['name']) ?></h1></div>
    <div class="dashboard-actions"><a class="btn btn-outline-primary" href="<?= e(url('customer/vehicles.php')) ?>">Manage vehicles</a><a class="btn btn-primary" href="<?= e(url('customer/book.php')) ?>">Book a service</a></div>
  </div>

  <section class="panel p-4 mb-4" id="my-service-requests" aria-labelledby="service-requests-title">
    <div class="dashboard-section-heading"><div><h2 id="service-requests-title" class="h5 fw-bold mb-1">My Service Requests</h2><p class="text-secondary mb-0">Review your requested services and track their status.</p></div><span class="booking-count"><?= count($bookings) ?> <?= count($bookings) === 1 ? 'request' : 'requests' ?></span></div>
    <?php if ($bookings): ?>
      <div class="table-responsive"><table class="table align-middle bookings-table service-requests-table"><thead><tr><th scope="col">Service request</th><th scope="col">Vehicle</th><th scope="col">Requested on</th><th scope="col">Appointment</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Payment</th></tr></thead><tbody>
      <?php foreach ($bookings as $booking): $isNew = (int)$booking['id'] === $highlightBookingId; ?><tr id="booking-<?= (int)$booking['id'] ?>" class="<?= $isNew ? 'booking-row-new' : '' ?>"><td><strong><?= e($booking['display_service_names']) ?></strong><small>Request #<?= (int)$booking['id'] ?></small></td><td><strong><?= e(trim($booking['make'].' '.$booking['model'])) ?></strong><small><?= e($booking['registration_snapshot']) ?></small></td><td><?= e(date('M j, Y', strtotime($booking['created_at']))) ?></td><td><?= e(date('M j, Y', strtotime($booking['appointment_date']))) ?></td><td class="booking-price">₹<?= number_format((float)$booking['price_snapshot'], 0) ?></td><td><span class="booking-status <?= e($statusClasses[$booking['status']] ?? 'status-pending') ?>"><?= e($statusLabels[$booking['status']] ?? $booking['status']) ?></span></td><td><span class="payment-status <?= ($booking['payment_status'] ?? 'Unpaid') === 'Paid' ? 'payment-paid' : 'payment-unpaid' ?>"><?= e($booking['payment_status'] ?? 'Unpaid') ?></span><small>Cash at garage</small></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php else: ?>
      <div class="empty-bookings service-requests-empty"><i class="bi bi-clipboard2-check" aria-hidden="true"></i><strong>You haven&rsquo;t booked any services yet.</strong><span>Your service requests will appear here after you book.</span><a href="<?= e(url('customer/book.php')) ?>">Book a service</a></div>
    <?php endif; ?>
  </section>

  <?php if ($nextAppointment): ?>
    <section class="next-appointment mb-4" aria-labelledby="next-appointment-title">
      <div class="next-appointment-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></div>
      <div class="next-appointment-info"><div class="eyebrow">Coming up</div><h2 id="next-appointment-title"><?= e($nextAppointment['display_service_names']) ?></h2><p><?= e(date('D, M j, Y', strtotime($nextAppointment['appointment_date']))) ?> <span aria-hidden="true">&middot;</span> <?= e($nextAppointment['registration_snapshot']) ?></p></div>
      <span class="booking-status <?= e($statusClasses[$nextAppointment['status']] ?? 'status-pending') ?>"><?= e($statusLabels[$nextAppointment['status']] ?? $nextAppointment['status']) ?></span>
    </section>
  <?php else: ?>
    <section class="next-appointment next-appointment-empty mb-4"><div class="next-appointment-icon"><i class="bi bi-calendar-plus" aria-hidden="true"></i></div><div class="next-appointment-info"><div class="eyebrow">Your schedule</div><h2>No upcoming appointments</h2><p>When you book a service, it will appear here.</p></div><a class="btn btn-primary" href="<?= e(url('customer/book.php')) ?>">Book a service</a></section>
  <?php endif; ?>

  <section class="panel p-4" aria-labelledby="vehicles-title"><div class="dashboard-section-heading"><h2 id="vehicles-title" class="h5 fw-bold">Your vehicles</h2><a href="<?= e(url('customer/vehicles.php')) ?>">View vehicles <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
    <?php if (!$vehicles): ?><p class="text-secondary mb-0">You have not added a vehicle yet. <a href="<?= e(url('customer/vehicles.php')) ?>">Add your first vehicle</a> to book a service.</p>
    <?php else: ?><div class="vehicle-list"><?php foreach ($vehicles as $vehicle): ?><div class="vehicle-chip"><i class="bi bi-car-front" aria-hidden="true"></i><span><?= e(trim($vehicle['make'].' '.$vehicle['model'])) ?></span><strong><?= e($vehicle['registration_number']) ?></strong></div><?php endforeach; ?></div><?php endif; ?>
  </section>
</div>
<?php if ($highlightBookingId > 0): ?><script>window.addEventListener('DOMContentLoaded',function(){var request=document.getElementById('booking-<?= (int)$highlightBookingId ?>');if(request){request.scrollIntoView({behavior:'smooth',block:'center'});window.setTimeout(function(){request.classList.remove('booking-row-new');},4200);}});</script><?php endif; ?>
<?php require dirname(__DIR__,2).'/app/includes/footer.php'; ?>
