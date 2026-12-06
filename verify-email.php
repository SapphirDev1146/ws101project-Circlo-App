<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pendingId = (int) ($_SESSION['pending_user_id'] ?? 0);
if ($pendingId < 1) {
    redirect_to('login.php');
}
$stmt = db()->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$pendingId]);
$pending = $stmt->fetch();
if (!$pending) {
    unset($_SESSION['pending_user_id']);
    redirect_to('signup.php');
}
if ($pending['account_status'] !== 'active') {
    unset($_SESSION['pending_user_id']);
    redirect_to('login.php');
}
if ($pending['email_verified_at'] !== null) {
    login_user($pending);
    redirect_to($pending['role'] === 'admin' ? 'admin/index.php' : 'member/home.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'resend') {
        $wait = resend_wait_seconds($pendingId);
        if ($wait > 0) {
            set_form_error('Please wait ' . $wait . ' seconds before asking for a new code.');
            redirect_to('verify-email.php');
        }
        $code = create_otp($pendingId);
        $sent = send_otp_email($pending, $code);
        log_activity($pendingId, $sent ? 'Asked for a new code' : 'Code email failed', 'account', $pendingId, mask_email((string) $pending['email']));
        redirect_done('verify-email.php', $sent ? 'resent' : 'delivery-failed');
    }

    $otp = preg_replace('/\D/', '', (string) ($_POST['otp'] ?? '')) ?? '';
    $result = check_otp($pendingId, $otp);
    if ($result === 'verified') {
        $fresh = db()->prepare('SELECT * FROM users WHERE user_id = ?');
        $fresh->execute([$pendingId]);
        $user = $fresh->fetch();
        if (!$user || $user['account_status'] !== 'active' || $user['email_verified_at'] === null) {
            unset($_SESSION['pending_user_id']);
            redirect_to('login.php');
        }
        login_user($user);
        log_activity((int) $user['user_id'], 'Verified an email', 'account', (int) $user['user_id'], mask_email($user['email']));
        redirect_to($user['role'] === 'admin' ? 'admin/index.php' : 'member/home.php');
    }
    redirect_done('verify-email.php', $result === 'expired' ? 'expired' : 'invalid');
}

$masked = mask_email((string) $pending['email']);
$codeLeft = otp_seconds_left($pendingId);
$resendLeft = resend_wait_seconds($pendingId);
html_head('Verify your email · Circlo', 'Enter the 6-digit code we emailed you to finish setting up your Circlo account.', '');
render_header_visitor('');
?>
<main id="main" class="page"><div class="container">
  <section class="auth-card" aria-labelledby="verify-title">
    <span class="auth-card__icon">
      <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>
    </span>
    <div class="page-head">
      <h1 id="verify-title">Check your email</h1>
      <p class="lead">We sent a 6-digit code to <strong><?= e($masked) ?></strong>.</p>
    </div>
    <?php render_form_error(); ?>
    <div class="alert alert--success" role="status" data-flash="sent" hidden><?= success_icon() ?><p><strong>Your account is created.</strong> Check your inbox or the local mail capture for the code.</p></div>
    <div class="alert" role="status" data-flash="unverified" hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6h.01"/></svg>
      <p><strong>Verify your email to finish logging in.</strong> Enter the code we sent, or send a new one.</p>
    </div>
    <div class="alert alert--success" role="status" data-flash="resent" hidden><?= success_icon() ?><p><strong>A new code is on its way.</strong> Use the newest email. Older codes no longer work.</p></div>
    <div class="alert alert--error" role="alert" data-flash="delivery-failed" hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <p><strong>We couldn't send the email.</strong> Wait a minute, then resend the code. If it keeps failing, contact the Circlo admin.</p>
    </div>
    <div class="alert alert--error" role="alert" data-flash="invalid" hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <p><strong>That code doesn't match.</strong> Check the email and try again.</p>
    </div>
    <div class="alert alert--error" role="alert" data-flash="expired" hidden>
      <svg class="alert__icon" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      <p><strong>This code has expired.</strong> Send a new one below.</p>
    </div>
    <form class="auth-card__form" action="verify-email.php" method="post" data-otp-form>
      <?= csrf_field() ?>
      <fieldset class="field field--group">
        <legend class="field__legend">6-digit code (required)</legend>
        <div class="otp__digits">
          <input class="field__input otp__digit" type="text" id="otp-1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" aria-label="Digit 1 of 6" aria-describedby="otp-help otp-error">
          <input class="field__input otp__digit" type="text" id="otp-2" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Digit 2 of 6" aria-describedby="otp-help otp-error">
          <input class="field__input otp__digit" type="text" id="otp-3" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Digit 3 of 6" aria-describedby="otp-help otp-error">
          <input class="field__input otp__digit" type="text" id="otp-4" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Digit 4 of 6" aria-describedby="otp-help otp-error">
          <input class="field__input otp__digit" type="text" id="otp-5" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Digit 5 of 6" aria-describedby="otp-help otp-error">
          <input class="field__input otp__digit" type="text" id="otp-6" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Digit 6 of 6" aria-describedby="otp-help otp-error">
        </div>
        <?php if ($codeLeft > 0): ?>
          <p class="field__help" id="otp-help" data-otp-expiry-help><?= icon_svg('', 'clock', 'icon icon--sm') ?> The code expires in <span class="otp__timer" data-otp-expiry data-seconds-left="<?= $codeLeft ?>"><?= e(sprintf('%d:%02d', intdiv($codeLeft, 60), $codeLeft % 60)) ?></span>. You can paste it.</p>
        <?php else: ?>
          <p class="field__help field__help--warning" id="otp-help">This code has expired. Send a new one below.</p>
        <?php endif; ?>
        <p class="field__error" id="otp-error" hidden>
          <svg class="field__error-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 6v5M10 14h.01" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          <span class="field__error-text"></span>
        </p>
      </fieldset>
      <input type="hidden" name="otp" value="" data-otp-value>
      <button class="btn btn--primary" type="submit" data-loading-label="Checking…" data-done-label="Opening Circlo…">Verify email</button>
    </form>
    <form class="otp__resend" action="verify-email.php" method="post" data-otp-resend data-resend-wait="60" data-resend-left="<?= (int) $resendLeft ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="resend">
      <span>Didn't get it?</span>
      <button class="link" type="submit" data-otp-resend-button>Resend code<span data-otp-timer-wrap hidden> in <span class="otp__timer" data-otp-timer>1:00</span></span></button>
      <p class="visually-hidden" role="status" data-otp-announce></p>
    </form>
    <p class="auth-card__switch">Wrong email? <a class="link" href="signup.php">Sign up again</a></p>
  </section>
</div></main>
<?php render_footer(''); html_end(['js/flash.js', 'js/otp.js']); ?>
