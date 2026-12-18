<?php
/**
 * Profile page as staff (Admin / SA2) see it. Loaded by profile.php when a
 * staff member is logged in.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_staff_page();

$stmt = $pdo->prepare('SELECT * FROM staffs WHERE id = ?');
$stmt->execute([$_SESSION['staff_id']]);
$s = $stmt->fetch();
if (!$s) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$stats = [
    'planholders' => (int)$pdo->query('SELECT COUNT(*) FROM planholders')->fetchColumn(),
    'pending'     => (int)$pdo->query("SELECT COUNT(*) FROM carts WHERE status = 'Pending'")->fetchColumn(),
    'plans'       => (int)$pdo->query('SELECT COUNT(*) FROM plans WHERE is_active = 1')->fetchColumn(),
];

$pageTitle = 'Your profile';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Your account</div>
    <h1>Your profile</h1>
    <p class="lead" style="max-width:60ch;">Keep your own details up to date and change your password here.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row g-5">

      <div class="col-lg-5">
        <div class="label-card mb-4">
          <div class="card-name"><?= h($s['full_name']) ?></div>
          <div class="card-tagline"><?= h($_SESSION['staff_role'] ?? '') ?> &middot; since <?= h(date('M Y', strtotime($s['created_at']))) ?></div>
          <p class="card-bio mb-0"><?= h($s['email']) ?><?= $s['mobile_number'] ? '<br>' . h($s['mobile_number']) : '' ?></p>
        </div>

        <h2 class="h6 text-uppercase detail-heading">At a glance</h2>
        <div class="row g-3">
          <div class="col-4"><a href="planholders.php" class="stat-tile"><span class="stat-num"><?= $stats['planholders'] ?></span>Planholders</a></div>
          <div class="col-4"><a href="services.php" class="stat-tile"><span class="stat-num"><?= $stats['plans'] ?></span>Plans shown</a></div>
          <div class="col-4"><span class="stat-tile"><span class="stat-num"><?= $stats['pending'] ?></span>Pending applications</span></div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="auth-card">
          <div class="form-msg" id="spMsg" role="status" aria-live="polite"></div>
          <form id="spForm" autocomplete="off">
            <h2 class="h4 mb-3">Your details</h2>
            <div class="row g-3 mb-5">
              <div class="col-12"><label for="spName" class="form-label">Full name</label>
                <input type="text" class="form-control" id="spName" name="full_name" value="<?= h($s['full_name']) ?>" required></div>
              <div class="col-md-6"><label for="spEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="spEmail" name="email" value="<?= h($s['email']) ?>" required></div>
              <div class="col-md-6"><label for="spMobile" class="form-label">Mobile number</label>
                <input type="tel" class="form-control" id="spMobile" name="mobile_number" value="<?= h($s['mobile_number']) ?>"></div>
            </div>

            <h2 class="h4 mb-2">Change password</h2>
            <p class="form-text mb-3">Leave these empty to keep your current password.</p>
            <div class="row g-3 mb-4">
              <div class="col-12"><label for="spCur" class="form-label">Current password</label>
                <input type="password" class="form-control" id="spCur" name="current_password" autocomplete="current-password"></div>
              <div class="col-md-6"><label for="spNew" class="form-label">New password</label>
                <input type="password" class="form-control" id="spNew" name="new_password" minlength="8" autocomplete="new-password"></div>
              <div class="col-md-6"><label for="spNew2" class="form-label">Confirm new password</label>
                <input type="password" class="form-control" id="spNew2" name="confirm_password" minlength="8" autocomplete="new-password"></div>
            </div>

            <button type="submit" class="btn btn-gold">Save changes</button>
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
  $('#spForm').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#spMsg');
    $.ajax({ url: 'staff_profile_update.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
      .done(function (res) {
        $msg.removeClass('error success').addClass((res.status === 'success' ? 'success' : 'error') + ' show').text(res.message);
        $('html, body').animate({ scrollTop: 0 }, 200);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 900); }
      })
      .fail(function (xhr) {
        $msg.removeClass('success').addClass('error show').text((xhr.responseJSON && xhr.responseJSON.message) || 'Server error! Check XAMPP/MySQL is running.');
      });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
