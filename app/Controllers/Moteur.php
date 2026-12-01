<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Moteur\Completude;
use CodeIgniter\Exceptions\PageNotFoundException;

class Moteur extends BaseController
{
    public function completude(int $dossierId)
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($dossierId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $resultat = (new Completude())->calculer($dossierId);

        return view('moteur/completude', [
            'title' => 'Complétude du dossier',
            'dossier' => $dossier,
            'resultat' => $resultat,
        ]);
    }

    public function evaluerCompletude(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $completude = new Completude();
        $resultat = $completude->calculer($dossierId);
        $completude->enregistrerStatut($dossierId, $resultat['statut']);

        return redirect()->to(site_url("dossiers/{$dossierId}/completude"))
            ->with('success', 'Complétude évaluée : ' . $resultat['statut'] . '.');
    }
}
