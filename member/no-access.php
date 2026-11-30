<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
http_response_code(403);
html_head('No access · Circlo', 'This page is only for Circlo admins.', '../');
render_header_member('member', '');
?>
<main id="main" class="page"><div class="container">
  <section class="message-panel" aria-labelledby="no-access-title">
    <svg class="message-panel__icon" viewBox="0 0 24 24" width="48" height="48" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/></svg>
    <h1 id="no-access-title">You don't have access to this page.</h1>
    <p class="lead">Only admins can open it. If you think you should have access, ask a Circlo admin.</p>
    <a class="btn btn--primary" href="home.php">Go to home</a>
  </section>
</div></main>
<?php html_end([]); ?>
