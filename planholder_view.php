<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_staff_page();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT p.*, pr.province AS province_name, c.city AS city_name, b.barangay AS barangay_name
    FROM planholders p
    JOIN provinces pr ON p.province_id = pr.id
    JOIN cities c     ON p.city_id = c.id
    JOIN barangays b  ON p.barangay_id = b.id
    WHERE p.id = ?
');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    header('Location: planholders.php');
    exit;
}

$benStmt = $pdo->prepare('
    SELECT x.*, pr.province AS province_name, c.city AS city_name, br.barangay AS barangay_name
    FROM beneficiaries x
    JOIN provinces pr ON x.province_id = pr.id
    JOIN cities c     ON x.city_id = c.id
    JOIN barangays br ON x.barangay_id = br.id
    WHERE x.planholder_id = ? ORDER BY x.id
');
$benStmt->execute([$id]);
$beneficiaries = $benStmt->fetchAll();

$appStmt = $pdo->prepare('
    SELECT a.*, pl.name AS plan_name, pl.material
    FROM carts a JOIN plans pl ON a.plan_id = pl.id
    WHERE a.planholder_id = ? ORDER BY a.created_at DESC, a.id DESC
');
$appStmt->execute([$id]);
$applications = $appStmt->fetchAll();

$fullName = trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name']);

$pageTitle = $fullName;
$activeNav = 'planholders';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">Planholder</div>
    <h1><?= h($fullName) ?></h1>
    <p class="lead mb-0"><?= calc_age($p['birthday']) ?> years old &middot; registered <?= h(date('F j, Y', strtotime($p['created_at']))) ?></p>
  </div>
</header>

<section class="section">
  <div class="container">

    <div class="d-flex flex-wrap gap-3 mb-4">
      <a href="planholders.php" class="btn btn-outline-green"><i class="bi bi-arrow-left me-1"></i> Back to the list</a>
      <a href="planholder_edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-gold"><i class="bi bi-pencil me-1"></i> Edit information</a>
    </div>

    <div class="row g-5">
      <div class="col-lg-6">
        <h2 class="h6 text-uppercase detail-heading">Personal information</h2>
        <dl class="detail-list">
          <dt>Full name</dt><dd><?= h($fullName) ?></dd>
          <dt>Birthday</dt><dd><?= h(date('F j, Y', strtotime($p['birthday']))) ?> (<?= calc_age($p['birthday']) ?> years old)</dd>
          <dt>Birthplace</dt><dd><?= h($p['birthplace']) ?></dd>
          <dt>Sex</dt><dd><?= h($p['sex']) ?></dd>
          <dt>Civil status</dt><dd><?= h($p['civil_status']) ?></dd>
        </dl>

        <h2 class="h6 text-uppercase detail-heading">Residential address</h2>
        <p><?= h($p['house_street']) ?>, <?= h($p['barangay_name']) ?>,<br><?= h($p['city_name']) ?>, <?= h($p['province_name']) ?> <?= h($p['zip_code']) ?></p>

        <h2 class="h6 text-uppercase detail-heading">Contact</h2>
        <dl class="detail-list">
          <dt>Mobile</dt><dd><?= h($p['mobile_number']) ?></dd>
          <dt>Email</dt><dd><?= h($p['email']) ?></dd>
        </dl>
      </div>

      <div class="col-lg-6">
        <h2 class="h6 text-uppercase detail-heading">Government ID</h2>
        <div class="row g-3 mb-4">
          <div class="col-sm-6">
            <div class="mb-1"><strong>SSS:</strong> <?= $p['sss_number'] ? h($p['sss_number']) : 'Not provided' ?></div>
            <?php if ($p['sss_photo']): ?>
              <a href="uploads/ids/<?= h($p['sss_photo']) ?>" target="_blank" rel="noopener"><img src="uploads/ids/<?= h($p['sss_photo']) ?>" alt="SSS ID" class="img-fluid rounded border"></a>
            <?php else: ?><div class="small">No photo uploaded</div><?php endif; ?>
          </div>
          <div class="col-sm-6">
            <div class="mb-1"><strong>TIN:</strong> <?= $p['tin_number'] ? h($p['tin_number']) : 'Not provided' ?></div>
            <?php if ($p['tin_photo']): ?>
              <a href="uploads/ids/<?= h($p['tin_photo']) ?>" target="_blank" rel="noopener"><img src="uploads/ids/<?= h($p['tin_photo']) ?>" alt="TIN ID" class="img-fluid rounded border"></a>
            <?php else: ?><div class="small">No photo uploaded</div><?php endif; ?>
          </div>
        </div>

        <h2 class="h6 text-uppercase detail-heading">Beneficiaries</h2>
        <?php if (!$beneficiaries): ?>
          <p>None on file.</p>
        <?php else: foreach ($beneficiaries as $b): ?>
          <div class="label-card mb-3">
            <div class="card-name"><?= h(trim($b['first_name'] . ' ' . $b['middle_name'] . ' ' . $b['last_name'])) ?></div>
            <div class="card-tagline"><?= h($b['relationship']) ?> &middot; <?= (int)$b['age'] ?> years old</div>
            <p class="card-bio mb-0">
              <?= h($b['house_street']) ?>, <?= h($b['barangay_name']) ?>,<br>
              <?= h($b['city_name']) ?>, <?= h($b['province_name']) ?> <?= h($b['zip_code']) ?>
              <?= $b['contact_number'] ? '<br>' . h($b['contact_number']) : '' ?>
            </p>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="mt-5">
      <h2 class="h3 mb-3">Plan applications</h2>
      <?php if (!$applications): ?>
        <div class="auth-card"><p class="mb-0">This planholder hasn't reserved a plan yet.</p></div>
      <?php else: ?>
        <div class="auth-card p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead><tr><th>Plan</th><th>Term</th><th>Qty</th><th>Monthly payment</th><th>Status</th><th>Date</th></tr></thead>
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

<?php include __DIR__ . '/includes/footer.php'; ?>
