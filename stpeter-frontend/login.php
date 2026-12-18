<?php
session_start();
if (!empty($_SESSION['planholder_id']) || !empty($_SESSION['staff_id'])) {
    header('Location: profile.php');
    exit;
}
$pageTitle = 'Log in';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Good to see you</div>
    <h1>Welcome back</h1>
    <p class="lead" style="max-width:60ch;">Access your profile. Planholders can update their address or ID photos; staff can manage plans and planholders.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row g-5 justify-content-between">
      <div class="col-lg-5">
        <h2 class="h3">Picking up where you left off</h2>
        <p>Your information is saved to your account, so it'll be exactly as you left it.</p>
        <div class="label-card mt-4">
          <div class="card-name">Bernadeth Limuco</div>
          <div class="card-tagline">Sales Agent 2, looking for a new planholder</div>
          <p class="card-bio mb-0">Come find me at the Mcdonald's Canlalay Biñan on Saturdays — I'm the one of the best SA2 in St. Peter Biñan Branch.</p>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="auth-card">
          <div class="form-msg" id="loginMsg" role="status" aria-live="polite"></div>
          <form id="loginForm">
            <div class="mb-3">
              <label for="liEmail" class="form-label">Email</label>
              <input type="email" class="form-control" id="liEmail" name="email" autocomplete="email" required>
            </div>
            <div class="mb-4">
              <label for="liPassword" class="form-label">Password</label>
              <input type="password" class="form-control" id="liPassword" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-gold w-100">Log in</button>
          </form>
          <div class="text-center mt-3">
            New to Clarkson? <a href="signup.php" class="btn-link-gold">Register as a planholder</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  $('#loginForm').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#loginMsg');
    $.ajax({
      url: 'login_process.php',
      type: 'POST',
      data: $(this).serialize(),
      dataType: 'json',
      success: function (response) {
        $msg.removeClass('error success').addClass(response.status === 'success' ? 'success show' : 'error show').text(response.message);
        if (response.status === 'success') {
          setTimeout(function () { window.location.href = 'profile.php'; }, 500);
        }
      },
      error: function () {
        $msg.removeClass('error success').addClass('error show').text('Server error! Check XAMPP/MySQL is running.');
      }
    });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
