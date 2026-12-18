<?php
/**
 * ONE-TIME SETUP: creates the starter Admin account.
 * It only works while there are NO staff accounts. Once the first Admin exists
 * it refuses to run. After using it, delete this file from the server.
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$exists = (int)$pdo->query('SELECT COUNT(*) FROM staffs')->fetchColumn() > 0;
$message = '';
$created = false;
$old = ['name' => '', 'email' => '', 'mobile' => ''];

if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['full_name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile_number'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $pass2  = $_POST['confirm_password'] ?? '';
    $old = ['name' => $name, 'email' => $email, 'mobile' => $mobile];

    if ($name === '' || $email === '' || $pass === '') {
        $message = 'Please fill in your name, email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 8) {
        $message = 'Password must be at least 8 characters.';
    } elseif ($pass !== $pass2) {
        $message = 'Passwords do not match.';
    } else {
        $taken = $pdo->prepare('SELECT id FROM planholders WHERE email = ?');
        $taken->execute([$email]);
        if ($taken->fetch()) {
            $message = 'That email is already used by a planholder. Please use a different email.';
        } else {
            $ins = $pdo->prepare("INSERT INTO staffs (role_id, full_name, email, mobile_number, password_hash) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([1, $name, $email, $mobile !== '' ? $mobile : null, password_hash($pass, PASSWORD_BCRYPT)]);
            $created = true;
        }
    }
}

$pageTitle = 'Set up the Admin account';
include __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
  <div class="container">
    <div class="eyebrow-gold mb-2">First-time setup</div>
    <h1>Create the Admin account</h1>
  </div>
</header>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="auth-card">
          <?php if ($created): ?>
            <h2 class="h4">The Admin account is ready.</h2>
            <p>You can now <a href="login.php" class="btn-link-gold">log in</a>.</p>
            <p class="mb-0"><strong>Important:</strong> please delete <code>setup_admin.php</code> from the server now.</p>
          <?php elseif ($exists): ?>
            <h2 class="h4">Setup is already finished.</h2>
            <p class="mb-0">An Admin account already exists, so this page is turned off. You can <a href="login.php" class="btn-link-gold">log in</a>. Please delete <code>setup_admin.php</code> from the server.</p>
          <?php else: ?>
            <?php if ($message): ?><div class="form-msg error show" role="alert"><?= h($message) ?></div><?php endif; ?>
            <form method="post" autocomplete="off">
              <div class="mb-3">
                <label for="full_name" class="form-label">Full name</label>
                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= h($old['name']) ?>" required>
              </div>
              <div class="mb-3">
                <label for="email" class="form-label">Email (used to log in)</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= h($old['email']) ?>" required>
              </div>
              <div class="mb-3">
                <label for="mobile_number" class="form-label">Mobile number</label>
                <input type="tel" class="form-control" id="mobile_number" name="mobile_number" value="<?= h($old['mobile']) ?>">
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                <div class="form-text">At least 8 characters.</div>
              </div>
              <div class="mb-4">
                <label for="confirm_password" class="form-label">Confirm password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
              </div>
              <button type="submit" class="btn btn-gold w-100">Create Admin account</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
