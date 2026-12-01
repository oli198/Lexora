<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Moteur\Completude;
use App\Libraries\Moteur\GenerateurDiagnostic;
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
        $famillesActifs = db_connect()->table('actifs')
            ->select('categories_actifs.famille')
            ->join('categories_actifs', 'categories_actifs.id = actifs.categorie_id')
            ->where(['actifs.dossier_id' => $dossierId, 'actifs.deleted_at' => null])
            ->groupBy('categories_actifs.famille')
            ->get()
            ->getResultArray();

        return view('moteur/completude', [
            'title' => 'Complétude du dossier',
            'dossier' => $dossier,
            'resultat' => $resultat,
            'diagnosticDisponible' => (new GenerateurDiagnostic())->estDisponible(
                (int) $dossier['juridiction_id'],
                array_column($famillesActifs, 'famille'),
            ),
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
