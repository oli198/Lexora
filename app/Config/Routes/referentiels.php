<?php

/**
 * Administration des référentiels.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('admin/referentiels', ['filter' => 'permission:referentiels.gerer'], static function ($routes): void {
    $routes->get('/', 'Referentiels\ReferentielController::index');
    $routes->get('(:segment)', 'Referentiels\ReferentielController::liste/$1');
    $routes->get('(:segment)/nouveau', 'Referentiels\ReferentielController::nouveau/$1');
    $routes->post('(:segment)/nouveau', 'Referentiels\ReferentielController::creer/$1', ['filter' => 'csrf']);
    $routes->get('(:segment)/(:num)/modifier', 'Referentiels\ReferentielController::modifier/$1/$2');
    $routes->post('(:segment)/(:num)/modifier', 'Referentiels\ReferentielController::enregistrer/$1/$2', ['filter' => 'csrf']);
    $routes->post('(:segment)/(:num)/supprimer', 'Referentiels\ReferentielController::supprimer/$1/$2', ['filter' => 'csrf']);
});
