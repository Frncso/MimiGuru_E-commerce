<?php
/**
 * /  Home.  Controller: back-end.  View: views/home.php (front-end).
 * TODO(back-end): pass 'bestSellers' => products_best_sellers(8) once the DB function exists.
 */
require __DIR__ . '/includes/bootstrap.php';

render('home', [
    'title'       => 'MimiGuru Crafts',
    'bestSellers' => [],
]);
