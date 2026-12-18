<?php
session_start();
if (!empty($_SESSION['staff_id'])) { require __DIR__ . '/staff_profile.php'; exit; }
if (empty($_SESSION['planholder_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$stmt = $pdo->prepare('
    SELECT p.*, pr.province AS province_name, c.city AS city_name, b.barangay AS barangay_name
    FROM planholders p
    JOIN provinces pr ON p.province_id = pr.id
    JOIN cities c     ON p.city_id = c.id
    JOIN barangays b  ON p.barangay_id = b.id
    WHERE p.id = ?
');
$stmt->execute([$_SESSION['planholder_id']]);
$p = $stmt->fetch();

if (!$p) {
    // Session points at a row that no longer exists.
    session_destroy();
    header('Location: login.php');
    exit;
}

$provinces = $pdo->query('SELECT id, province FROM provinces ORDER BY province')->fetchAll();

$benStmt = $pdo->prepare('
    SELECT b.*, pr.province AS province_name, c.city AS city_name, br.barangay AS barangay_name
    FROM beneficiaries b
    JOIN provinces pr ON b.province_id = pr.id
    JOIN cities c     ON b.city_id = c.id
    JOIN barangays br ON b.barangay_id = br.id
    WHERE b.planholder_id = ?
    ORDER BY b.id
');
$benStmt->execute([$p['id']]);
$beneficiaries = $benStmt->fetchAll();
$benCount = count($beneficiaries);
$canAdd = $benCount < MAX_BENEFICIARIES;

$appStmt = $pdo->prepare('
    SELECT a.*, pl.name AS plan_name, pl.material
    FROM carts a
    JOIN plans pl ON a.plan_id = pl.id
    WHERE a.planholder_id = ?
    ORDER BY a.created_at DESC, a.id DESC
');
$appStmt->execute([$p['id']]);
$applications = $appStmt->fetchAll();

$age = calc_age($p['birthday']);

$pageTitle = 'Your profile';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Your account</div>
    <h1>Your profile</h1>
    <p class="lead" style="max-width:62ch;">Your name, personal information and address are fixed once registered. If your address changes, please ask your sales agent to update it. You can manage your beneficiaries and ID photos below.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row g-5">

      <!-- Read-only summary -->
      <div class="col-lg-5">
        <div class="label-card mb-4">
          <div class="card-name"><?= h(trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name'])) ?></div>
          <div class="card-tagline">Planholder since <?= h(date('M Y', strtotime($p['created_at']))) ?></div>
          <p class="card-bio mb-0">
            <?= h($age) ?> years old &middot; born <?= h(date('F j, Y', strtotime($p['birthday']))) ?><br>
            <?= h($p['birthplace']) ?><br>
            <?= h($p['sex']) ?> &middot; <?= h($p['civil_status']) ?><br>
            <?= h($p['house_street']) ?>, <?= h($p['barangay_name']) ?>,<br>
            <?= h($p['city_name']) ?>, <?= h($p['province_name']) ?> <?= h($p['zip_code']) ?>
          </p>
        </div>

        <h2 class="h6 text-uppercase detail-heading">Contact</h2>
        <p class="mb-1"><?= h($p['mobile_number']) ?></p>
        <p class="mb-4"><?= h($p['email']) ?></p>

        <h2 class="h6 text-uppercase detail-heading">Government ID</h2>
        <div class="row g-3">
          <div class="col-6">
            <div class="form-text mb-1">SSS: <?= $p['sss_number'] ? h($p['sss_number']) : 'Not provided' ?></div>
            <?php if ($p['sss_photo']): ?>
              <img src="uploads/ids/<?= h($p['sss_photo']) ?>" alt="SSS ID" class="img-fluid rounded border">
            <?php else: ?><div class="small">No photo uploaded</div><?php endif; ?>
          </div>
          <div class="col-6">
            <div class="form-text mb-1">TIN: <?= $p['tin_number'] ? h($p['tin_number']) : 'Not provided' ?></div>
            <?php if ($p['tin_photo']): ?>
              <img src="uploads/ids/<?= h($p['tin_photo']) ?>" alt="TIN ID" class="img-fluid rounded border">
            <?php else: ?><div class="small">No photo uploaded</div><?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Editable: ID photos -->
      <div class="col-lg-7">
        <div class="auth-card">
          <div class="form-msg" id="photoMsg" role="status" aria-live="polite"></div>
          <form id="photoForm" enctype="multipart/form-data">
            <h2 class="h4 mb-3">Replace your ID photos</h2>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label for="pfSssPhoto" class="form-label">New SSS ID photo</label>
                <input type="file" class="form-control" id="pfSssPhoto" name="sss_photo" accept="image/png,image/jpeg,image/webp">
              </div>
              <div class="col-md-6">
                <label for="pfTinPhoto" class="form-label">New TIN ID photo</label>
                <input type="file" class="form-control" id="pfTinPhoto" name="tin_photo" accept="image/png,image/jpeg,image/webp">
              </div>
              <div class="col-12">
                <div class="form-text">JPG, PNG or WEBP, 5MB max. Choose only the photo you want to replace.</div>
              </div>
            </div>
            <button type="submit" class="btn btn-gold">Save photos</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Beneficiaries -->
    <div class="mt-5">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <h2 class="h3 mb-1">Your beneficiaries</h2>
          <p class="mb-0">You have <?= $benCount ?> of <?= MAX_BENEFICIARIES ?>. You must keep at least 1.</p>
        </div>
        <button type="button" class="btn btn-gold" id="addBenBtn" <?= $canAdd ? '' : 'disabled' ?>><i class="bi bi-plus-lg me-1"></i> Add beneficiary</button>
      </div>
      <?php if (!$canAdd): ?>
        <p class="form-text mb-3">You have reached the limit of <?= MAX_BENEFICIARIES ?>. To add someone else, delete or edit one of the beneficiaries below.</p>
      <?php endif; ?>
      <div class="form-msg" id="benPageMsg" role="status" aria-live="polite"></div>

      <?php if (!$beneficiaries): ?>
        <div class="ben-empty"><p class="mb-3">You don't have a beneficiary yet. Please add one.</p></div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($beneficiaries as $b):
              $payload = [
                  'id' => (int)$b['id'], 'last' => $b['last_name'], 'first' => $b['first_name'], 'mid' => $b['middle_name'],
                  'rel' => $b['relationship'], 'age' => (int)$b['age'], 'tel' => $b['contact_number'],
                  'house' => $b['house_street'], 'zip' => $b['zip_code'],
                  'prov' => (int)$b['province_id'], 'city' => (int)$b['city_id'], 'brgy' => (int)$b['barangay_id'],
              ];
              $name = trim($b['first_name'] . ' ' . $b['middle_name'] . ' ' . $b['last_name']);
          ?>
            <div class="col-md-6 col-lg-4">
              <div class="ben-card">
                <div class="card-name"><?= h($name) ?></div>
                <div class="card-tagline"><?= h($b['relationship']) ?> &middot; <?= (int)$b['age'] ?> years old</div>
                <p class="mb-0">
                  <?= h($b['house_street']) ?>, <?= h($b['barangay_name']) ?>,<br>
                  <?= h($b['city_name']) ?>, <?= h($b['province_name']) ?> <?= h($b['zip_code']) ?>
                  <?= $b['contact_number'] ? '<br>' . h($b['contact_number']) : '' ?>
                </p>
                <div class="ben-actions">
                  <button type="button" class="btn btn-outline-green edit-ben-btn" data-ben="<?= h(json_encode($payload)) ?>"><i class="bi bi-pencil me-1"></i> Edit</button>
                  <button type="button" class="btn btn-outline-danger delete-ben-btn" data-id="<?= (int)$b['id'] ?>" data-name="<?= h($name) ?>" <?= $benCount <= 1 ? 'disabled title="You must keep at least 1 beneficiary"' : '' ?>><i class="bi bi-trash me-1"></i> Delete</button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if ($benCount <= 1): ?>
          <p class="form-text mt-3">Delete is turned off because you must keep at least 1 beneficiary. Add another one first if you want to remove this person.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- Plan applications -->
    <div class="mt-5">
      <h2 class="h3 mb-3">Your plan applications</h2>
      <?php if (!$applications): ?>
        <div class="auth-card">
          <p class="mb-3">You haven't reserved a plan yet.</p>
          <a href="services.php" class="btn btn-gold">Browse plans</a>
        </div>
      <?php else: ?>
        <div class="auth-card p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr><th>Plan</th><th>Term</th><th>Qty</th><th>Monthly payment</th><th>Status</th><th>Date</th></tr>
              </thead>
              <tbody>
                <?php foreach ($applications as $a): ?>
                  <tr>
                    <td><strong><?= h($a['plan_name']) ?></strong><br><span class="small"><?= h($a['material']) ?></span></td>
                    <td><?= (int)$a['term_years'] ?> years</td>
                    <td><?= (int)$a['quantity'] ?></td>
                    <td><?= peso($a['monthly_amount'] * $a['quantity']) ?></td>
                    <td><span class="status-pill <?= h(strtolower($a['status'])) ?>"><?= h($a['status']) ?></span></td>
                    <td><?= h(date('M j, Y', strtotime($a['created_at']))) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ Add / Edit beneficiary ============ -->
<div class="modal fade" id="benModal" tabindex="-1" aria-labelledby="benModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form id="benForm" autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title h4" id="benModalTitle">Add beneficiary</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-msg" id="benMsg" role="alert"></div>
          <input type="hidden" name="id" id="bId" value="">
          <div class="row g-3">
            <div class="col-md-4"><label for="bLast" class="form-label">Last name</label>
              <input type="text" class="form-control" id="bLast" name="last_name" required></div>
            <div class="col-md-4"><label for="bFirst" class="form-label">First name</label>
              <input type="text" class="form-control" id="bFirst" name="first_name" required></div>
            <div class="col-md-4"><label for="bMid" class="form-label">Middle name</label>
              <input type="text" class="form-control" id="bMid" name="middle_name"></div>
            <div class="col-md-4"><label for="bRel" class="form-label">Relationship to you</label>
              <select class="form-select" id="bRel" name="relationship" required>
                <option value="" selected disabled>Select…</option>
                <option>Spouse</option><option>Child</option><option>Parent</option><option>Sibling</option><option>Other</option>
              </select></div>
            <div class="col-md-4"><label for="bAge" class="form-label">Age</label>
              <input type="number" class="form-control" id="bAge" name="age" min="0" max="120" inputmode="numeric" required></div>
            <div class="col-md-4"><label for="bTel" class="form-label">Contact number <span class="fw-normal">(optional)</span></label>
              <input type="tel" class="form-control" id="bTel" name="contact_number"></div>
          </div>

          <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" value="1" id="bSame" name="same_address">
            <label class="form-check-label" for="bSame">Lives at the same address as me</label>
          </div>

          <div class="address-fields" id="bAddress">
            <div class="row g-3">
              <div class="col-md-6"><label for="bHouse" class="form-label">House No. &amp; Street</label>
                <input type="text" class="form-control" id="bHouse" name="house_street" data-req="1" required></div>
              <div class="col-md-6"><label for="bZip" class="form-label">Zip code</label>
                <input type="text" class="form-control" id="bZip" name="zip_code" inputmode="numeric" data-req="1" required></div>
              <div class="col-md-4"><label for="bProv" class="form-label">Province</label>
                <select class="form-select" id="bProv" name="province_id" data-req="1" required>
                  <option value="" selected disabled>Select province…</option>
                  <?php foreach ($provinces as $prov): ?><option value="<?= (int)$prov['id'] ?>"><?= h($prov['province']) ?></option><?php endforeach; ?>
                </select></div>
              <div class="col-md-4"><label for="bCity" class="form-label">City / Municipality</label>
                <select class="form-select" id="bCity" name="city_id" data-req="1" required disabled><option value="">Select province first</option></select></div>
              <div class="col-md-4"><label for="bBrgy" class="form-label">Barangay</label>
                <select class="form-select" id="bBrgy" name="barangay_id" data-req="1" required disabled><option value="">Select city first</option></select></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gold" id="benSaveBtn">Save beneficiary</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ============ Delete beneficiary ============ -->
<div class="modal fade" id="benDeleteModal" tabindex="-1" aria-labelledby="benDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h4" id="benDeleteTitle">Delete this beneficiary?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">You are about to delete <strong id="delBenName"></strong>. This can't be undone.</p>
        <div class="form-msg mt-3" id="delBenMsg" role="alert"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Keep</button>
        <button type="button" class="btn btn-danger" id="confirmDelBenBtn">Yes, delete</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  function esc(s) { return $('<div>').text(s).html(); }
  function showMsg($el, type, text) { $el.removeClass('error success').addClass(type + ' show').text(text); }

  var benModal = new bootstrap.Modal(document.getElementById('benModal'));
  var delModal = new bootstrap.Modal(document.getElementById('benDeleteModal'));
  var deleteId = null;

  /* ---------- ID photos ---------- */
  $('#photoForm').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#photoMsg');
    $.ajax({ url: 'update_profile.php', type: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json' })
      .done(function (res) {
        showMsg($msg, res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 900); }
      })
      .fail(function (xhr) {
        showMsg($msg, 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error! Check XAMPP/MySQL is running.');
      });
  });

  /* ---------- Address dropdowns inside the beneficiary pop-up ---------- */
  var $prov = $('#bProv'), $city = $('#bCity'), $brgy = $('#bBrgy');

  function loadCities(provinceId, selectedCity, done) {
    $brgy.prop('disabled', true).html('<option value="">Select city first</option>');
    if (!provinceId) { $city.prop('disabled', true).html('<option value="">Select province first</option>'); return; }
    $city.prop('disabled', true).html('<option value="">Loading…</option>');
    $.getJSON('get_cities.php', { province_id: provinceId }, function (list) {
      var o = '<option value="" disabled' + (selectedCity ? '' : ' selected') + '>Select city…</option>';
      list.forEach(function (c) { o += '<option value="' + c.id + '">' + esc(c.city) + '</option>'; });
      $city.html(o).prop('disabled', false);
      if (selectedCity) { $city.val(selectedCity); }
      if (done) { done(); }
    });
  }
  function loadBarangays(cityId, selectedBrgy) {
    if (!cityId) { $brgy.prop('disabled', true).html('<option value="">Select city first</option>'); return; }
    $brgy.prop('disabled', true).html('<option value="">Loading…</option>');
    $.getJSON('get_barangays.php', { city_id: cityId }, function (list) {
      var o = '<option value="" disabled' + (selectedBrgy ? '' : ' selected') + '>Select barangay…</option>';
      list.forEach(function (b) { o += '<option value="' + b.id + '">' + esc(b.barangay) + '</option>'; });
      $brgy.html(o).prop('disabled', false);
      if (selectedBrgy) { $brgy.val(selectedBrgy); }
    });
  }
  $prov.on('change', function () { loadCities($(this).val(), null); });
  $city.on('change', function () { loadBarangays($(this).val(), null); });

  // "Same address as me": hide the address boxes and stop requiring them.
  function toggleSame() {
    var same = $('#bSame').is(':checked');
    $('#bAddress').toggle(!same).find('[data-req]').prop('required', !same);
  }
  $('#bSame').on('change', toggleSame);

  function resetForm() {
    $('#benForm')[0].reset();
    $('#bId').val('');
    $('#benMsg').removeClass('error success show').empty();
    $city.prop('disabled', true).html('<option value="">Select province first</option>');
    $brgy.prop('disabled', true).html('<option value="">Select city first</option>');
    toggleSame();
  }

  /* ---------- Add ---------- */
  $('#addBenBtn').on('click', function () {
    resetForm();
    $('#benModalTitle').text('Add beneficiary');
    if ($prov.find('option[value]:not([value=""])').length === 1) {       // only one province: pick it
      var only = $prov.find('option[value]:not([value=""])').first().val();
      $prov.val(only);
      loadCities(only, null);
    }
    benModal.show();
  });

  /* ---------- Edit ---------- */
  $(document).on('click', '.edit-ben-btn', function () {
    var b = $(this).data('ben');
    resetForm();
    $('#benModalTitle').text('Edit beneficiary');
    $('#bId').val(b.id);
    $('#bLast').val(b.last); $('#bFirst').val(b.first); $('#bMid').val(b.mid);
    $('#bRel').val(b.rel); $('#bAge').val(b.age); $('#bTel').val(b.tel);
    $('#bHouse').val(b.house); $('#bZip').val(b.zip);
    $prov.val(b.prov);
    loadCities(b.prov, b.city, function () { loadBarangays(b.city, b.brgy); });
    benModal.show();
  });

  $('#benForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#benSaveBtn').prop('disabled', true).text('Saving…');
    $.ajax({ url: 'beneficiary_save.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
      .done(function (res) {
        showMsg($('#benMsg'), res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 700); }
      })
      .fail(function (xhr) {
        showMsg($('#benMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
      })
      .always(function () { $btn.prop('disabled', false).text('Save beneficiary'); });
  });

  /* ---------- Delete ---------- */
  $(document).on('click', '.delete-ben-btn', function () {
    deleteId = $(this).data('id');
    $('#delBenName').text($(this).data('name'));
    $('#delBenMsg').removeClass('error success show').empty();
    delModal.show();
  });
  $('#confirmDelBenBtn').on('click', function () {
    var $btn = $(this).prop('disabled', true);
    $.ajax({ url: 'beneficiary_delete.php', type: 'POST', data: { id: deleteId }, dataType: 'json' })
      .done(function (res) {
        showMsg($('#delBenMsg'), res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 800); }
      })
      .fail(function (xhr) {
        showMsg($('#delBenMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
      })
      .always(function () { $btn.prop('disabled', false); });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
