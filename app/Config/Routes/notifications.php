<?php

/**
 * Notifications et préférences personnelles.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('notifications', 'Notifications\NotificationController::index');
    $routes->post('notifications/(:num)/lue', 'Notifications\NotificationController::marquerLue/$1', ['filter' => 'csrf']);
    $routes->post('notifications/tout-lire', 'Notifications\NotificationController::toutLire', ['filter' => 'csrf']);
    $routes->get('notifications/preferences', 'Notifications\NotificationController::preferences');
    $routes->post('notifications/preferences', 'Notifications\NotificationController::enregistrerPreferences', ['filter' => 'csrf']);
});
