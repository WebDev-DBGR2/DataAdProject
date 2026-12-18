<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_staff_page();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM planholders WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    header('Location: planholders.php');
    exit;
}

$provinces = $pdo->query('SELECT id, province FROM provinces ORDER BY province')->fetchAll();
$cs = $pdo->prepare('SELECT id, city FROM cities WHERE province_id = ? ORDER BY city');
$cs->execute([$p['province_id']]);
$cities = $cs->fetchAll();
$bs = $pdo->prepare('SELECT id, barangay FROM barangays WHERE city_id = ? ORDER BY barangay');
$bs->execute([$p['city_id']]);
$barangays = $bs->fetchAll();

$fullName = trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name']);

$pageTitle = 'Edit ' . $fullName;
$activeNav = 'planholders';
include __DIR__ . '/includes/header.php';

function sel($a, $b) { return (string)$a === (string)$b ? 'selected' : ''; }
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Staff</div>
    <h1>Edit planholder</h1>
    <p class="lead mb-0"><?= h($fullName) ?></p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="auth-card">
          <div class="form-msg" id="editMsg" role="status" aria-live="polite"></div>

          <form id="editForm" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

            <h2 class="h4 mb-3">Full name</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-4"><label for="eLast" class="form-label">Last name</label>
                <input type="text" class="form-control" id="eLast" name="last_name" value="<?= h($p['last_name']) ?>" required></div>
              <div class="col-md-4"><label for="eFirst" class="form-label">First name</label>
                <input type="text" class="form-control" id="eFirst" name="first_name" value="<?= h($p['first_name']) ?>" required></div>
              <div class="col-md-4"><label for="eMid" class="form-label">Middle name</label>
                <input type="text" class="form-control" id="eMid" name="middle_name" value="<?= h($p['middle_name']) ?>"></div>
            </div>

            <h2 class="h4 mb-3">Residential address</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-6"><label for="eHouse" class="form-label">House No. &amp; Street</label>
                <input type="text" class="form-control" id="eHouse" name="house_street" value="<?= h($p['house_street']) ?>" required></div>
              <div class="col-md-6"><label for="eZip" class="form-label">Zip code</label>
                <input type="text" class="form-control" id="eZip" name="zip_code" value="<?= h($p['zip_code']) ?>" required></div>
              <div class="col-md-4"><label for="eProv" class="form-label">Province</label>
                <select class="form-select" id="eProv" name="province_id" required>
                  <?php foreach ($provinces as $x): ?><option value="<?= (int)$x['id'] ?>" <?= sel($x['id'], $p['province_id']) ?>><?= h($x['province']) ?></option><?php endforeach; ?>
                </select></div>
              <div class="col-md-4"><label for="eCity" class="form-label">City / Municipality</label>
                <select class="form-select" id="eCity" name="city_id" required>
                  <?php foreach ($cities as $x): ?><option value="<?= (int)$x['id'] ?>" <?= sel($x['id'], $p['city_id']) ?>><?= h($x['city']) ?></option><?php endforeach; ?>
                </select></div>
              <div class="col-md-4"><label for="eBrgy" class="form-label">Barangay</label>
                <select class="form-select" id="eBrgy" name="barangay_id" required>
                  <?php foreach ($barangays as $x): ?><option value="<?= (int)$x['id'] ?>" <?= sel($x['id'], $p['barangay_id']) ?>><?= h($x['barangay']) ?></option><?php endforeach; ?>
                </select></div>
            </div>

            <h2 class="h4 mb-3">Personal information</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-6"><label for="eBday" class="form-label">Birthday</label>
                <input type="date" class="form-control" id="eBday" name="birthday" value="<?= h($p['birthday']) ?>" max="<?= date('Y-m-d') ?>" required></div>
              <div class="col-md-6"><label for="ePlace" class="form-label">Birthplace</label>
                <input type="text" class="form-control" id="ePlace" name="birthplace" value="<?= h($p['birthplace']) ?>" required></div>
              <div class="col-md-6"><label for="eSex" class="form-label">Sex</label>
                <select class="form-select" id="eSex" name="sex" required>
                  <?php foreach (['Male', 'Female'] as $x): ?><option <?= sel($x, $p['sex']) ?>><?= $x ?></option><?php endforeach; ?>
                </select></div>
              <div class="col-md-6"><label for="eCivil" class="form-label">Civil status</label>
                <select class="form-select" id="eCivil" name="civil_status" required>
                  <?php foreach (['Single', 'Married', 'Widowed', 'Separated', 'Divorced'] as $x): ?><option <?= sel($x, $p['civil_status']) ?>><?= $x ?></option><?php endforeach; ?>
                </select></div>
            </div>

            <h2 class="h4 mb-3">Government identification</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-6"><label for="eSss" class="form-label">SSS number</label>
                <input type="text" class="form-control" id="eSss" name="sss_number" value="<?= h($p['sss_number']) ?>"></div>
              <div class="col-md-6"><label for="eSssPhoto" class="form-label">Replace SSS ID photo</label>
                <input type="file" class="form-control" id="eSssPhoto" name="sss_photo" accept="image/png,image/jpeg,image/webp"></div>
              <div class="col-md-6"><label for="eTin" class="form-label">TIN number</label>
                <input type="text" class="form-control" id="eTin" name="tin_number" value="<?= h($p['tin_number']) ?>"></div>
              <div class="col-md-6"><label for="eTinPhoto" class="form-label">Replace TIN ID photo</label>
                <input type="file" class="form-control" id="eTinPhoto" name="tin_photo" accept="image/png,image/jpeg,image/webp"></div>
              <div class="col-12"><div class="form-text">Leave a photo field empty to keep the current photo.</div></div>
            </div>

            <h2 class="h4 mb-3">Contact information</h2>
            <div class="row g-3 mb-4">
              <div class="col-md-6"><label for="eMobile" class="form-label">Mobile number</label>
                <input type="tel" class="form-control" id="eMobile" name="mobile_number" value="<?= h($p['mobile_number']) ?>" required></div>
              <div class="col-md-6"><label for="eEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="eEmail" name="email" value="<?= h($p['email']) ?>" required></div>
            </div>
            <p class="form-text mb-4">Beneficiaries and the planholder's password can't be changed from here.</p>

            <div class="d-flex flex-wrap gap-3">
              <button type="submit" class="btn btn-gold btn-lg">Save changes</button>
              <a href="planholder_view.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-green btn-lg">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = '<script>var PH_ID = ' . (int)$p['id'] . ';</script>' . <<<'JS'
<script>
$(function () {
  function esc(s) { return $('<div>').text(s).html(); }
  var $prov = $('#eProv'), $city = $('#eCity'), $brgy = $('#eBrgy');

  $prov.on('change', function () {
    $.getJSON('get_cities.php', { province_id: $(this).val() }, function (list) {
      var o = ''; list.forEach(function (c) { o += '<option value="' + c.id + '">' + esc(c.city) + '</option>'; });
      $city.html(o).trigger('change');
    });
  });
  $city.on('change', function () {
    $.getJSON('get_barangays.php', { city_id: $(this).val() }, function (list) {
      var o = ''; list.forEach(function (b) { o += '<option value="' + b.id + '">' + esc(b.barangay) + '</option>'; });
      $brgy.html(o);
    });
  });

  $('#editForm').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#editMsg');
    $.ajax({ url: 'planholder_update.php', type: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json' })
      .done(function (res) {
        $msg.removeClass('error success').addClass((res.status === 'success' ? 'success' : 'error') + ' show').text(res.message);
        $('html, body').animate({ scrollTop: 0 }, 200);
        if (res.status === 'success') { setTimeout(function () { window.location.href = 'planholder_view.php?id=' + PH_ID; }, 900); }
      })
      .fail(function (xhr) {
        $msg.removeClass('success').addClass('error show').text((xhr.responseJSON && xhr.responseJSON.message) || 'Server error! Check XAMPP/MySQL is running.');
      });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
