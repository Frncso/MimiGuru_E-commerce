<?php
// preview views with fake data, ex. localhost/MimiGuru/dev/preview.php?view=cart
// only works locally (404 on the live site)
require __DIR__ . '/../includes/bootstrap.php';

if (!is_local()) {
    abort(404);
}

$fixtures = require __DIR__ . '/fixtures.php';
$view = $_GET['view'] ?? '';

if (!isset($fixtures[$view])) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>View previews</title><body style="font-family:system-ui;padding:24px">';
    echo '<h1>View previews</h1><p>Sample data from dev/fixtures.php. A missing view file shows an error until front-end creates it.</p><ul>';
    foreach (array_keys($fixtures) as $name) {
        $exists = is_file(APP_ROOT . "/views/{$name}.php") ? '' : ' <small>(not created yet)</small>';
        echo '<li><a href="?view=' . e($name) . '">' . e($name) . '</a>' . $exists . '</li>';
    }
    echo '</ul></body>';
    exit;
}

// ?empty=1 to see the empty state, ex. ?view=products/index&empty=1
if (!empty($_GET['empty'])) {
    foreach ($fixtures[$view] as $key => $value) {
        if (is_array($value) && array_is_list($value)) {
            $fixtures[$view][$key] = [];
        }
    }
}

$layout = str_starts_with($view, 'admin/') ? 'admin/layout' : 'layout';
render($view, $fixtures[$view] + ['title' => "Preview: {$view}"], $layout);
