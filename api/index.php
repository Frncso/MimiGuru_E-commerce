<?php
// vercel only: every request except /assets/* comes here (see vercel.json), and this runs the right page file.
// xampp and render don't use this file, they use .htaccess. new pretty url? add it to BOTH
$root = dirname(__DIR__);
$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

// pretty url => page file. $1 is the number in the url
$routes = [
    '#^$#'                                                   => 'index.php',
    '#^products$#'                                           => 'products.php',
    '#^products/([0-9]+)$#'                                  => 'product.php?id=$1',
    '#^(cart|checkout|orders|profile|login|register|logout)$#' => '$1.php',
    '#^admin$#'                                              => 'admin/index.php',
    '#^admin/(orders|inventory|categories|customers|sales)$#' => 'admin/$1.php',
    '#^admin/inventory/new$#'                                => 'admin/product_form.php',
    '#^admin/inventory/([0-9]+)/edit$#'                      => 'admin/product_form.php?id=$1',
    // forms post straight to these files, same as on xampp
    '#^((admin/|actions/(admin/)?)?[a-z_]+\.php)$#'          => '$1',
];

$target = null;
foreach ($routes as $pattern => $to) {
    if (preg_match($pattern, $path, $m)) {
        $target = preg_replace($pattern, $to, $path);
        break;
    }
}

[$file, $query] = array_pad(explode('?', (string) $target, 2), 2, '');
$file = $file === '' ? '' : $root . '/' . $file;

// missing files like /favicon.ico get a plain 404, no need to open the database for those
if ($target === null && preg_match('#\.(ico|png|jpe?g|gif|svg|webp|css|js|map|txt|xml|json)$#i', $path)) {
    http_response_code(404);
    exit;
}

// never run config files or anything outside the page folders
if ($file === '' || !is_file($file) || preg_match('#^config|/(includes|views|sql|dev|docs|api)/#', substr($file, strlen($root) + 1) . '/')) {
    require $root . '/includes/bootstrap.php';
    abort(404);
}

parse_str($query, $routeParams);
$_GET = $routeParams + $_GET;
$_REQUEST = $routeParams + $_REQUEST;
$_SERVER['SCRIPT_NAME'] = '/' . substr($file, strlen($root) + 1);
$_SERVER['SCRIPT_FILENAME'] = $file;
chdir(dirname($file));
require $file;
