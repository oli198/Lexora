<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use CodeIgniter\Exceptions\PageNotFoundException;

class Diagnostics extends BaseController
{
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
            'risques' => $db->table('risques')->where('diagnostic_id', $diagnosticId)->orderBy('score', 'DESC')->get()->getResultArray(),
            'recommandations' => $db->table('recommandations')->where('diagnostic_id', $diagnosticId)->orderBy('ordre')->get()->getResultArray(),
            'manquants' => $db->table('informations_manquantes')->where('diagnostic_id', $diagnosticId)->get()->getResultArray(),
            'rapports' => $db->table('rapports')->where('diagnostic_id', $diagnosticId)->orderBy('numero_version', 'DESC')->get()->getResultArray(),
        ]);
    }
}
