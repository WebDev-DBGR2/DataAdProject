<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Plans shown here come from the database, so a price changed on the Services page shows up here too.
$plans = $pdo->query('SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();

// Contract prices and "at-need" prices from the St. Peter Life Plan presentation.
// (Not stored in the database. If St. Peter changes them, edit the numbers here.)
$compare = [
    ['name' => 'St. Anne',       'p5' => 157500, 'p7' => null,  'atneed' => 240000],
    ['name' => 'St. Bernadette', 'p5' => 125000, 'p7' => null,  'atneed' => 190000],
    ['name' => 'St. Claire',     'p5' => 98500,  'p7' => null,  'atneed' => 160000],
    ['name' => 'St. Gregory',    'p5' => 57000,  'p7' => 62000, 'atneed' => 155000],
    ['name' => 'St. George',     'p5' => 53000,  'p7' => 57000, 'atneed' => 110000],
];

// Sales-agent commission per payment received (from the Commission Matrix slide).
$matrix = [
    ['St. Anne',              '945.00', '2,835',  '5,670',    '11,340'],
    ['St. Bernadette',        '750.60', '2,250',  '4,500',    '9,000'],
    ['St. Claire',            '592.20', '1,773',  '3,546',    '7,092'],
    ['St. Gregory (5-year)',  '342.00', '1,026',  '2,052',    '4,104'],
    ['St. Gregory (7-year)',  '266.40', '797.40', '1,594.80', '3,189.60'],
    ['St. George (5-year)',   '318.60', '954',    '1,908',    '3,816'],
    ['St. George (7-year)',   '244.80', '732.60', '1,465.20', '2,932.20'],
];

$pageTitle = 'SA2 Biñan Branch';
$activeNav = 'home';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <div class="eyebrow-gold mb-2">St. Peter Life Plan &middot; Biñan Branch</div>
        <h1>Bawat Pilipino dapat may St. Peter Life Plan.</h1>
        <p class="lead">The right time to get a St. Peter Life Plan is when you don't need it yet.</p>
        <div class="d-flex gap-3 flex-wrap mt-4">
          <a href="services.php" class="btn btn-gold btn-lg"><?= $isStaff ? 'Manage the plans' : 'Browse services' ?></a>
          <?php if ($isStaff): ?>
            <a href="planholders.php" class="btn btn-outline-cream btn-lg">View planholders</a>
          <?php elseif ($loggedIn): ?>
            <a href="profile.php" class="btn btn-outline-cream btn-lg">Your profile</a>
          <?php else: ?>
            <a href="contact.php" class="btn btn-outline-cream btn-lg">Speak with our team</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="logo-card">
          <img src="images/st-peter-logo.png" alt="St. Peter Life Plan and Chapels" width="482" height="97">
          <p class="logo-note">Pre-need life plans, made simple and affordable.</p>
        </div>
      </div>
    </div>
  </div>
</header>

<nav class="page-links" aria-label="On this page">
  <div class="container">
    <a href="#about">About</a>
    <a href="#why">Why a life plan</a>
    <a href="#plans">Our plans</a>
    <a href="#compare">Compare prices</a>
    <a href="#included">What's included</a>
    <a href="#how-to-use">How to use your plan</a>
    <a href="#pay-online">Pay online</a>
    <!-- <a href="#agents">For sales agents</a> -->
    <a href="#contact">Contact</a>
  </div>
</nav>

<!-- ============ About ============ -->
<section class="section" id="about">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <div class="eyebrow-gold mb-1">About our company</div>
        <h2>St. Peter Life Plan, Inc.</h2>
        <p style="max-width:56ch;">St. Peter Life Plan, Inc. (SPLPI) is a pre-need deathcare company. It offers traditional and affordable life plans to all segments of society.</p>
      </div>
      <div class="col-lg-6">
        <ul class="fact-list">
          <li><i class="bi bi-flag-fill"></i><span><strong>Filipino-owned</strong>, founded by Francisco “Tatay” M. Bautista on October 27, 1970.</span></li>
          <li><i class="bi bi-patch-check-fill"></i><span>Registered and licensed with the <strong>Insurance Commission (IC)</strong>, and compliant with all pre-need regulations.</span></li>
          <li><i class="bi bi-geo-alt-fill"></i><span>Services guaranteed by St. Peter Chapels nationwide.</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- ============ Why a life plan ============ -->
<section class="section section-alt" id="why">
  <div class="container">
    <div class="eyebrow-gold mb-1">Why purchase a life plan?</div>
    <h2 class="mb-5">Four good reasons</h2>
    <div class="row g-4">
      <div class="col-md-6 col-xl-3"><div class="reason-card"><div class="reason-num">1</div>
        <h3 class="h5">Prepare for the inevitable</h3>
        <p class="mb-0">We will all leave this world one day. It is only a question of when.</p></div></div>
      <div class="col-md-6 col-xl-3"><div class="reason-card"><div class="reason-num">2</div>
        <h3 class="h5">Spare your family</h3>
        <p class="mb-0">Relieve your family of the burden of making difficult decisions at a difficult time.</p></div></div>
      <div class="col-md-6 col-xl-3"><div class="reason-card"><div class="reason-num">3</div>
        <h3 class="h5">Be caring and responsible</h3>
        <p class="mb-0">Look after your family until your last moments.</p></div></div>
      <div class="col-md-6 col-xl-3"><div class="reason-card"><div class="reason-num">4</div>
        <h3 class="h5">Convenience and comfort</h3>
        <p class="mb-0">Memorial / life plans come with a complete memorial service package.</p></div></div>
    </div>
  </div>
</section>

<!-- ============ Our plans ============ -->
<section class="section" id="plans">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
      <div>
        <div class="eyebrow-gold mb-1">Available at our Biñan branch</div>
        <h2 class="mb-0">Our life plans</h2>
      </div>
      <a href="services.php" class="btn btn-outline-green"><?= $isStaff ? 'Manage the plans' : 'See all details and reserve' ?> &rarr;</a>
    </div>
    <div class="row g-4">
      <?php foreach ($plans as $p):
          $img    = plan_image($p['slug']);
          $perDay = max(1, (int)round($p['monthly_5yr'] / 30));
          $cat    = strtolower($p['material']);
      ?>
        <div class="col-md-6 col-xl-4">
          <div class="product-card">
            <div class="product-top">
              <?php if ($img): ?>
                <img src="<?= h($img) ?>" alt="<?= h($p['name']) ?> casket">
              <?php else: ?>
                <div class="placeholder-icon" aria-hidden="true"><i class="bi bi-box2-heart"></i></div>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <span class="cat-tag <?= h($cat) ?>"><?= h($p['material']) ?> casket</span>
              <h3><?= h($p['name']) ?></h3>
              <p class="flex-grow-1"><?= h($p['description']) ?></p>
              <div class="mb-1"><span class="price-unit">as low as</span> <span class="price-amount">₱<?= $perDay ?></span><span class="price-unit"> / day</span></div>
              <div class="mb-3 price-unit"><?= peso($p['monthly_5yr']) ?> per month for 5 years<?= $p['monthly_7yr'] !== null ? ' &middot; ' . peso($p['monthly_7yr']) . ' per month for 7 years' : '' ?></div>
              <a href="services.php" class="btn btn-gold w-100"><?= $isStaff ? 'Manage on Services' : 'See this plan' ?></a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="mt-4 mb-0 external-note">The per-day figure is the monthly payment divided by 30. A 10% discount is given for spot cash payments. Please refer to the terms and conditions of the Life Plan Agreement.</p>
  </div>
</section>

<!-- ============ Compare ============ -->
<section class="section section-alt" id="compare">
  <div class="container">
    <div class="eyebrow-gold mb-1">Pre-need versus at-need</div>
    <h2 class="mb-4">What is the difference?</h2>

    <div class="row g-4 mb-5">
      <div class="col-lg-6">
        <div class="vs-card">
          <div class="vs-head">Pre-need (with a plan)</div>
          <ul>
            <li><i class="bi bi-check-circle-fill"></i><span>As low as ₱775 monthly</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>5 years to pay (7 years for St. Gregory and St. George)</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>Flexible payment: monthly, quarterly, semi-annual or annual</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>Insurance coverage</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>Cash benefits</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>Transferable</span></li>
            <li><i class="bi bi-check-circle-fill"></i><span>Loan option</span></li>
          </ul>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="vs-card without">
          <div class="vs-head">At-need (without a plan)</div>
          <ul>
            <li><i class="bi bi-x-circle-fill"></i><span>For example ₱110,000, paid all at once</span></li>
            <li><i class="bi bi-x-circle-fill"></i><span>Only 4 days to pay</span></li>
            <li><i class="bi bi-x-circle-fill"></i><span>No insurance coverage</span></li>
            <li><i class="bi bi-x-circle-fill"></i><span>No cash benefits</span></li>
            <li><i class="bi bi-x-circle-fill"></i><span>Not transferable</span></li>
            <li><i class="bi bi-x-circle-fill"></i><span>No loan option</span></li>
          </ul>
        </div>
      </div>
    </div>

    <h3 class="mb-3">How much you save</h3>
    <div class="auth-card p-0">
      <div class="table-responsive">
        <table class="table compare-table align-middle mb-0">
          <thead>
            <tr>
              <th>Plan</th>
              <th>Contract price<br><span class="fw-normal">5-year pay</span></th>
              <th>Contract price<br><span class="fw-normal">7-year pay</span></th>
              <th>Without a plan<br><span class="fw-normal">(at-need)</span></th>
              <th>You save<br><span class="fw-normal">5-year pay</span></th>
              <th>You save<br><span class="fw-normal">7-year pay</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($compare as $c):
                $s5 = $c['atneed'] - $c['p5'];
                $s7 = $c['p7'] !== null ? $c['atneed'] - $c['p7'] : null;
            ?>
              <tr>
                <td><strong><?= h($c['name']) ?></strong></td>
                <td><?= peso($c['p5']) ?></td>
                <td><?= $c['p7'] !== null ? peso($c['p7']) : '<span class="na">Not offered</span>' ?></td>
                <td><?= peso($c['atneed']) ?></td>
                <td class="save"><?= peso($s5) ?></td>
                <td class="save"><?= $s7 !== null ? peso($s7) : '<span class="na">—</span>' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="mt-3 mb-0 external-note">Contract prices as listed by St. Peter Life Plan. The monthly payments are on the <a href="services.php" class="btn-link-gold">Services page</a>. Please refer to the terms and conditions of the Life Plan Agreement.</p>
  </div>
</section>

<!-- ============ What's included ============ -->
<section class="section" id="included">
  <div class="container">
    <div class="eyebrow-gold mb-1">Traditional plans</div>
    <h2 class="mb-2">What every plan includes</h2>
    <p class="mb-5" style="max-width:70ch;">A traditional life plan gives you a <strong>memorial service</strong>, plus <strong>insurance</strong>. It is an anti-inflationary plan that guarantees a memorial service package chosen by you during your lifetime.</p>

    <h3 class="h4 mb-3">Memorial service</h3>
    <div class="row g-4 mb-5">
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-truck"></i><span class="t">Retrieval</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-droplet-half"></i><span class="t">Embalming &amp; funeral cosmetics</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-box2-heart"></i><span class="t">Casket</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-car-front"></i><span class="t">Hearse during interment</span></div></div>
    </div>

    <h3 class="h4 mb-3">Insurance</h3>
    <div class="row g-4 mb-4">
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-cash-coin"></i><span class="t">Cash assistance</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-shield-check"></i><span class="t">Credit life coverage</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-shield-plus"></i><span class="t">Accidental death &amp; dismemberment</span></div></div>
      <div class="col-6 col-lg-3"><div class="include-card"><i class="bi bi-calendar-check"></i><span class="t">Waiver of installment</span></div></div>
    </div>
    <p class="mb-4"><strong>Insurance coverage:</strong> 10 years from the effectivity date, or up to 65 years old, whichever comes first. The 7-year plans also have extended cash assistance.</p>

    <div class="timeline">
      <div class="timeline-label">5-year plan</div>
      <div class="timeline-bar"><span class="tl-pay" style="width:50%">Paying period: years 1 to 5</span><span class="tl-good" style="width:50%">Goodwill period: until year 10</span></div>
    </div>
    <div class="timeline">
      <div class="timeline-label">7-year plan</div>
      <div class="timeline-bar"><span class="tl-pay" style="width:70%">Paying period: years 1 to 7</span><span class="tl-good" style="width:30%">Goodwill: to year 10</span></div>
    </div>
    <p class="external-note mb-5">Your memorial service is for life. Insurance has a 1-month validity period and a 1-year contestability period.</p>

    <h3 class="h4 mb-3">Plan features</h3>
    <div class="row g-4">
      <div class="col-md-6"><ul class="fact-list">
        <li><i class="bi bi-credit-card-2-front"></i><span><strong>Affordable installments.</strong> Pay monthly, quarterly, semi-annually or annually.</span></li>
        <li><i class="bi bi-arrow-left-right"></i><span><strong>Transferable.</strong> You may transfer the plan to another living person.</span></li>
        <li><i class="bi bi-person-check"></i><span><strong>Assignable.</strong> You may assign the plan to a deceased person, provided the balance is paid before the service. Any insurance coverage of the transferor ends automatically.</span></li>
      </ul></div>
      <div class="col-md-6"><ul class="fact-list">
        <li><i class="bi bi-cash-stack"></i><span><strong>Unrendered service.</strong> If the memorial service is not performed, your beneficiary may receive a cash value according to a schedule, or your heirs may keep the plan for the memorial services only.</span></li>
        <li><i class="bi bi-calendar-week"></i><span><strong>Viewing period of 4 days.</strong> In accredited mortuary chapels (if viewing rooms are available) or in your home.</span></li>
      </ul></div>
    </div>
  </div>
</section>

<!-- ============ How to use ============ -->
<section class="section section-alt" id="how-to-use">
  <div class="container">
    <div class="eyebrow-gold mb-1">Service protocol</div>
    <h2 class="mb-4">How to use your plan</h2>
    <div class="row">
      <div class="col-lg-8">
        <ol class="step-list">
          <li><span><strong>Call</strong> your St. Peter Life Plan sales agent, or the St. Peter Chapel nearest you.</span></li>
          <li><span><strong>Give your full name and birthdate</strong> so the plan status can be verified.</span></li>
          <li><span><strong>Tell your agent</strong> the full name of the person who passed away, the place of retrieval, and a contact person and number, so the retrieval can be arranged.</span></li>
        </ol>
      </div>
    </div>
  </div>
</section>

<!-- ============ Pay online ============ -->
<section class="section" id="pay-online">
  <div class="container">
    <div class="eyebrow-gold mb-1">St. Peter eStore</div>
    <h2 class="mb-2">Pay your plan online</h2>
    <p class="mb-4" style="max-width:70ch;">The first pre-need eStore: <strong>online.stpeter.com.ph</strong>. GCash, debit card and credit card payments are accepted, as are payments for traditional plans.</p>
    <a href="https://online.stpeter.com.ph" target="_blank" rel="noopener" class="btn btn-gold btn-lg mb-5">Visit the St. Peter eStore <i class="bi bi-box-arrow-up-right ms-1"></i></a>

    <div class="row g-5">
      <div class="col-lg-7">
        <h3 class="h4 mb-3">8 steps to pay your existing plan</h3>
        <ol class="step-list">
          <li><span>Go to the eStore home page.</span></li>
          <li><span>From the side bar on the right, select <strong>Pay My Plan</strong>.</span></li>
          <li><span>Fill in the necessary information and the payment type, then click <strong>Search</strong>.</span></li>
          <li><span>Enter the required plan information and payment type, then click <strong>Proceed</strong>.</span></li>
          <li><span>Double-check your active plan details, and confirm the <strong>Terms and Conditions</strong> and <strong>Data Privacy</strong>.</span></li>
          <li><span>Agree to the terms and conditions and choose your preferred <strong>payment method</strong>.</span></li>
          <li><span>Enter your payment method details and click <strong>Pay Now</strong>.</span></li>
          <li><span>Check the <strong>payment confirmation details</strong> that will be sent to your email.</span></li>
        </ol>
      </div>
      <div class="col-lg-5">
        <h3 class="h4 mb-3">Online payment channels</h3>
        <ul class="chip-list mb-4">
          <li>GCash</li><li>GrabPay</li><li>BPI</li><li>BDO</li><li>M Lhuillier (ML)</li><li>PNB</li><li>RCBC</li>
          <li>CLiQQ by 7-Eleven</li><li>Security Bank</li><li>coins.ph</li><li>Visa</li><li>Mastercard</li>
          <li>SM Bills Pay</li><li>UCPB</li><li>UnionBank</li>
        </ul>
        <h3 class="h5">What is QR Ph?</h3>
        <p class="mb-0">QR Ph is the national QR code standard developed by the Bangko Sentral ng Pilipinas (BSP) to make digital payments easier and more secure.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ Testimonial ============ -->
<section class="section section-alt">
  <div class="container">
    <h2 class="eyebrow-gold mb-4">"When we lost my father, St. Peter Service treated us like family, not a transaction. Clarkson let us choose his casket quietly, from home, before we'd even caught our breath."</h2>
    <div class="fw-semibold">— Lourdes M., daughter of a family we served</div>
  </div>
</section>


<!-- ============ Contact ============ -->
<section class="section section-alt" id="contact">
  <div class="container">
    <div class="eyebrow-gold mb-1">Get in touch</div>
    <h2 class="mb-4">Contact us</h2>
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="contact-card">
          <h3 class="h5">Biñan branch</h3>
          <p class="mb-3">Questions about a plan? Send us a message and our agent will follow up.</p>
          <?php if ($isStaff): ?>
            <a href="planholders.php" class="btn btn-gold">View planholders</a>
          <?php else: ?>
            <a href="contact.php" class="btn btn-gold">Send a message</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="contact-card">
          <h3 class="h5">St. Peter Corporate Center</h3>
          <p class="mb-2"><i class="bi bi-geo-alt-fill"></i>999 EDSA, Quezon City 1105 (across SM North EDSA Annex)</p>
          <p class="mb-2"><i class="bi bi-telephone-fill"></i>0919-056-9999 &middot; (02) 8371-9999 &middot; (02) 7946-9999</p>
          <p class="mb-0"><i class="bi bi-globe2"></i>www.stpeter.com.ph &middot; @stpeterlifeplanandchapels</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
