<?php
// placeholder so the link works. replace this whole file when you do BE-04
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
render('coming_soon', ['title' => 'Checkout · MimiGuru Crafts', 'page' => 'Checkout', 'ticket' => 'BE-04 / FE-07']);
