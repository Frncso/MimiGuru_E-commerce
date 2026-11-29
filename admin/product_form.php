<?php
// placeholder so the link works. replace this whole file when you do BE-08
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
render('coming_soon', ['title' => 'Product form · MimiGuru Crafts', 'page' => 'Product form', 'ticket' => 'BE-08 / FE-11'], 'admin/layout');
