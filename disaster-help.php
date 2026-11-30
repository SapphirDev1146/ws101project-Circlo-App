<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/screens.php';

html_head('Disaster help · Circlo', 'See what families nearby need after a flood, fire or other disaster.', '');
render_public_header('disaster');
render_disaster_screen('', 'disaster-help.php', false);
render_footer('');
html_end(['js/list-filter.js']);
