<?php
// home page
require __DIR__ . '/includes/bootstrap.php';

render('home', [
    'title'       => 'MimiGuru Crafts',
    'bestSellers' => products_best_sellers(8),
]);
