<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!empty($_SESSION['staff_id'])) { header('Location: planholders.php'); exit; }
$pageTitle = 'Contact';
$activeNav = 'contact';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">We're listening</div>
    <h1>Get in touch</h1>
    <p class="lead" style="max-width:60ch;">Questions, feedback, or just want to say hello to us? We'd like that.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-5">
        <div class="mb-4">
          <div class="eyebrow-gold mb-1" style="font-size:.95rem; font-style:normal; font-weight:700; letter-spacing:.3px;">EMAIL</div>
          <p>clarksonlimuco29@gmail.com</p>
        </div>
        <div class="mb-4">
          <div class="eyebrow-gold mb-1" style="font-size:.95rem; font-style:normal; font-weight:700; letter-spacing:.3px;">RESPONSE TIME</div>
          <p>We read every message and usually reply within two business days.</p>
        </div>
        <div>
          <div class="eyebrow-gold mb-1" style="font-size:.95rem; font-style:normal; font-weight:700; letter-spacing:.3px;">PREFER TO LOOK AROUND FIRST?</div>
          <a href="services.php" class="btn-link-gold">See what Clarkson does &rarr;</a>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="auth-card">
          <div class="form-msg" id="contactMsg"></div>
          <form id="contactForm" novalidate>
            <div class="mb-3">
              <label for="coName" class="form-label">Your name</label>
              <input type="text" class="form-control" id="coName" autocomplete="name">
            </div>
            <div class="mb-3">
              <label for="coEmail" class="form-label">Your email</label>
              <input type="email" class="form-control" id="coEmail" autocomplete="email">
            </div>
            <div class="mb-4">
              <label for="coMessage" class="form-label">Message</label>
              <textarea class="form-control" id="coMessage" rows="4"></textarea>
            </div>
            <button type="submit" class="btn btn-gold w-100">Send message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  // The "Inquire" buttons on the Services page link here with ?topic=...
  var topic = new URLSearchParams(window.location.search).get('topic');
  if (topic) { $('#coMessage').val("I'm interested in learning more about: " + topic + "."); }
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
