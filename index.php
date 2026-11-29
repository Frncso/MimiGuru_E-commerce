<?php
// home page
// TODO(BE): use products_best_sellers(8) once DB finishes it
require __DIR__ . '/includes/bootstrap.php';

render('home', [
    'title'       => 'MimiGuru Crafts',
    'bestSellers' => [],
]);
