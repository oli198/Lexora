<?php

/**
 * Routes du module « Notifications » (T2).
 *
 * Inclus depuis app/Config/Routes.php par :
 *     require APPPATH . 'Config/Routes/notifications.php';
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('notifications', '\App\Controllers\Notifications\NotificationController::index');
    $routes->get('notifications/(:num)', '\App\Controllers\Notifications\NotificationController::ouvrir/$1');
    $routes->post('notifications/tout-lire', '\App\Controllers\Notifications\NotificationController::toutLire', ['filter' => 'csrf']);
    $routes->post('notifications/(:num)/lue', '\App\Controllers\Notifications\NotificationController::marquerLue/$1', ['filter' => 'csrf']);
});

// T4 : préférences de notification
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('notifications/preferences', '\App\Controllers\Notifications\PreferenceController::index');
    $routes->post('notifications/preferences', '\App\Controllers\Notifications\PreferenceController::enregistrer', ['filter' => 'csrf']);
});
