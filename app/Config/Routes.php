<?php

use CodeIgniter\Router\RouteCollection;

helper(['auth', 'setting']);

/**
 * @var RouteCollection $routes
 */
auth()->routes($routes, ['except' => ['register']]);

require APPPATH . 'Config/Routes/pages.php';
require APPPATH . 'Config/Routes/notifications.php';
require APPPATH . 'Config/Routes/echeances.php';
require APPPATH . 'Config/Routes/bibliotheque.php';
require APPPATH . 'Config/Routes/profil.php';
require APPPATH . 'Config/Routes/referentiels.php';
require APPPATH . 'Config/Routes/administration.php';

$routes->get('/sante', 'Sante::index');
$routes->group('', ['filter' => 'session'], static function ($routes): void {
    $routes->get('/', 'Home::index');
    $routes->get('tableau-de-bord', 'Tableau\TableauController::index');
    $routes->get('assistant', 'Assistant::index');
    $routes->get('assistant/(:num)', 'Assistant::index/$1');
    $routes->get('dossiers', 'Dossiers::index');
    $routes->get('dossiers/nouveau', 'Dossiers::create');
    $routes->post('dossiers', 'Dossiers::store', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)', 'Dossiers::show/$1');
    $routes->post('dossiers/(:num)/actifs', 'Dossiers::storeActif/$1', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/actifs/(:num)/questionnaire', 'Questionnaire::afficher/$1/$2');
    $routes->post('dossiers/(:num)/actifs/(:num)/questionnaire', 'Questionnaire::enregistrer/$1/$2', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/completude', 'Moteur::completude/$1');
    $routes->post('dossiers/(:num)/completude', 'Moteur::evaluerCompletude/$1', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/diagnostics', 'Diagnostics::index/$1');
    $routes->post('dossiers/(:num)/diagnostics', 'Diagnostics::generer/$1', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/diagnostics/(:num)', 'Diagnostics::show/$1/$2');
    $routes->get('dossiers/(:num)/documents', 'Documents::index/$1');
    $routes->post('dossiers/(:num)/documents', 'Documents::televerser/$1', ['filter' => 'csrf']);
    $routes->get('documents/(:num)/telecharger', 'Documents::telecharger/$1');
    $routes->post('dossiers/(:num)/diagnostics/(:num)/rapports', 'Rapports::generer/$1/$2', ['filter' => 'csrf']);
    $routes->get('rapports/(:num)/telecharger', 'Rapports::telecharger/$1');
    $routes->post('dossiers/(:num)/diagnostics/(:num)/revue', 'Revue::demander/$1/$2', ['filter' => 'csrf']);
    $routes->get('juriste/revues', 'Revue::file', ['filter' => 'group:juriste']);
    $routes->get('admin/revues', 'Revue::admin', ['filter' => 'group:admin']);
    $routes->post('admin/diagnostics/(:num)/assigner', 'Revue::assigner/$1', ['filter' => ['group:admin', 'csrf']]);
    $routes->post('juriste/assignations/(:num)', 'Revue::repondreAssignation/$1', ['filter' => ['group:juriste', 'csrf']]);
    $routes->post('juriste/diagnostics/(:num)/decision', 'Revue::valider/$1', ['filter' => ['group:juriste', 'csrf']]);
    $routes->get('dossiers/(:num)/diagnostics/(:num)/suivi', 'Suivi::index/$1/$2');
    $routes->post('dossiers/(:num)/diagnostics/(:num)/plan', 'Suivi::creerPlan/$1/$2', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/plans/(:num)/activer', 'Suivi::activer/$1/$2', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/taches/(:num)', 'Suivi::modifierTache/$1/$2', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/taches/(:num)/echeance', 'Suivi::echeance/$1/$2', ['filter' => 'csrf']);
    $routes->post('assistant/messages', 'Assistant::envoyer', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/dependances', 'Documents::ajouterDependance/$1', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/contrats', 'Contrats::index/$1');
    $routes->post('dossiers/(:num)/contrats', 'Contrats::store/$1', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/parties', 'Parties::index/$1');
    $routes->post('dossiers/(:num)/parties', 'Parties::store/$1', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/actifs/(:num)/parties', 'Parties::lier/$1/$2', ['filter' => 'csrf']);
    $routes->get('dossiers/(:num)/consentements', 'Consentements::dossier/$1');
    $routes->post('dossiers/(:num)/consentements', 'Consentements::accorder/$1', ['filter' => 'csrf']);
    $routes->post('dossiers/(:num)/consentements/(:num)/retirer', 'Consentements::retirer/$1/$2', ['filter' => 'csrf']);
    $routes->get('consentements/textes', 'Consentements::textes');
    $routes->post('consentements/textes/(:segment)/accepter', 'Consentements::accepterTexte/$1', ['filter' => 'csrf']);
});

$routes->get('/import', 'ImportController::index');
$routes->post('/import/upload', 'ImportController::upload');
