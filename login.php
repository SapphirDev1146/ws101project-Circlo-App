<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    $user = current_user();
    redirect_to($user['role'] === 'admin' ? 'admin/index.php' : 'member/home.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = clean_text($_POST['email'] ?? '', 190);
    $password = (string) ($_POST['password'] ?? '');
    set_old(['email' => $email]);
    if (!valid_email($email)) {
        $errors['email'] = 'Enter an email like maria@example.com.';
    }
    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }
    if (!$errors) {
        if (login_attempts_limited()) {
            $errors['email'] = 'Too many unsuccessful attempts. Please try again later.';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            $passwordOk = $user && password_verify($password, (string) $user['password_hash']);
            if (!$passwordOk || $user['account_status'] !== 'active') {
                record_login_failure($email);
                $errors['email'] = 'Email or password is wrong.';
            } elseif ($user['email_verified_at'] === null) {
                $pendingId = (int) $user['user_id'];
                $_SESSION['pending_user_id'] = $pendingId;
                if (resend_wait_seconds($pendingId) === 0) {
                    $code = create_otp($pendingId);
                    $sent = send_otp_email($user, $code);
                    redirect_done('verify-email.php', $sent ? 'unverified' : 'delivery-failed');
                }
                redirect_done('verify-email.php', 'unverified');
            } else {
                if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                    $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
                    $rehash->execute([
                        password_hash($password, PASSWORD_DEFAULT),
                        (int) $user['user_id'],
                    ]);
                }
                login_user($user);
                log_activity((int) $user['user_id'], 'Logged in', 'account', (int) $user['user_id'], ucfirst((string) $user['role']));
                if ($user['role'] === 'admin') {
                    redirect_to('admin/index.php');
                }
                $next = safe_internal_path((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
                redirect_to($next !== '' ? $next : 'member/home.php');
            }
        }
    }
    set_errors($errors);
}

$next = safe_internal_path((string) ($_GET['next'] ?? $_POST['next'] ?? ''));

html_head('Log in · Circlo', 'Log in to Circlo to request, post and donate items.', '');
render_header_visitor('');
?>
<main id="main" class="page"><div class="container">
  <section class="auth-card" aria-labelledby="login-title">
    <div class="page-head">
      <h1 id="login-title">Log in</h1>
      <p class="lead">Welcome back. Log in to request, post and donate.</p>
    </div>
    <div class="alert alert--error" role="alert" data-error-summary hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <div class="alert__body"><p class="alert__title"></p><ul class="alert__list"></ul></div>
    </div>
    <div class="alert" role="status" data-flash="unverified" hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6h.01"/></svg>
      <div class="alert__body">
        <p class="alert__title">Verify your email to log in.</p>
        <p>We sent a 6-digit code when you signed up.</p>
        <a class="link" href="verify-email.php?done=unverified">Enter your code <span class="link__arrow" aria-hidden="true">→</span></a>
      </div>
    </div>
    <form class="auth-card__form" action="login.php" method="post" data-validate>
      <?= csrf_field() ?>
      <?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
      <div class="field">
        <label class="field__label" for="email">Email (required)</label>
        <input class="field__input" type="email" id="email" name="email" required autocomplete="email" placeholder="e.g. maria@example.com" aria-describedby="email-error" value="<?= old('email') ?>"<?= field_error('email') !== '' ? ' aria-invalid="true"' : '' ?> data-error-required="Enter your email." data-error-email="Enter an email like maria@example.com.">
        <?php error_block('email-error', 'email'); ?>
      </div>
      <div class="field">
        <label class="field__label" for="password">Password (required)</label>
        <div class="password-field">
          <input class="field__input" type="password" id="password" name="password" required autocomplete="current-password" aria-describedby="password-error" data-error-required="Enter your password.">
          <?= password_toggle('', 'password') ?>
        </div>
        <?php error_block('password-error', 'password'); ?>
      </div>
      <button class="btn btn--primary" type="submit" data-loading-label="Logging in…">Log in</button>
    </form>
    <p class="auth-card__switch">No account yet? <a class="link" href="signup.php">Sign up</a></p>
  </section>
</div></main>
<?php render_footer(''); html_end(['js/flash.js', 'js/form-validate.js', 'js/password-toggle.js']); ?>
