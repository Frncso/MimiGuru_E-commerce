<?php
// placeholder so the link works. replace this whole file when you do BE-09 or DB-11
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
render('coming_soon', ['title' => 'Categories · MimiGuru Crafts', 'page' => 'Categories', 'ticket' => 'BE-09 or DB-11 / FE-12'], 'admin/layout');
