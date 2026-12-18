<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!empty($_SESSION['staff_id'])) { require __DIR__ . '/services_manage.php'; exit; }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$plans = $pdo->query('SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

// Services that are handled by an inquiry rather than an online purchase.
$services = [
    ['name' => 'Funeral & memorial planning',
     'desc' => 'From the first phone call to the final blessing, our counselors help you plan a service that honors your loved one\'s faith and life.',
     'icon' => 'bi-journal-text'],
    ['name' => 'Grief & aftercare',
     'desc' => 'Support groups and one-on-one grief counseling are available to every family we serve.',
     'icon' => 'bi-heart'],
];

$pageTitle = 'Services';
$activeNav = 'services';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">What we offer</div>
    <h1>What Clarkson does</h1>
    <p class="lead" style="max-width:70ch;">Explore the St. Peter memorial life plans available at our Biñan branch. Choose a plan, add it to your cart, and reserve it online. For our other services, send us an inquiry and our agent will follow up.</p>
  </div>
</header>

<section class="section">
  <div class="container">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
      <div role="group" aria-label="Filter by type">
        <button type="button" class="filter-chip active" data-filter="all">All</button>
        <button type="button" class="filter-chip" data-filter="metal">Metal</button>
        <button type="button" class="filter-chip" data-filter="wood">Wood</button>
        <button type="button" class="filter-chip" data-filter="service">Services</button>
      </div>
      <div class="search-box d-flex align-items-center px-3 py-1">
        <i class="bi bi-search me-2"></i>
        <label for="productSearch" class="visually-hidden">Search plans or services</label>
        <input type="text" id="productSearch" class="form-control" placeholder="Search plans or services…">
      </div>
    </div>

    <div class="row g-4" id="productGrid">

      <?php foreach ($plans as $p):
          $img  = plan_image($p['slug']);
          $has7 = $p['monthly_7yr'] !== null;
          $cat  = strtolower($p['material']);          // metal | wood
      ?>
        <div class="col-md-6 col-xl-4 product-item" data-cat="<?= h($cat) ?>" data-name="<?= h(strtolower($p['name'])) ?>">
          <div class="product-card">
            <div class="product-top">
              <?php if ($img): ?>
                <img src="<?= h($img) ?>" alt="<?= h($p['name']) ?> casket">
              <?php else: ?>
                <div class="placeholder-icon" aria-hidden="true"><i class="bi bi-box2-heart"></i></div>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <span class="cat-tag <?= h($cat) ?>"><?= h($p['material']) ?></span>
              <h3><?= h($p['name']) ?></h3>
              <p class="flex-grow-1"><?= h($p['memorial_service']) ?></p>

              <?php if ($has7): ?>
                <label for="term-<?= (int)$p['id'] ?>" class="form-label">Payment term</label>
                <select id="term-<?= (int)$p['id'] ?>" class="form-select term-select mb-3">
                  <option value="5" data-price="<?= h($p['monthly_5yr']) ?>">5 years — <?= peso($p['monthly_5yr']) ?> / month</option>
                  <option value="7" data-price="<?= h($p['monthly_7yr']) ?>">7 years — <?= peso($p['monthly_7yr']) ?> / month</option>
                </select>
              <?php endif; ?>

              <div class="mb-3">
                <span class="price-amount"><?= peso($p['monthly_5yr']) ?></span>
                <span class="price-unit">/ month</span>
                <span class="price-term">for 5 years</span>
              </div>

              <button type="button" class="btn btn-gold w-100 add-cart-btn"
                      data-id="<?= (int)$p['id'] ?>"
                      data-name="<?= h($p['name']) ?>"
                      data-material="<?= h($p['material']) ?>"
                      data-price="<?= h($p['monthly_5yr']) ?>">
                <i class="bi bi-basket3 me-1"></i> Add to cart
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-xl-4 product-item" data-cat="service" data-name="<?= h(strtolower($s['name'])) ?>">
          <div class="product-card">
            <div class="product-top">
              <div class="placeholder-icon" aria-hidden="true"><i class="bi <?= h($s['icon']) ?>"></i></div>
            </div>
            <div class="card-body">
              <span class="cat-tag service">Service</span>
              <h3><?= h($s['name']) ?></h3>
              <p class="flex-grow-1"><?= h($s['desc']) ?></p>
              <a class="btn btn-outline-green w-100" href="contact.php?topic=<?= urlencode($s['name']) ?>">Inquire</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

    </div>

    <div id="noResults" class="text-center py-5 d-none">
      <p>Nothing matches your search just yet. Try a different word, or choose “All”.</p>
    </div>

    <p class="mt-4 mb-0">Prices shown are monthly payments, as listed by St. Peter Life Plan. A 10% discount applies for spot cash payment. Please ask your sales agent for the full inclusions of each plan.</p>

    <?php if (!$loggedIn): ?>
      <div class="mt-5">
        <a href="signup.php" class="btn btn-gold btn-lg">Register as a planholder</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
$(function () {
  var activeFilter = 'all', term = '';

  function apply() {
    var shown = 0;
    $('.product-item').each(function () {
      var $it = $(this);
      var okCat  = activeFilter === 'all' || $it.data('cat') === activeFilter;
      var okTerm = term === '' || String($it.data('name')).indexOf(term) !== -1;
      $it.toggle(okCat && okTerm);
      if (okCat && okTerm) shown++;
    });
    $('#noResults').toggleClass('d-none', shown !== 0);
  }

  $('.filter-chip').on('click', function () {
    $('.filter-chip').removeClass('active');
    $(this).addClass('active');
    activeFilter = $(this).data('filter');
    apply();
  });
  $('#productSearch').on('input', function () {
    term = $.trim($(this).val()).toLowerCase();
    apply();
  });
});
</script>
JS;
include __DIR__ . '/includes/footer.php';
