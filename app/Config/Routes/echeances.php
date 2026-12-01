<?php

/**
 * Routes du module « Échéances d'un dossier » (proposition pour O9).
 *
 * Inclus depuis app/Config/Routes.php par :
 *     require APPPATH . 'Config/Routes/echeances.php';
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('dossiers/(:num)/echeances', '\App\Controllers\Echeances\EcheanceController::index/$1');
    $routes->post('dossiers/(:num)/echeances', '\App\Controllers\Echeances\EcheanceController::store/$1', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/echeances/(:num)/realisee', '\App\Controllers\Echeances\EcheanceController::realiser/$1/$2', ['filter' => 'csrf']);
});
