<?php
/**
 * Shared page header (navigation, and the cart panel for planholders/visitors).
 * Set these BEFORE including this file:
 *   $pageTitle  - text for the browser tab           (default "Clarkson")
 *   $activeNav  - home | services | about | contact | planholders | staff
 *   $bodyClass  - CSS class on <body>                (default "senior-friendly")
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../helpers.php';

$isStaff   = !empty($_SESSION['staff_id']);
$isAdmin   = $isStaff && ($_SESSION['staff_role'] ?? '') === 'Admin';
$loggedIn  = !empty($_SESSION['planholder_id']);          // a planholder (not staff)
$userName  = $isStaff ? ($_SESSION['staff_name'] ?? '') : ($_SESSION['planholder_name'] ?? '');
$firstName = $userName !== '' ? explode(' ', trim($userName))[0] : '';
$pageTitle = $pageTitle ?? 'Clarkson';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? 'senior-friendly';

$navLinks = [
    'home'     => ['home.php', 'Home'],
    'services' => ['services.php', 'Services'],
    'about'    => ['about.php', 'About'],
];
if ($isStaff) {
    $navLinks['planholders'] = ['planholders.php', 'Planholders'];
    if ($isAdmin) {
        $navLinks['staff'] = ['staff.php', 'Staff'];
        $navLinks['roles'] = ['roles.php', 'Roles'];
    }
} else {
    $navLinks['contact'] = ['contact.php', 'Contact'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?> — Clarkson</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
</head>
<body class="<?= h($bodyClass) ?>">

<nav class="navbar navbar-expand-lg navbar-clarkson">
  <div class="container">
    <a class="navbar-brand" href="<?= ($loggedIn || $isStaff) ? 'profile.php' : 'home.php' ?>"><span class="crest">C</span> Clarkson</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php foreach ($navLinks as $key => [$href, $label]): ?>
          <li class="nav-item"><a class="nav-link <?= $activeNav === $key ? 'active' : '' ?>" href="<?= $href ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-auth-area">
        <?php if ($isStaff): ?>
          <a href="profile.php" class="greet">Hi, <?= h($firstName) ?> <span class="role-badge"><?= h($_SESSION['staff_role'] ?? '') ?></span></a>
          <a href="logout.php" class="btn btn-outline-cream btn-sm">Log out</a>
        <?php elseif ($loggedIn): ?>
          <a href="profile.php" class="greet">Hi, <?= h($firstName) ?></a>
          <a href="logout.php" class="btn btn-outline-cream btn-sm">Log out</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-cream btn-sm">Log in</a>
          <a href="signup.php" class="btn btn-gold btn-sm">Register</a>
        <?php endif; ?>
        <?php if (!$isStaff): ?>
          <button class="nav-icon-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" title="Your cart" aria-label="Open your cart">
            <i class="bi bi-basket3"></i>
            <span class="cart-badge" id="cartCount">0</span>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php if (!$isStaff): ?>
<!-- ============ CART PANEL (driven by includes/cart_script.php) ============ -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartTitle">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title lead-serif" id="cartTitle">Your cart</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <div id="cartItems" class="flex-grow-1"></div>
    <div id="cartEmpty" class="text-center py-5">
      <i class="bi bi-basket3 fs-1"></i>
      <p class="mt-2 mb-3">Your cart is empty.</p>
      <a href="services.php" class="btn btn-gold">Browse plans</a>
    </div>
    <div id="cartFooter" class="border-top pt-3 mt-3">
      <div class="d-flex justify-content-between mb-1">
        <span class="fw-semibold">Total monthly payment</span>
        <span class="fw-semibold" id="cartTotal">₱0</span>
      </div>
      <p class="cart-note mb-3">Each plan is paid monthly over its chosen term.</p>
      <div class="form-msg" id="checkoutMsg" role="status" aria-live="polite"></div>
      <button type="button" class="btn btn-gold w-100" id="checkoutBtn">Reserve &amp; Checkout</button>
    </div>
  </div>
</div>
<?php endif; ?>
