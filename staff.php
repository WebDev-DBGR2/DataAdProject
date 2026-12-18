<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_admin_page();

$staff = $pdo->query(
    'SELECT s.id, s.role_id, r.role AS role_name, s.full_name, s.email, s.mobile_number, s.is_active, s.created_at
     FROM staffs s
     JOIN roles r ON r.id = s.role_id
     ORDER BY s.is_active DESC, r.role, s.full_name'
)->fetchAll();

$pageTitle = 'Staff';
$activeNav = 'staff';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Admin only</div>
    <h1>Staff accounts</h1>
    <p class="lead" style="max-width:70ch;">Add Admin and SA2 accounts, set a new password for someone who forgot theirs, or turn an account off. Turned-off accounts can't log in.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
      <div class="fw-semibold"><?= count($staff) ?> staff account<?= count($staff) === 1 ? '' : 's' ?></div>
      <button type="button" class="btn btn-gold" id="addStaffBtn"><i class="bi bi-person-plus me-1"></i> Add staff</button>
    </div>

    <div class="form-msg" id="staffPageMsg" role="status" aria-live="polite"></div>

    <div class="auth-card p-0">
      <div class="table-responsive">
        <table class="table align-middle mb-0 data-table">
          <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Mobile</th><th>Status</th><th>Added</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($staff as $s): $me = (int)$s['id'] === (int)$_SESSION['staff_id']; ?>
              <tr>
                <td><strong><?= h($s['full_name']) ?></strong><?= $me ? ' <span class="small">(you)</span>' : '' ?></td>
                <td><span class="role-badge dark"><?= h($s['role_name']) ?></span></td>
                <td><?= h($s['email']) ?></td>
                <td><?= h($s['mobile_number'] ?: '—') ?></td>
                <td><span class="status-pill <?= $s['is_active'] ? 'approved' : 'cancelled' ?>"><?= $s['is_active'] ? 'Active' : 'Turned off' ?></span></td>
                <td><?= h(date('M j, Y', strtotime($s['created_at']))) ?></td>
                <td class="text-nowrap">
                  <button type="button" class="btn btn-outline-green btn-sm pw-btn" data-id="<?= (int)$s['id'] ?>" data-name="<?= h($s['full_name']) ?>">New password</button>
                  <?php if (!$me): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm toggle-btn" data-id="<?= (int)$s['id'] ?>" data-active="<?= (int)$s['is_active'] ?>">
                      <?= $s['is_active'] ? 'Turn off' : 'Turn on' ?>
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Add staff -->
<div class="modal fade" id="addStaffModal" tabindex="-1" aria-labelledby="addStaffTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <form id="addStaffForm" autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title h4" id="addStaffTitle">Add staff</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-msg" id="addStaffMsg" role="alert"></div>
          <input type="hidden" name="action" value="add">
          <div class="mb-3"><label for="sName" class="form-label">Full name</label>
            <input type="text" class="form-control" id="sName" name="full_name" required></div>
          <div class="mb-3"><label for="sRole" class="form-label">Role</label>
            <select class="form-select" id="sRole" name="role_id"><option value="1">Admin</option><option value="2">SA2</option></select></div>
          <div class="mb-3"><label for="sEmail" class="form-label">Email (used to log in)</label>
            <input type="email" class="form-control" id="sEmail" name="email" required></div>
          <div class="mb-3"><label for="sMobile" class="form-label">Mobile number</label>
            <input type="tel" class="form-control" id="sMobile" name="mobile_number"></div>
          <div class="mb-2"><label for="sPass" class="form-label">Starting password</label>
            <input type="password" class="form-control" id="sPass" name="password" minlength="8" required autocomplete="new-password">
            <div class="form-text">At least 8 characters. Tell the person to change it from their profile after logging in.</div></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gold">Add staff</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- New password -->
<div class="modal fade" id="pwModal" tabindex="-1" aria-labelledby="pwTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="pwForm" autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title h4" id="pwTitle">Set a new password</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-msg" id="pwMsg" role="alert"></div>
          <input type="hidden" name="action" value="password">
          <input type="hidden" name="id" id="pwId">
          <p>New password for <strong id="pwName"></strong>:</p>
          <label for="pwNew" class="form-label">New password</label>
          <input type="password" class="form-control" id="pwNew" name="password" minlength="8" required autocomplete="new-password">
          <div class="form-text">At least 8 characters.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gold">Save password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var addModal = new bootstrap.Modal(document.getElementById('addStaffModal'));
  var pwModal = new bootstrap.Modal(document.getElementById('pwModal'));
  function showMsg($el, type, text) { $el.removeClass('error success').addClass(type + ' show').text(text); }
  function post(data, $msg, done) {
    $.ajax({ url: 'staff_save.php', type: 'POST', data: data, dataType: 'json' })
      .done(function (res) { showMsg($msg, res.status === 'success' ? 'success' : 'error', res.message); if (res.status === 'success') done(); })
      .fail(function (xhr) { showMsg($msg, 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.'); });
  }

  $('#addStaffBtn').on('click', function () {
    $('#addStaffForm')[0].reset(); $('#addStaffMsg').removeClass('error success show').empty(); addModal.show();
  });
  $('#addStaffForm').on('submit', function (e) {
    e.preventDefault();
    post($(this).serialize(), $('#addStaffMsg'), function () { setTimeout(function () { location.reload(); }, 700); });
  });

  $(document).on('click', '.pw-btn', function () {
    $('#pwForm')[0].reset(); $('#pwId').val($(this).data('id')); $('#pwName').text($(this).data('name'));
    $('#pwMsg').removeClass('error success show').empty(); pwModal.show();
  });
  $('#pwForm').on('submit', function (e) {
    e.preventDefault();
    post($(this).serialize(), $('#pwMsg'), function () { setTimeout(function () { pwModal.hide(); showMsg($('#staffPageMsg'), 'success', 'The password was changed.'); }, 700); });
  });

  $(document).on('click', '.toggle-btn', function () {
    var $b = $(this), turnOn = Number($b.data('active')) === 0;
    if (!turnOn && !window.confirm('Turn this account off? They will not be able to log in.')) { return; }
    post({ action: 'toggle', id: $b.data('id') }, $('#staffPageMsg'), function () { setTimeout(function () { location.reload(); }, 600); });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
