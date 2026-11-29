<?php
// placeholder so the link works. replace this whole file when you do BE-05
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
render('coming_soon', ['title' => 'My Orders · MimiGuru Crafts', 'page' => 'My Orders', 'ticket' => 'BE-05 / FE-08']);
