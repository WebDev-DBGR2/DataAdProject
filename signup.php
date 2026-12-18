<?php
session_start();
if (!empty($_SESSION['planholder_id']) || !empty($_SESSION['staff_id'])) {
    header('Location: profile.php');
    exit;
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$provinces = $pdo->query('SELECT id, province FROM provinces ORDER BY province')->fetchAll();

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Join Clarkson</div>
    <h1>Register as a planholder</h1>
    <p class="lead" style="max-width:62ch;">Fill in your details below. Your residential address and government ID photos can be updated any time from your profile after you register.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="auth-card">
          <div class="form-msg" id="signupMsg"></div>

          <form id="registerForm" enctype="multipart/form-data">

            <h2 class="h4 mb-3">1. Full name</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-4">
                <label for="suLastName" class="form-label">Last name</label>
                <input type="text" class="form-control" id="suLastName" name="last_name" required>
              </div>
              <div class="col-md-4">
                <label for="suFirstName" class="form-label">First name</label>
                <input type="text" class="form-control" id="suFirstName" name="first_name" required>
              </div>
              <div class="col-md-4">
                <label for="suMiddleName" class="form-label">Middle name</label>
                <input type="text" class="form-control" id="suMiddleName" name="middle_name">
              </div>
            </div>

            <h2 class="h4 mb-3">2. Residential address</h2>
            <div class="row g-3 mb-5 address-group" id="holderAddress">
              <div class="col-md-6">
                <label for="suHouseStreet" class="form-label">House No. &amp; Street</label>
                <input type="text" class="form-control js-house" id="suHouseStreet" name="house_street" required>
              </div>
              <div class="col-md-6">
                <label for="suZipcode" class="form-label">Zip code</label>
                <input type="text" class="form-control js-zip" id="suZipcode" name="zip_code" inputmode="numeric" required>
              </div>
              <div class="col-md-4">
                <label for="suProvince" class="form-label">Province</label>
                <select class="form-select js-province" id="suProvince" name="province_id" required>
                  <option value="" selected disabled>Select province…</option>
                  <?php foreach ($provinces as $prov): ?>
                    <option value="<?= (int)$prov['id'] ?>"><?= h($prov['province']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label for="suCity" class="form-label">City / Municipality</label>
                <select class="form-select js-city" id="suCity" name="city_id" required disabled>
                  <option value="" selected>Select province first</option>
                </select>
              </div>
              <div class="col-md-4">
                <label for="suBarangay" class="form-label">Barangay</label>
                <select class="form-select js-barangay" id="suBarangay" name="barangay_id" required disabled>
                  <option value="" selected>Select city first</option>
                </select>
              </div>
            </div>

            <h2 class="h4 mb-3">3. Personal information</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-4">
                <label for="suBirthday" class="form-label">Birthday</label>
                <input type="date" class="form-control" id="suBirthday" name="birthday" required>
              </div>
              <div class="col-md-2">
                <label for="suAge" class="form-label">Age</label>
                <input type="text" class="form-control age-readonly" id="suAge" readonly tabindex="-1" aria-describedby="ageHelp" placeholder="—">
              </div>
              <div class="col-md-6">
                <label for="suBirthplace" class="form-label">Birthplace</label>
                <input type="text" class="form-control" id="suBirthplace" name="birthplace" required>
              </div>
              <div class="col-12"><div class="form-text" id="ageHelp">Your age is filled in automatically from your birthday.</div></div>
              <div class="col-md-6">
                <label for="suSex" class="form-label">Sex</label>
                <select class="form-select" id="suSex" name="sex" required>
                  <option value="" selected disabled>Select…</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </div>
              <div class="col-md-6">
                <label for="suCivilStatus" class="form-label">Civil status</label>
                <select class="form-select" id="suCivilStatus" name="civil_status" required>
                  <option value="" selected disabled>Select…</option>
                  <option value="Single">Single</option>
                  <option value="Married">Married</option>
                  <option value="Widowed">Widowed</option>
                  <option value="Separated">Separated</option>
                  <option value="Divorced">Divorced</option>
                </select>
              </div>
            </div>

            <h2 class="h4 mb-2">4. Beneficiaries</h2>
            <p class="form-text mb-3">Add at least one beneficiary, and up to <?= MAX_BENEFICIARIES ?>. For each one we need their name, age, relationship to you, and complete address. You can change your beneficiaries later from your profile.</p>
            <div id="beneficiaryList"></div>
            <button type="button" class="btn btn-outline-green mb-5" id="addBeneficiaryBtn">+ Add another beneficiary</button>

            <h2 class="h4 mb-3">5. Government identification</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-6">
                <label for="suSssNumber" class="form-label">SSS number</label>
                <input type="text" class="form-control" id="suSssNumber" name="sss_number" placeholder="e.g. 00-0000000-0">
              </div>
              <div class="col-md-6">
                <label for="suSssPhoto" class="form-label">SSS ID photo</label>
                <input type="file" class="form-control" id="suSssPhoto" name="sss_photo" accept="image/png,image/jpeg,image/webp">
              </div>
              <div class="col-md-6">
                <label for="suTinNumber" class="form-label">TIN number</label>
                <input type="text" class="form-control" id="suTinNumber" name="tin_number" placeholder="e.g. 000-000-000-000">
              </div>
              <div class="col-md-6">
                <label for="suTinPhoto" class="form-label">TIN ID photo</label>
                <input type="file" class="form-control" id="suTinPhoto" name="tin_photo" accept="image/png,image/jpeg,image/webp">
              </div>
              <div class="col-12">
                <div class="form-text">JPG, PNG, or WEBP, 5MB max per photo. You can add or replace these later from your profile.</div>
              </div>
            </div>

            <h2 class="h4 mb-3">6. Contact information</h2>
            <div class="row g-3 mb-5">
              <div class="col-md-6">
                <label for="suMobile" class="form-label">Mobile number</label>
                <input type="tel" class="form-control" id="suMobile" name="mobile_number" placeholder="09XXXXXXXXX" required>
              </div>
              <div class="col-md-6">
                <label for="suEmail" class="form-label">Email</label>
                <input type="email" class="form-control" id="suEmail" name="email" autocomplete="email" required>
              </div>
              <div class="col-md-6">
                <label for="suPassword" class="form-label">Password</label>
                <input type="password" class="form-control" id="suPassword" name="password" autocomplete="new-password" required minlength="8">
                <div class="form-text">At least 8 characters.</div>
              </div>
              <div class="col-md-6">
                <label for="suConfirmPassword" class="form-label">Confirm password</label>
                <input type="password" class="form-control" id="suConfirmPassword" name="confirm_password" autocomplete="new-password" required minlength="8">
                <span id="match-ok" class="password-match">&#9989; Passwords match</span>
                <span id="match-no" class="password-mismatch">&#10060; Passwords do NOT match</span>
              </div>
            </div>

            <button type="submit" class="btn btn-gold btn-lg w-100">Register</button>
            <div id="message" class="mt-3" role="status" aria-live="polite"></div>
          </form>

          <div class="text-center mt-4">
            Already registered? <a href="login.php" class="btn-link-gold">Log in</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
$extraScripts = '<script>var PROVINCES = ' . json_encode($provinces, JSON_UNESCAPED_UNICODE) . '; var MAX_BEN = ' . (int)MAX_BENEFICIARIES . ';</script>' . <<<'JS'
<script>
$(function () {

  function esc(s) { return $('<div>').text(s).html(); }

  /* ------------------------------------------------------------------
     Address dropdowns (province -> city -> barangay).
     Works for the planholder's address and for every beneficiary,
     because each set lives inside an element with class "address-group".
     ------------------------------------------------------------------ */
  function loadCities($group, provinceId) {
    var $city = $group.find('.js-city'), $brgy = $group.find('.js-barangay');
    $brgy.prop('disabled', true).html('<option value="">Select city first</option>');
    if (!provinceId) { $city.prop('disabled', true).html('<option value="">Select province first</option>'); return; }
    $city.prop('disabled', true).html('<option value="">Loading…</option>');
    $.getJSON('get_cities.php', { province_id: provinceId }, function (cities) {
      var opts = '<option value="" selected disabled>Select city…</option>';
      cities.forEach(function (c) { opts += '<option value="' + c.id + '">' + esc(c.city) + '</option>'; });
      $city.html(opts).prop('disabled', false);
    });
  }
  function loadBarangays($group, cityId) {
    var $brgy = $group.find('.js-barangay');
    if (!cityId) { $brgy.prop('disabled', true).html('<option value="">Select city first</option>'); return; }
    $brgy.prop('disabled', true).html('<option value="">Loading…</option>');
    $.getJSON('get_barangays.php', { city_id: cityId }, function (list) {
      var opts = '<option value="" selected disabled>Select barangay…</option>';
      list.forEach(function (b) { opts += '<option value="' + b.id + '">' + esc(b.barangay) + '</option>'; });
      $brgy.html(opts).prop('disabled', false);
    });
  }
  $(document).on('change', '.js-province', function () { loadCities($(this).closest('.address-group'), $(this).val()); });
  $(document).on('change', '.js-city', function () { loadBarangays($(this).closest('.address-group'), $(this).val()); });

  // Only one province in the list? Pick it for the person.
  function autoPickProvince($group) {
    if (PROVINCES.length === 1) {
      $group.find('.js-province').val(PROVINCES[0].id);
      loadCities($group, PROVINCES[0].id);
    }
  }
  autoPickProvince($('#holderAddress'));

  /* ------------------------------------------------------------------
     Planholder age (worked out from the birthday)
     ------------------------------------------------------------------ */
  var today = new Date();
  $('#suBirthday').attr('max', today.toISOString().slice(0, 10));
  $('#suBirthday').on('input change', function () {
    var v = $(this).val();
    if (!v) { $('#suAge').val(''); return; }
    var b = new Date(v + 'T00:00:00'), age = today.getFullYear() - b.getFullYear();
    var m = today.getMonth() - b.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < b.getDate())) age--;
    $('#suAge').val(age >= 0 ? age + ' years old' : '');
  });

  /* ------------------------------------------------------------------
     Beneficiaries (add / remove). Fields are named
     beneficiaries[0][last_name], beneficiaries[1][last_name] ...
     ------------------------------------------------------------------ */
  var nextIndex = 0;

  function provinceOptionsHtml() {
    var o = '<option value="" selected disabled>Select province…</option>';
    PROVINCES.forEach(function (p) { o += '<option value="' + p.id + '">' + esc(p.province) + '</option>'; });
    return o;
  }

  function rowHtml(i) {
    var n = 'beneficiaries[' + i + ']';
    return '' +
    '<div class="beneficiary-row" data-index="' + i + '">' +
      '<h3 class="ben-title mb-3"></h3>' +
      '<div class="row g-3">' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'last">Last name</label>' +
          '<input type="text" class="form-control" id="b' + i + 'last" name="' + n + '[last_name]" required></div>' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'first">First name</label>' +
          '<input type="text" class="form-control" id="b' + i + 'first" name="' + n + '[first_name]" required></div>' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'mid">Middle name</label>' +
          '<input type="text" class="form-control" id="b' + i + 'mid" name="' + n + '[middle_name]"></div>' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'rel">Relationship to you</label>' +
          '<select class="form-select" id="b' + i + 'rel" name="' + n + '[relationship]" required>' +
            '<option value="" selected disabled>Select…</option>' +
            '<option>Spouse</option><option>Child</option><option>Parent</option><option>Sibling</option><option>Other</option>' +
          '</select></div>' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'age">Age</label>' +
          '<input type="number" class="form-control" id="b' + i + 'age" name="' + n + '[age]" min="0" max="120" inputmode="numeric" required></div>' +
        '<div class="col-md-4"><label class="form-label" for="b' + i + 'tel">Contact number <span class="fw-normal">(optional)</span></label>' +
          '<input type="tel" class="form-control" id="b' + i + 'tel" name="' + n + '[contact_number]"></div>' +
      '</div>' +

      '<div class="form-check mt-4">' +
        '<input class="form-check-input js-same" type="checkbox" value="1" id="b' + i + 'same" name="' + n + '[same_address]">' +
        '<label class="form-check-label" for="b' + i + 'same">Lives at the same address as me (the planholder)</label>' +
      '</div>' +

      '<div class="address-fields address-group">' +
        '<div class="row g-3">' +
          '<div class="col-md-6"><label class="form-label" for="b' + i + 'house">House No. &amp; Street</label>' +
            '<input type="text" class="form-control" id="b' + i + 'house" name="' + n + '[house_street]" data-req="1" required></div>' +
          '<div class="col-md-6"><label class="form-label" for="b' + i + 'zip">Zip code</label>' +
            '<input type="text" class="form-control" id="b' + i + 'zip" name="' + n + '[zip_code]" inputmode="numeric" data-req="1" required></div>' +
          '<div class="col-md-4"><label class="form-label" for="b' + i + 'prov">Province</label>' +
            '<select class="form-select js-province" id="b' + i + 'prov" name="' + n + '[province_id]" data-req="1" required>' + provinceOptionsHtml() + '</select></div>' +
          '<div class="col-md-4"><label class="form-label" for="b' + i + 'city">City / Municipality</label>' +
            '<select class="form-select js-city" id="b' + i + 'city" name="' + n + '[city_id]" data-req="1" required disabled><option value="">Select province first</option></select></div>' +
          '<div class="col-md-4"><label class="form-label" for="b' + i + 'brgy">Barangay</label>' +
            '<select class="form-select js-barangay" id="b' + i + 'brgy" name="' + n + '[barangay_id]" data-req="1" required disabled><option value="">Select city first</option></select></div>' +
        '</div>' +
      '</div>' +

      '<button type="button" class="btn btn-link-gold mt-3 remove-beneficiary-btn">Remove this beneficiary</button>' +
    '</div>';
  }

  function refreshRows() {
    var $rows = $('.beneficiary-row');
    $rows.each(function (k) { $(this).find('.ben-title').text('Beneficiary ' + (k + 1)); });
    $rows.find('.remove-beneficiary-btn').toggle($rows.length > 1);
    // At most MAX_BEN beneficiaries.
    $('#addBeneficiaryBtn').prop('disabled', $rows.length >= MAX_BEN)
      .text($rows.length >= MAX_BEN ? 'You have added the maximum (' + MAX_BEN + ')' : '+ Add another beneficiary');
  }

  function addRow() {
    if ($('.beneficiary-row').length >= MAX_BEN) { return; }
    var $row = $(rowHtml(nextIndex++));
    $('#beneficiaryList').append($row);
    autoPickProvince($row.find('.address-fields'));
    refreshRows();
  }

  $('#addBeneficiaryBtn').on('click', addRow);

  $(document).on('click', '.remove-beneficiary-btn', function () {
    $(this).closest('.beneficiary-row').remove();
    refreshRows();
  });

  // "Same address as the planholder": hide the address boxes and stop requiring them.
  $(document).on('change', '.js-same', function () {
    var same = this.checked, $fields = $(this).closest('.beneficiary-row').find('.address-fields');
    $fields.toggle(!same);
    $fields.find('[data-req]').prop('required', !same);
  });

  addRow(); // start with one beneficiary

  /* ------------------------------------------------------------------
     Password check + submit
     ------------------------------------------------------------------ */
  $('#suConfirmPassword, #suPassword').on('input', function () {
    var pass = $('#suPassword').val(), confirm = $('#suConfirmPassword').val();
    if (confirm === '') { $('#match-ok, #match-no').hide(); }
    else if (pass === confirm) { $('#match-ok').show(); $('#match-no').hide(); }
    else { $('#match-ok').hide(); $('#match-no').show(); }
  });

  $('#registerForm').on('submit', function (e) {
    e.preventDefault();

    if ($('#suPassword').val() !== $('#suConfirmPassword').val()) {
      $('#message').removeClass().addClass('error').text('Passwords do not match!').show();
      return;
    }

    $.ajax({
      url: 'create.php',
      type: 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function (response) {
        $('#message').removeClass().addClass(response.status).text(response.message).show();
        if (response.status === 'success') {
          $('#registerForm')[0].reset();
          $('#match-ok, #match-no').hide();
          setTimeout(function () { window.location.href = 'login.php'; }, 1200);
        }
      },
      error: function (xhr) {
        var msg = 'Server error! Check XAMPP/MySQL is running.';
        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
        $('#message').removeClass().addClass('error').text(msg).show();
      }
    });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
