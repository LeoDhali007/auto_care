<?php $title = $title ?? APP_NAME; $isHome = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php' && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/customer/'); $isAdminPage = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/'); $isAdminLogin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/login.php'); $isCustomerVehiclesPage = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/customer/vehicles.php'); $isCustomerDashboardPage = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/customer/index.php'); $isCustomerHeadingPage = $isCustomerVehiclesPage || $isCustomerDashboardPage; $isAuthPage = in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['login.php', 'register.php'], true) || $isAdminLogin; ?>
<?php $flashMessage = take_flash(); ?>
<?php $flashIsError = $flashMessage !== null && preg_match('/\b(error|failed|invalid|unable|could not|problem)\b/i', $flashMessage) === 1; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> | <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&amp;family=Oswald:wght@500;600;700&amp;family=Inter:wght@400;500&amp;display=swap" rel="stylesheet"><link href="<?= e(url('assets/css/style.css' . ($isCustomerHeadingPage || $flashMessage ? '?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/css/style.css') : ''))) ?>" rel="stylesheet"></head><body class="<?= $isHome ? 'home-page' : '' ?><?= $isAuthPage ? ' auth-page' : '' ?><?= $isAdminLogin ? ' admin-login-page' : '' ?><?= $isAdminPage ? ' admin-page' : '' ?><?= $isCustomerVehiclesPage ? ' customer-vehicles-page' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-dark site-nav" aria-label="Main navigation">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e(url('index.php')) ?>"><i class="bi bi-gear-wide-connected brand-mark me-2" aria-hidden="true"></i><span>AutoCare <span class="brand-accent">Pro</span></span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <div class="navbar-nav ms-auto align-items-lg-center">
        <a class="nav-link" href="<?= e(url('index.php')) ?>">Home</a>
        <a class="nav-link" href="<?= e(url('index.php#services')) ?>">Services</a>
        <a class="nav-link" href="<?= e(url('index.php#contact')) ?>">Location &amp; Contact</a>
        <?php if (current_user()): ?>
          <a class="nav-link" href="<?= e(url(current_user()['role'] === 'admin' ? 'admin/index.php' : 'customer/index.php')) ?>">Dashboard</a>
          <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-logout-form"><?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Log out</button></form>
        <?php else: ?>
          <a class="nav-link nav-login-link" href="<?= e(url('login.php')) ?>">Log in</a>
          <a class="btn btn-sm btn-primary nav-account-button" href="<?= e(url('register.php')) ?>">Create account</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="<?= $isAuthPage ? 'auth-main' : '' ?><?= $isAdminPage ? ' admin-main' : '' ?><?= $isCustomerVehiclesPage ? ' customer-vehicles-main' : '' ?>"><?php if ($flashMessage): ?><div class="site-notification <?= $flashIsError ? 'site-notification-error' : 'site-notification-success' ?>" role="status" aria-live="polite"><span class="site-notification-message"><?= e($flashMessage) ?></span><button class="site-notification-close" type="button" aria-label="Close notification">&times;</button></div><script>(function(){var toast=document.querySelector('.site-notification');if(!toast)return;var timer;function dismiss(){if(toast.classList.contains('is-closing'))return;toast.classList.add('is-closing');window.setTimeout(function(){toast.remove();},350);}toast.querySelector('.site-notification-close').addEventListener('click',function(){window.clearTimeout(timer);dismiss();});timer=window.setTimeout(dismiss,5500);}());</script><?php endif; ?>
