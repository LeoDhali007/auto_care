<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
require_admin();
$pdo = db();
$stats = [
    'bookings' => (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='Pending'")->fetchColumn(),
    'customers' => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'paid' => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'")->fetchColumn(),
];
$title = 'Admin dashboard';
require dirname(__DIR__,2).'/app/includes/header.php';
?>
<div class="container section-space admin-dashboard">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><div class="eyebrow">Admin area</div><h1 class="h2 fw-bold mb-0">Dashboard</h1></div>
    <div class="admin-dashboard-actions"><a class="btn btn-outline-primary" href="<?= e(url('admin/customers.php')) ?>">Customer Information</a><a class="btn btn-primary" href="<?= e(url('admin/bookings.php')) ?>">Bookings Management</a></div>
  </div>
  <div class="row g-3 admin-stat-grid">
    <div class="col-6 col-lg-3"><div class="dashboard-stat"><div class="text-secondary">Total Bookings</div><strong><?= $stats['bookings'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="dashboard-stat"><div class="text-secondary">Awaiting Review</div><strong><?= $stats['pending'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="dashboard-stat"><div class="text-secondary">Customers</div><strong><?= $stats['customers'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="dashboard-stat cash-stat"><div class="text-secondary">Cash Collected</div><strong>₹<?= number_format($stats['paid'], 2) ?></strong></div></div>
  </div>
  <section class="panel p-4 mt-4 admin-dashboard-panel">
    <div class="dashboard-section-heading"><div><h2 class="h5 fw-bold mb-1">Bookings Management</h2><p class="text-secondary mb-0">Review requests, update booking status, and record cash payments.</p></div><a class="btn btn-primary" href="<?= e(url('admin/bookings.php')) ?>">View bookings</a></div>
  </section>
  <section class="panel p-4 mt-4 admin-dashboard-panel">
    <div class="dashboard-section-heading"><div><h2 class="h5 fw-bold mb-1">Customer Information</h2><p class="text-secondary mb-0">View customer contact details, vehicles, and booking counts.</p></div><a class="btn btn-outline-primary" href="<?= e(url('admin/customers.php')) ?>">View customers</a></div>
  </section>
</div>
<?php require dirname(__DIR__,2).'/app/includes/footer.php'; ?>
