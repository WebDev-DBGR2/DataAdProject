<?php
/**
 * Services page as staff (Admin / SA2) see it: add, edit and delete plans.
 * Loaded by services.php when a staff member is logged in.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_staff_page();

$plans = $pdo->query('SELECT * FROM plans ORDER BY sort_order, id')->fetchAll();

$pageTitle = 'Manage plans';
$activeNav = 'services';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Staff</div>
    <h1>Manage plans</h1>
    <p class="lead" style="max-width:70ch;">Add, edit or delete the memorial life plans shown to planholders on the Services page. Hidden plans are not shown to planholders.</p>
  </div>
</header>

<section class="section">
  <div class="container">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
      <div role="group" aria-label="Filter plans">
        <button type="button" class="filter-chip active" data-filter="all">All</button>
        <button type="button" class="filter-chip" data-filter="metal">Metal</button>
        <button type="button" class="filter-chip" data-filter="wood">Wood</button>
        <button type="button" class="filter-chip" data-filter="hidden">Hidden</button>
      </div>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <div class="search-box d-flex align-items-center px-3 py-1">
          <i class="bi bi-search me-2"></i>
          <label for="productSearch" class="visually-hidden">Search plans</label>
          <input type="text" id="productSearch" class="form-control" placeholder="Search plans…">
        </div>
        <button type="button" class="btn btn-gold" id="addPlanBtn"><i class="bi bi-plus-lg me-1"></i> Add plan</button>
      </div>
    </div>

    <div class="row g-4" id="productGrid">
      <?php foreach ($plans as $p):
          $img = plan_image($p['slug']);
          $cat = strtolower($p['material']);
          $isHidden = !$p['is_active'];
          $payload = [
              'id' => (int)$p['id'], 'name' => $p['name'], 'material' => $p['material'],
              'p5' => $p['monthly_5yr'], 'p7' => $p['monthly_7yr'],
              'desc' => $p['memorial_service'], 'active' => (int)$p['is_active'],
          ];
      ?>
        <div class="col-md-6 col-xl-4 product-item"
             data-cat="<?= h($cat) ?>" data-hidden="<?= $isHidden ? '1' : '0' ?>" data-name="<?= h(strtolower($p['name'])) ?>">
          <div class="product-card <?= $isHidden ? 'is-hidden-plan' : '' ?>">
            <div class="product-top">
              <?php if ($img): ?>
                <img src="<?= h($img) ?>" alt="<?= h($p['name']) ?> casket">
              <?php else: ?>
                <div class="placeholder-icon" aria-hidden="true"><i class="bi bi-box2-heart"></i></div>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <div class="mb-2">
                <span class="cat-tag <?= h($cat) ?>"><?= h($p['material']) ?></span>
                <?php if ($isHidden): ?><span class="cat-tag service">Hidden</span><?php endif; ?>
              </div>
              <h3><?= h($p['name']) ?></h3>
              <p class="flex-grow-1"><?= h($p['memorial_service']) ?></p>
              <div class="mb-3">
                <div><span class="price-amount"><?= peso($p['monthly_5yr']) ?></span> <span class="price-unit">/ month for 5 years</span></div>
                <?php if ($p['monthly_7yr'] !== null): ?>
                  <div><span class="price-amount"><?= peso($p['monthly_7yr']) ?></span> <span class="price-unit">/ month for 7 years</span></div>
                <?php else: ?>
                  <div class="price-unit">No 7-year option</div>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-green flex-fill edit-plan-btn" data-plan="<?= h(json_encode($payload)) ?>"><i class="bi bi-pencil me-1"></i> Edit</button>
                <button type="button" class="btn btn-outline-danger flex-fill delete-plan-btn" data-id="<?= (int)$p['id'] ?>" data-name="<?= h($p['name']) ?>"><i class="bi bi-trash me-1"></i> Delete</button>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$plans): ?>
      <div class="auth-card text-center"><p class="mb-3">There are no plans yet.</p></div>
    <?php endif; ?>

    <div id="noResults" class="text-center py-5 d-none"><p>No plans match your search.</p></div>
  </div>
</section>

<!-- ============ Add / Edit plan ============ -->
<div class="modal fade" id="planModal" tabindex="-1" aria-labelledby="planModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form id="planForm" enctype="multipart/form-data">
        <div class="modal-header">
          <h2 class="modal-title h4" id="planModalTitle">Add plan</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="form-msg" id="planMsg" role="alert"></div>
          <input type="hidden" name="id" id="plId" value="">
          <div class="row g-3">
            <div class="col-md-8">
              <label for="plName" class="form-label">Plan name</label>
              <input type="text" class="form-control" id="plName" name="name" maxlength="100" required>
            </div>
            <div class="col-md-4">
              <label for="plMaterial" class="form-label">Casket material</label>
              <select class="form-select" id="plMaterial" name="material" required>
                <option value="Metal">Metal</option>
                <option value="Wood">Wood</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="plPrice5" class="form-label">Monthly payment — 5 years (₱)</label>
              <input type="number" class="form-control" id="plPrice5" name="monthly_5yr" min="1" step="0.01" inputmode="decimal" required>
            </div>
            <div class="col-md-6">
              <label for="plPrice7" class="form-label">Monthly payment — 7 years (₱) <span class="fw-normal">(optional)</span></label>
              <input type="number" class="form-control" id="plPrice7" name="monthly_7yr" min="1" step="0.01" inputmode="decimal">
              <div class="form-text">Leave empty if there is no 7-year option.</div>
            </div>
            <div class="col-12">
              <label for="plDesc" class="form-label">Short description</label>
              <textarea class="form-control" id="plDesc" name="description" rows="3" maxlength="255" required></textarea>
            </div>
            <div class="col-12">
              <label for="plPicture" class="form-label">Picture <span class="fw-normal">(JPG, PNG or WEBP, 5MB max)</span></label>
              <input type="file" class="form-control" id="plPicture" name="picture" accept="image/png,image/jpeg,image/webp">
              <div class="form-text" id="plPictureHelp">Leave empty to keep the current picture.</div>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="plActive" name="active" value="1" checked>
                <label class="form-check-label" for="plActive">Show this plan on the Services page</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gold" id="planSaveBtn">Save plan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ============ Delete plan ============ -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h4" id="deleteModalTitle">Delete this plan?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">You are about to delete <strong id="delPlanName"></strong>.</p>
        <p class="mb-0">If planholders have already applied for this plan, it will be <strong>hidden</strong> instead of erased, so their records stay complete.</p>
        <div class="form-msg mt-3" id="delMsg" role="alert"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-green" data-bs-dismiss="modal">Keep the plan</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Yes, delete</button>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var planModal = new bootstrap.Modal(document.getElementById('planModal'));
  var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
  var deleteId = null;

  function showMsg($el, type, text) { $el.removeClass('error success').addClass(type + ' show').text(text); }

  /* ---- Search + filters ---- */
  var activeFilter = 'all', term = '';
  function apply() {
    var shown = 0;
    $('.product-item').each(function () {
      var $it = $(this), hidden = String($it.data('hidden')) === '1';
      var okCat = activeFilter === 'all' || (activeFilter === 'hidden' ? hidden : $it.data('cat') === activeFilter);
      var okTerm = term === '' || String($it.data('name')).indexOf(term) !== -1;
      $it.toggle(okCat && okTerm);
      if (okCat && okTerm) shown++;
    });
    $('#noResults').toggleClass('d-none', shown !== 0);
  }
  $('.filter-chip').on('click', function () {
    $('.filter-chip').removeClass('active'); $(this).addClass('active');
    activeFilter = $(this).data('filter'); apply();
  });
  $('#productSearch').on('input', function () { term = $.trim($(this).val()).toLowerCase(); apply(); });

  /* ---- Add ---- */
  $('#addPlanBtn').on('click', function () {
    $('#planForm')[0].reset();
    $('#plId').val('');
    $('#plActive').prop('checked', true);
    $('#planModalTitle').text('Add plan');
    $('#plPictureHelp').text('A picture is optional. You can add one later.');
    $('#planMsg').removeClass('error success show').empty();
    planModal.show();
  });

  /* ---- Edit ---- */
  $(document).on('click', '.edit-plan-btn', function () {
    var p = $(this).data('plan');
    $('#planForm')[0].reset();
    $('#plId').val(p.id);
    $('#plName').val(p.name);
    $('#plMaterial').val(p.material);
    $('#plPrice5').val(p.p5);
    $('#plPrice7').val(p.p7 === null ? '' : p.p7);
    $('#plDesc').val(p.desc);
    $('#plActive').prop('checked', Number(p.active) === 1);
    $('#planModalTitle').text('Edit ' + p.name);
    $('#plPictureHelp').text('Leave empty to keep the current picture.');
    $('#planMsg').removeClass('error success show').empty();
    planModal.show();
  });

  $('#planForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#planSaveBtn').prop('disabled', true).text('Saving…');
    $.ajax({
      url: 'plan_save.php', type: 'POST', data: new FormData(this),
      processData: false, contentType: false, dataType: 'json'
    }).done(function (res) {
      showMsg($('#planMsg'), res.status === 'success' ? 'success' : 'error', res.message);
      if (res.status === 'success') { setTimeout(function () { window.location.reload(); }, 700); }
    }).fail(function (xhr) {
      showMsg($('#planMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
    }).always(function () { $btn.prop('disabled', false).text('Save plan'); });
  });

  /* ---- Delete ---- */
  $(document).on('click', '.delete-plan-btn', function () {
    deleteId = $(this).data('id');
    $('#delPlanName').text($(this).data('name'));
    $('#delMsg').removeClass('error success show').empty();
    deleteModal.show();
  });
  $('#confirmDeleteBtn').on('click', function () {
    var $btn = $(this).prop('disabled', true);
    $.ajax({ url: 'plan_delete.php', type: 'POST', data: { id: deleteId }, dataType: 'json' })
      .done(function (res) {
        showMsg($('#delMsg'), res.status === 'success' ? 'success' : 'error', res.message);
        if (res.status === 'success') { setTimeout(function () { window.location.reload(); }, 1100); }
      })
      .fail(function (xhr) {
        showMsg($('#delMsg'), 'error', (xhr.responseJSON && xhr.responseJSON.message) || 'Server error. Please try again.');
      })
      .always(function () { $btn.prop('disabled', false); });
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
