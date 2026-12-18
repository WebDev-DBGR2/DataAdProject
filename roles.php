<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_admin_page();

$roles = $pdo->query('SELECT id, role FROM roles ORDER BY id')->fetchAll();

$logs = $pdo->query(
    'SELECT audit_id, role_id, role, action, updated_at
     FROM logging_roles
     ORDER BY audit_id DESC
     LIMIT 50'
)->fetchAll();

$pageTitle = 'Roles';
$activeNav = 'roles';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Admin only</div>
    <h1>Roles</h1>
    <p class="lead" style="max-width:70ch;">Add, rename or delete roles. Every add, update and delete is recorded in the role log below by the database triggers.</p>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
      <div class="fw-semibold"><?= count($roles) ?> role<?= count($roles) === 1 ? '' : 's' ?></div>
      <button type="button" class="btn btn-gold" id="addRoleBtn"><i class="bi bi-plus-circle me-1"></i> Add role</button>
    </div>

    <div class="form-msg" id="rolePageMsg" role="status" aria-live="polite"></div>

    <div class="auth-card p-0 mb-5">
      <div class="table-responsive">
        <table class="table align-middle mb-0 data-table">
          <thead><tr><th>ID</th><th>Role</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($roles as $r): ?>
              <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><span class="role-badge dark"><?= h($r['role']) ?></span></td>
                <td class="text-nowrap">
                  <button type="button" class="btn btn-outline-green btn-sm edit-role-btn"
                          data-id="<?= (int)$r['id'] ?>" data-role="<?= h($r['role']) ?>">Update</button>
                  <button type="button" class="btn btn-outline-danger btn-sm delete-role-btn"
                          data-id="<?= (int)$r['id'] ?>" data-role="<?= h($r['role']) ?>">Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <h2 class="h4 mb-3">Role log (latest 50)</h2>
    <div class="auth-card p-0">
      <div class="table-responsive">
        <table class="table align-middle mb-0 data-table">
          <thead><tr><th>Log #</th><th>Role ID</th><th>Role</th><th>Action</th><th>When</th></tr></thead>
          <tbody>
            <?php if (!$logs): ?>
              <tr><td colspan="5" class="text-center">No log entries yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td><?= (int)$l['audit_id'] ?></td>
                <td><?= (int)$l['role_id'] ?></td>
                <td><?= h($l['role']) ?></td>
                <td><span class="status-pill <?= in_array($l['action'], ['INSERT', 'UPDATE'], true) ? 'approved' : 'cancelled' ?>"><?= h($l['action']) ?></span></td>
                <td><?= h(date('M j, Y g:i:s A', strtotime($l['updated_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Add / Update role -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="roleForm" autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title h4" id="roleModalTitle">Add role</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-msg" id="roleMsg" role="alert"></div>
          <input type="hidden" name="action" id="roleAction" value="add">
          <input type="hidden" name="id" id="roleId">
          <label for="roleName" class="form-label">Role name</label>
          <input type="text" class="form-control" id="roleName" name="role" maxlength="255" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gold" id="roleSubmit">Add role</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete role -->
<div class="modal fade" id="deleteRoleModal" tabindex="-1" aria-labelledby="deleteRoleTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h4" id="deleteRoleTitle">Delete role</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="form-msg" id="deleteRoleMsg" role="alert"></div>
        <p class="mb-0">Delete the role <strong id="deleteRoleName"></strong>? This cannot be undone.</p>
        <input type="hidden" id="deleteRoleId">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteRole">Delete</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var roleModal = new bootstrap.Modal(document.getElementById('roleModal'));
  function showMsg($el, type, text) { $el.removeClass('error success').addClass(type + ' show').text(text); }

  $('#addRoleBtn').on('click', function () {
    $('#roleForm')[0].reset();
    $('#roleAction').val('add'); $('#roleId').val('');
    $('#roleModalTitle').text('Add role'); $('#roleSubmit').text('Add role');
    $('#roleMsg').removeClass('error success show').empty();
    roleModal.show();
  });

  $(document).on('click', '.edit-role-btn', function () {
    $('#roleForm')[0].reset();
    $('#roleAction').val('update'); $('#roleId').val($(this).data('id'));
    $('#roleName').val($(this).data('role'));
    $('#roleModalTitle').text('Update role'); $('#roleSubmit').text('Save changes');
    $('#roleMsg').removeClass('error success show').empty();
    roleModal.show();
  });

  var deleteModal = new bootstrap.Modal(document.getElementById('deleteRoleModal'));

  $(document).on('click', '.delete-role-btn', function () {
    $('#deleteRoleId').val($(this).data('id'));
    $('#deleteRoleName').text($(this).data('role'));
    $('#deleteRoleMsg').removeClass('error success show').empty();
    deleteModal.show();
  });

  $('#confirmDeleteRole').on('click', function () {
    $.ajax({ url: 'role_save.php', type: 'POST', data: { action: 'delete', id: $('#deleteRoleId').val() }, dataType: 'json' })
      .done(function (res) {
        showMsg($('#deleteRoleMsg'), res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 700); }
      })
      .fail(function (xhr) {
        showMsg($('#deleteRoleMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
      });
  });

  $('#roleForm').on('submit', function (e) {
    e.preventDefault();
    $.ajax({ url: 'role_save.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
      .done(function (res) {
        showMsg($('#roleMsg'), res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { location.reload(); }, 700); }
      })
      .fail(function (xhr) {
        showMsg($('#roleMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
      });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';