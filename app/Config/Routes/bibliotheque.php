<?php

/**
 * Bibliothèque juridique en lecture seule.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('bibliotheque', ['filter' => 'session'], static function ($routes): void {
    $routes->get('/', 'Bibliotheque\BibliothequeController::index');
    $routes->get('texte/(:num)', 'Bibliotheque\BibliothequeController::texte/$1');
    $routes->get('glossaire', 'Bibliotheque\BibliothequeController::glossaire');
});
