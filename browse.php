<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/screens.php';

html_head('Browse items · Circlo', 'Find reusable items your neighbors are ready to give or lend.', '');
render_public_header('browse');
render_browse_screen('', 'browse.php', 'item.php');
render_footer('');
html_end(['js/list-filter.js']);
