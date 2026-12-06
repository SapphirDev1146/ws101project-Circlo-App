<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/screens.php';
require_member();

html_head('Browse items · Circlo', 'Find reusable items your neighbors are ready to give or lend.', '../');
render_header_member('member', 'browse');
render_browse_screen('../', 'browse.php', 'item.php');
html_end(['../js/list-filter.js']);
