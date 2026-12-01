<?php

/**
 * Public information pages.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->get('a-propos', '\App\Controllers\Pages\Pages::aPropos');
$routes->get('limites', '\App\Controllers\Pages\Pages::limites');
$routes->get('aide', '\App\Controllers\Pages\Pages::aide');
