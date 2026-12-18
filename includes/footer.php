<?php
/**
 * Shared page footer + scripts.
 * Optional: set $extraScripts (a string of <script>...</script>) before including.
 */
$isStaff = $isStaff ?? !empty($_SESSION['staff_id']);
?>
<footer class="site-footer">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
    <p class="mb-0">&copy; 2026 Clarkson.</p>
    <div class="d-flex gap-4">
      <a href="services.php">Services</a>
      <a href="about.php">About</a>
      <?php if ($isStaff): ?>
        <a href="planholders.php">Planholders</a>
      <?php else: ?>
        <a href="contact.php">Contact</a>
      <?php endif; ?>
    </div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* If a library could not be downloaded (for example, no internet connection), say so
   instead of leaving buttons that silently do nothing. */
if (!window.jQuery || !window.bootstrap) {
  var warn = document.createElement('div');
  warn.className = 'lib-warning';
  warn.setAttribute('role', 'alert');
  warn.textContent = 'Part of this page could not load (jQuery or Bootstrap from the internet). Buttons such as Add to cart will not work until it loads. Please check the internet connection and refresh the page.';
  document.body.insertBefore(warn, document.body.firstChild);
}
</script>
<?php if (!$isStaff): ?>
<?php include __DIR__ . '/cart_script.php'; ?>
<?php endif; ?>
<?= $extraScripts ?? '' ?>
</body>
</html>
