<?php
require_once dirname(__DIR__) . '/app/config/config.php';
$defaultServices = [
    ['name' => 'General Service', 'description' => 'Routine checks and scheduled maintenance to keep your vehicle dependable.', 'price' => 1499],
    ['name' => 'Oil Change', 'description' => 'Engine oil service to support smooth performance and engine health.', 'price' => 499],
    ['name' => 'Brake Service', 'description' => 'Brake inspection and service for safe, confident stopping.', 'price' => 499],
    ['name' => 'Battery Check', 'description' => 'Battery health check and terminal inspection.', 'price' => 299],
    ['name' => 'Tire Replacement', 'description' => 'Tire replacement to help restore grip and safe handling.', 'price' => 499],
    ['name' => 'Engine Diagnostic', 'description' => 'Computer-assisted checks to identify engine issues.', 'price' => 499],
    ['name' => 'AC Service & Repair', 'description' => 'Air conditioning inspection, cleaning, and repair for reliable cabin cooling.', 'price' => 999],
    ['name' => 'Car Wash & Cleaning', 'description' => 'Exterior wash and interior cleaning to keep your vehicle fresh.', 'price' => 399],
];
$approvedServiceNames = array_column($defaultServices, 'name');
try {
    $pdo = db();
    $storedServiceNames = $pdo->query('SELECT name FROM services')->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($approvedServiceNames, $storedServiceNames)) {
        $services = $defaultServices;
    } else {
        $services = $pdo->query("SELECT id,name,description,price FROM services WHERE active=1 AND name IN ('General Service','Oil Change','Brake Service','Battery Check','Tire Replacement','Engine Diagnostic','AC Service & Repair','Car Wash & Cleaning') ORDER BY FIELD(name,'General Service','Oil Change','Brake Service','Battery Check','Tire Replacement','Engine Diagnostic','AC Service & Repair','Car Wash & Cleaning'),id")->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('AutoCare homepage could not load services: ' . $exception->getMessage());
    $services = $defaultServices;
    $databaseUnavailable = true;
}
$icons = ['bi-gear-wide-connected','bi-droplet','bi-disc','bi-battery-half','bi-circle','bi-cpu','bi-snow','bi-stars'];
$title = 'Care for every mile ahead';
require dirname(__DIR__) . '/app/includes/header.php';
?>
<section class="hero-home">
  <div class="container hero-content">
    <div class="eyebrow mb-4">Your trusted local service centre</div>
    <h1>Care for every mile <span>ahead.</span></h1>
    <p>Expert vehicle servicing, clear pricing and convenient appointments&#8212;all at our service centre.</p>
    <div class="hero-actions">
      <a class="btn btn-primary btn-lg" href="<?= e(url(current_user() ? 'customer/book.php' : 'register.php')) ?>">Book a service <i class="bi bi-arrow-right ms-2"></i></a>
      <a class="btn btn-outline-light btn-lg" href="#services">Explore services</a>
    </div>
  </div>
</section>
<section class="home-services" id="services">
  <div class="container">
    <div class="eyebrow">Straightforward vehicle care</div>
    <h2>Our services</h2>
    <p class="section-intro">Choose the service your vehicle needs. All appointments take place at our service centre.</p>
    <?php if (!empty($databaseUnavailable)): ?><div class="alert alert-warning">Showing the standard service list. Booking and admin updates require the MySQL database.</div><?php endif; ?>
    <div class="row g-4 service-grid">
      <?php foreach ($services as $index => $service): ?>
        <div class="col-md-6"><article class="service-card"><div class="service-icon"><i class="bi <?= e($icons[$index % count($icons)]) ?>"></i></div><h3><?= e($service['name']) ?></h3><p><?= e($service['description']) ?></p></article></div>
      <?php endforeach; ?>
      <?php if (!$services && empty($databaseUnavailable)): ?><div class="col-12"><p>Service details will be available soon. Please contact the garage.</p></div><?php endif; ?>
    </div>
  </div>
</section>
<section class="home-standard">
  <div class="container">
    <div class="eyebrow">The AutoCare Pro standard</div>
    <h2>Reliable service, without the guesswork.</h2>
    <div class="standard-list">
      <div class="standard-item"><i class="bi bi-check-circle-fill"></i><div><strong>Clear service pricing</strong><p>Know the listed price before you book.</p></div></div>
      <div class="standard-item"><i class="bi bi-calendar-check-fill"></i><div><strong>Appointments that work for you</strong><p>Choose an appointment date for your vehicle.</p></div></div>
      <div class="standard-item"><i class="bi bi-geo-alt-fill"></i><div><strong>Service at our garage</strong><p>Bring your vehicle to our service centre for its appointment.</p></div></div>
    </div>
    <div class="ready-card"><div class="service-icon"><i class="bi bi-car-front-fill"></i></div><h3>Ready to book?</h3><p>Create an account to add your vehicles and request a service appointment.</p><a class="btn btn-primary" href="<?= e(url(current_user() ? 'customer/book.php' : 'register.php')) ?>"><?= current_user() ? 'Book a service' : 'Get started' ?></a></div>
  </div>
</section>
<section class="home-faq" id="faq">
  <div class="container">
    <div class="eyebrow">Helpful information</div>
    <h2>Frequently asked questions</h2>
    <p class="section-intro">A few quick answers before you visit or book.</p>
    <div class="accordion faq-accordion" id="autocareFaq">
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-services" aria-expanded="false" aria-controls="faq-services">What vehicle services are available?</button></h3><div id="faq-services" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">We offer General Service, Oil Change, Brake Service, Battery Check, Tire Replacement, Engine Diagnostic, AC Service &amp; Repair, and Car Wash &amp; Cleaning.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-booking" aria-expanded="false" aria-controls="faq-booking">How do I book an appointment?</button></h3><div id="faq-booking" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">Create an account, add your vehicle, then choose a service and appointment date and describe the issue.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-hours" aria-expanded="false" aria-controls="faq-hours">What are the appointment timings?</button></h3><div id="faq-hours" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">The garage is open Monday to Saturday, 9:00 AM–6:00 PM. The garage will confirm your requested appointment.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-location" aria-expanded="false" aria-controls="faq-location">Where is the service centre?</button></h3><div id="faq-location" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">Fortune Township, 49/2, Jessore Rd, Kazipara, East, Barasat, Kolkata, West Bengal 700125. All services take place at the garage; home service is not offered.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-payment" aria-expanded="false" aria-controls="faq-payment">How can I pay for a service?</button></h3><div id="faq-payment" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">Payment is by cash at the service centre. Online payment is not offered.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-cancel" aria-expanded="false" aria-controls="faq-cancel">How do I request an appointment cancellation?</button></h3><div id="faq-cancel" class="accordion-collapse collapse" data-bs-parent="#autocareFaq"><div class="accordion-body">Please contact the garage by phone at <a href="tel:<?= e(preg_replace('/[^0-9+]/','',GARAGE_PHONE)) ?>"><?= e(GARAGE_PHONE) ?></a> or email at <a href="mailto:<?= e(GARAGE_EMAIL) ?>"><?= e(GARAGE_EMAIL) ?></a> to request a cancellation.</div></div></div>
    </div>
  </div>
</section>
<section class="home-contact" id="contact">
  <div class="contact-card">
    <div class="eyebrow">Visit the garage</div>
    <h2>We&rsquo;ll see you at the service centre.</h2>
    <p class="contact-lead">Please bring your vehicle to our garage for all booked services. We do not offer home service.</p>
    <div class="contact-detail contact-detail-address"><i class="bi bi-geo-alt"></i><div><strong><?= e(GARAGE_NAME) ?></strong><p><a href="<?= e(GARAGE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer"><?= e(GARAGE_ADDRESS) ?></a></p></div></div>
    <div class="contact-detail"><i class="bi bi-telephone"></i><a href="tel:<?= e(preg_replace('/[^0-9+]/','',GARAGE_PHONE)) ?>"><?= e(GARAGE_PHONE) ?></a></div>
    <div class="contact-detail"><i class="bi bi-envelope"></i><a href="mailto:<?= e(GARAGE_EMAIL) ?>"><?= e(GARAGE_EMAIL) ?></a></div>
    <div class="contact-detail"><i class="bi bi-clock"></i><span>Mon&ndash;Sat &middot; 9:00 AM&ndash;6:00 PM</span></div>
    <a class="btn btn-outline-primary directions-btn" href="<?= e(GARAGE_MAPS_URL) ?>" target="_blank" rel="noopener">Get directions <i class="bi bi-box-arrow-up-right ms-2"></i></a>
  </div>
</section>
<?php require dirname(__DIR__) . '/app/includes/footer.php'; ?>
