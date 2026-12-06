<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/screens.php';
require_member();

html_head('Disaster help · Circlo', 'See what families nearby need after a flood, fire or other disaster.', '../');
render_header_member('member', 'disaster');
render_disaster_screen('../', 'disaster-help.php', true);
html_end(['../js/list-filter.js']);
