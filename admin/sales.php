<?php
// placeholder so the link works. replace this whole file when you do BE-09
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
render('coming_soon', ['title' => 'Sales Report · MimiGuru Crafts', 'page' => 'Sales Report', 'ticket' => 'BE-09 / FE-12'], 'admin/layout');
