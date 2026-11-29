<?php
// placeholder so the link works. replace this whole file when you do BE-06
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
render('coming_soon', ['title' => 'Profile · MimiGuru Crafts', 'page' => 'Profile', 'ticket' => 'BE-06 / FE-09']);
