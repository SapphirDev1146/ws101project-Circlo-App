<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect_to('member/home.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = clean_text($_POST['full_name'] ?? '', 120);
    $email = clean_text($_POST['email'] ?? '', 190);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    set_old(['full_name' => $name, 'email' => $email]);
    $errors = [];
    if ($name === '' || strlen($name) < 2) {
        $errors['full_name'] = 'Enter your full name.';
    }
    if (!valid_email($email)) {
        $errors['email'] = 'Enter an email like maria@example.com.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = "The passwords don't match.";
    }
    if (!$errors && valid_email($email)) {
        $exists = db()->prepare('SELECT user_id FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $errors['email'] = 'This email already has an account.';
        }
    }
    if ($errors) {
        set_errors($errors);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'member']);
            $userId = (int) $pdo->lastInsertId();
            $code = create_otp($userId);
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            $errors['email'] = 'This email already has an account.';
            set_errors($errors);
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        if (!$errors) {
            $_SESSION['pending_user_id'] = $userId;
            $user = ['user_id' => $userId, 'email' => $email, 'full_name' => $name];
            $sent = send_otp_email($user, $code);
            log_activity($userId, 'Created an account', 'account', $userId, $email);
            redirect_done('verify-email.php', $sent ? 'sent' : 'delivery-failed');
        }
    }
}

html_head('Sign up · Circlo', 'Create a free Circlo account to share, borrow and help your neighbors.', '');
render_header_visitor('');
?>
<main id="main" class="page"><div class="container">
  <section class="auth-card" aria-labelledby="signup-title">
    <div class="page-head">
      <h1 id="signup-title">Sign up</h1>
      <p class="lead">Create a free account to share, borrow and help your neighbors.</p>
    </div>
    <div class="alert alert--error" role="alert" data-error-summary hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <div class="alert__body"><p class="alert__title"></p><ul class="alert__list"></ul></div>
    </div>
    <form class="auth-card__form" action="signup.php" method="post" data-validate>
      <?= csrf_field() ?>
      <div class="field">
        <label class="field__label" for="full-name">Full name (required)</label>
        <input class="field__input" type="text" id="full-name" name="full_name" required autocomplete="name" placeholder="e.g. Maria Santos" aria-describedby="full-name-error" value="<?= old('full_name') ?>" data-error-required="Enter your full name.">
        <?php error_block('full-name-error', 'full_name'); ?>
      </div>
      <div class="field">
        <label class="field__label" for="email">Email (required)</label>
        <input class="field__input" type="email" id="email" name="email" required autocomplete="email" placeholder="e.g. maria@example.com" aria-describedby="email-help email-error" value="<?= old('email') ?>" data-error-required="Enter your email." data-error-email="Enter an email like maria@example.com.">
        <p class="field__help" id="email-help">We'll send a 6-digit code to this email to check it's yours.</p>
        <?php error_block('email-error', 'email'); ?>
      </div>
      <div class="field">
        <label class="field__label" for="password">Password (required)</label>
        <div class="password-field">
          <input class="field__input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="password-help password-error" data-error-required="Create a password." data-error-minlength="Use at least 8 characters.">
          <?= password_toggle('', 'password') ?>
        </div>
        <p class="field__help" id="password-help">Use at least 8 characters.</p>
        <?php error_block('password-error', 'password'); ?>
      </div>
      <div class="field">
        <label class="field__label" for="password-confirm">Confirm password (required)</label>
        <div class="password-field">
          <input class="field__input" type="password" id="password-confirm" name="password_confirm" required autocomplete="new-password" data-match="password" aria-describedby="password-confirm-error" data-error-required="Type your password again." data-error-match="The passwords don't match.">
          <?= password_toggle('', 'password-confirm') ?>
        </div>
        <?php error_block('password-confirm-error', 'password_confirm'); ?>
      </div>
      <button class="btn btn--primary" type="submit" data-loading-label="Creating account…">Create account</button>
    </form>
    <p class="auth-card__switch">Already have an account? <a class="link" href="login.php">Log in</a></p>
  </section>
</div></main>
<?php render_footer(''); html_end(['js/form-validate.js', 'js/password-toggle.js']); ?>
