<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\LectureDiagnostic;
use App\Libraries\Moteur\Completude;
use App\Libraries\Moteur\GenerateurDiagnostic;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class Diagnostics extends BaseController
{
    public function generer(int $dossierId)
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($dossierId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $completude = new Completude();
        $resultat = $completude->calculer($dossierId);
        if ($resultat['statut'] !== 'pret_pour_analyse') {
            $completude->enregistrerStatut($dossierId, $resultat['statut']);

            return redirect()->to(site_url("dossiers/{$dossierId}/completude"))
                ->with('error', 'Complétez les informations obligatoires avant de lancer une analyse.');
        }

        $completude->enregistrerStatut($dossierId, $resultat['statut']);
        try {
            $generation = (new GenerateurDiagnostic())->generer($dossierId, (int) auth()->user()->id);
        } catch (DomainException $e) {
            return redirect()->to(site_url("dossiers/{$dossierId}/completude"))
                ->with('error', $e->getMessage());
        }

        $message = $generation['cree']
            ? 'Diagnostic généré à partir des règles actives et de leurs sources.'
            : 'Aucun fait ni aucune règle n’a changé : le diagnostic existant est conservé.';

        return redirect()->to(site_url("dossiers/{$dossierId}/diagnostics/{$generation['id']}"))
            ->with('success', $message);
    }

    public function index(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $diagnostics = db_connect()->table('diagnostics')
            ->where('dossier_id', $dossierId)
            ->orderBy('numero_version', 'DESC')
            ->get()
            ->getResultArray();

        return view('diagnostics/index', [
            'title' => 'Diagnostics',
            'dossierId' => $dossierId,
            'diagnostics' => $diagnostics,
        ]);
    }

    public function show(int $dossierId, int $diagnosticId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $diagnostic = $db->table('diagnostics')
            ->where(['id' => $diagnosticId, 'dossier_id' => $dossierId])
            ->get()
            ->getRowArray();
        if ($diagnostic === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('diagnostics/show', [
            'title' => 'Diagnostic ' . $diagnostic['reference'],
            'dossierId' => $dossierId,
            'diagnostic' => $diagnostic,
            'motifs' => $db->table('diagnostic_motifs_revue')->where('diagnostic_id', $diagnosticId)->get()->getResultArray(),
            'regles' => (new LectureDiagnostic($db))->chargerRegles($diagnosticId),
            'risques' => $db->table('risques r')
                ->select('r.*, tr.libelle AS type_risque, a.nom AS actif_nom')
                ->join('types_risques tr', 'tr.id = r.type_risque_id')
                ->join('actifs a', 'a.id = r.actif_id', 'left')
                ->where('r.diagnostic_id', $diagnosticId)
                ->orderBy('r.score', 'DESC')
                ->get()
                ->getResultArray(),
            'recommandations' => $db->table('recommandations')->where('diagnostic_id', $diagnosticId)->orderBy('ordre')->get()->getResultArray(),
            'manquants' => $db->table('informations_manquantes')->where('diagnostic_id', $diagnosticId)->get()->getResultArray(),
            'rapports' => $db->table('rapports')->where('diagnostic_id', $diagnosticId)->orderBy('numero_version', 'DESC')->get()->getResultArray(),
        ]);
    }

}
