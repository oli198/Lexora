<?php

/**
 * Profil personnel et organisations.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('profil', 'Profil\ProfilController::index');
    $routes->post('profil', 'Profil\ProfilController::enregistrer', ['filter' => 'csrf']);
    $routes->get('organisations', 'Profil\OrganisationController::index');
    $routes->get('organisations/nouveau', 'Profil\OrganisationController::nouveau');
    $routes->post('organisations/nouveau', 'Profil\OrganisationController::creer', ['filter' => 'csrf']);
    $routes->get('organisations/(:num)/modifier', 'Profil\OrganisationController::modifier/$1');
    $routes->post('organisations/(:num)/modifier', 'Profil\OrganisationController::enregistrer/$1', ['filter' => 'csrf']);
    $routes->get('organisations/(:num)/membres', 'Profil\OrganisationController::membres/$1');
    $routes->post('organisations/(:num)/membres', 'Profil\OrganisationController::ajouterMembre/$1', ['filter' => 'csrf']);
    $routes->post('organisations/(:num)/membres/(:num)/retirer', 'Profil\OrganisationController::retirerMembre/$1/$2', ['filter' => 'csrf']);
    $routes->post('organisations/(:num)/supprimer', 'Profil\OrganisationController::supprimer/$1', ['filter' => 'csrf']);
});
