<?php

/**
 * Outils d’administration en lecture seule ou via Shield.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('admin', ['filter' => 'session'], static function ($routes): void {
    $routes->get('journal', 'Administration\JournalController::index', ['filter' => 'permission:journal.consulter']);
    $routes->get('utilisateurs', 'Administration\UtilisateurController::index', ['filter' => 'permission:utilisateurs.gerer']);
    $routes->get('utilisateurs/(:num)', 'Administration\UtilisateurController::show/$1', ['filter' => 'permission:utilisateurs.gerer']);
    $routes->post('utilisateurs/(:num)', 'Administration\UtilisateurController::update/$1', ['filter' => ['permission:utilisateurs.gerer', 'csrf']]);
});
