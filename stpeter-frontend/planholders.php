<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_staff_page();

$rows = $pdo->query('
    SELECT p.id, p.last_name, p.first_name, p.middle_name, p.birthday, p.mobile_number, p.email, p.created_at,
           b.barangay AS barangay_name, c.city AS city_name,
           (SELECT COUNT(*) FROM beneficiaries x WHERE x.planholder_id = p.id) AS ben_count,
           (SELECT COALESCE(SUM(a.quantity), 0) FROM carts a WHERE a.planholder_id = p.id) AS plan_count
    FROM planholders p
    JOIN cities c    ON p.city_id = c.id
    JOIN barangays b ON p.barangay_id = b.id
    ORDER BY p.last_name, p.first_name
')->fetchAll();

$cities = [];
foreach ($rows as $r) {
    $cities[$r['city_name']] = true;
}
ksort($cities);

$pageTitle = 'Planholders';
$activeNav = 'planholders';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Staff</div>
    <h1>Planholders</h1>
    <p class="lead" style="max-width:70ch;">Everyone who has registered. Search the list, open a planholder to see their full details, or edit their information.</p>
  </div>
</header>

<section class="section">
  <div class="container">

    <div class="row g-3 align-items-end mb-3">
      <div class="col-md-6">
        <label for="phSearch" class="form-label">Search</label>
        <input type="search" id="phSearch" class="form-control" placeholder="Name, mobile, email, barangay or city…">
      </div>
      <div class="col-md-4">
        <label for="phCity" class="form-label">City / Municipality</label>
        <select id="phCity" class="form-select">
          <option value="">All cities</option>
          <?php foreach (array_keys($cities) as $cn): ?>
            <option value="<?= h(strtolower($cn)) ?>"><?= h($cn) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 text-md-end">
        <div id="phCount" class="fw-semibold" aria-live="polite"></div>
      </div>
    </div>

    <div class="auth-card p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 data-table" id="phTable">
          <thead>
            <tr>
              <th>Name</th><th>Age</th><th>Mobile</th><th>Email</th><th>Address</th>
              <th class="text-center">Beneficiaries</th><th class="text-center">Plans</th><th>Registered</th><th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r):
                $full = trim($r['last_name'] . ', ' . $r['first_name'] . ' ' . $r['middle_name']);
                $search = strtolower($full . ' ' . $r['mobile_number'] . ' ' . $r['email'] . ' ' . $r['barangay_name'] . ' ' . $r['city_name']);
            ?>
              <tr data-search="<?= h($search) ?>" data-city="<?= h(strtolower($r['city_name'])) ?>">
                <td><strong><?= h($full) ?></strong></td>
                <td><?= calc_age($r['birthday']) ?></td>
                <td><?= h($r['mobile_number']) ?></td>
                <td><?= h($r['email']) ?></td>
                <td><?= h($r['barangay_name']) ?>, <?= h($r['city_name']) ?></td>
                <td class="text-center"><?= (int)$r['ben_count'] ?></td>
                <td class="text-center"><?= (int)$r['plan_count'] ?></td>
                <td><?= h(date('M j, Y', strtotime($r['created_at']))) ?></td>
                <td class="text-nowrap">
                  <a class="btn btn-outline-green btn-sm" href="planholder_view.php?id=<?= (int)$r['id'] ?>">View</a>
                  <a class="btn btn-gold btn-sm" href="planholder_edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="phEmpty" class="p-4 text-center d-none"></div>
    </div>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var $rows = $('#phTable tbody tr'), total = $rows.length;
  function apply() {
    var q = $.trim($('#phSearch').val()).toLowerCase(), city = $('#phCity').val(), shown = 0;
    $rows.each(function () {
      var $r = $(this);
      var ok = (q === '' || String($r.data('search')).indexOf(q) !== -1) && (city === '' || $r.data('city') === city);
      $r.toggle(ok);
      if (ok) shown++;
    });
    $('#phCount').text('Showing ' + shown + ' of ' + total);
    $('#phEmpty')
      .text(total === 0 ? 'No one has registered yet.' : 'No planholders match your search.')
      .toggleClass('d-none', shown !== 0);
  }
  $('#phSearch').on('input', apply);
  $('#phCity').on('change', apply);
  apply();
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
