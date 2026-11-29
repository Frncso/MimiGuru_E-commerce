<?php
// placeholder so the link works. replace this whole file when you do BE-08
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
render('coming_soon', ['title' => 'Inventory · MimiGuru Crafts', 'page' => 'Inventory', 'ticket' => 'BE-08 / FE-11'], 'admin/layout');
