<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use App\Libraries\LectureDiagnostic;
use CodeIgniter\Exceptions\PageNotFoundException;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

class Rapports extends BaseController
{
    public function generer(int $dossierId, int $diagnosticId)
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($dossierId);
        if ($dossier === null) {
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

        $risques = $db->table('risques r')
            ->select('r.*, tr.libelle AS type_risque')
            ->join('types_risques tr', 'tr.id = r.type_risque_id')
            ->where('r.diagnostic_id', $diagnosticId)
            ->orderBy('r.score', 'DESC')
            ->get()
            ->getResultArray();
        $recommandations = $db->table('recommandations')
            ->where('diagnostic_id', $diagnosticId)
            ->orderBy('ordre')
            ->get()
            ->getResultArray();
        $manquants = $db->table('informations_manquantes')
            ->where('diagnostic_id', $diagnosticId)
            ->get()
            ->getResultArray();
        $motifs = $db->table('diagnostic_motifs_revue')
            ->where('diagnostic_id', $diagnosticId)
            ->get()
            ->getResultArray();
        $validation = $db->table('validations')
            ->where('diagnostic_id', $diagnosticId)
            ->orderBy('date_decision', 'DESC')
            ->get()
            ->getRowArray();

        $avertissements = [];
        if ($diagnostic['niveau_risque_global'] === 'non_evalue') {
            $avertissements[] = 'Le risque global n’a pas pu être évalué.';
        }
        if ($diagnostic['niveau_risque_global'] === 'a_verifier') {
            $avertissements[] = 'Des éléments doivent être vérifiés par un juriste.';
        }
        if ((int) $diagnostic['revue_requise'] === 1 && $validation === null) {
            $avertissements[] = 'Une revue juridique est requise et n’est pas encore enregistrée.';
        }
        if ($manquants !== []) {
            $avertissements[] = 'Le diagnostic contient des informations manquantes.';
        }
        foreach (['risque_eleve_critique' => 'Un risque élevé ou critique nécessite une attention particulière.',
            'point_a_verifier' => 'Au moins un point reste à vérifier.',
            'demande_utilisateur' => 'Une revue a été demandée par l’utilisateur.',
            'source_a_confirmer' => 'Au moins une source juridique doit être confirmée.'] as $motif => $message) {
            if (in_array($motif, array_column($motifs, 'motif'), true)) {
                $avertissements[] = $message;
            }
        }

        $mentionValidation = $validation !== null && $validation['decision'] === 'valide'
            ? 'valide_juriste'
            : 'non_valide';
        $rapportData = [
            'dossier' => $dossier,
            'diagnostic' => $diagnostic,
            'risques' => $risques,
            'regles' => (new LectureDiagnostic($db))->chargerRegles($diagnosticId),
            'recommandations' => $recommandations,
            'manquants' => $manquants,
            'validation' => $validation,
            'avertissements' => array_values(array_unique($avertissements)),
            'dateGeneration' => date('Y-m-d H:i:s'),
        ];

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('rapports/pdf', $rapportData), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $content = $pdf->output();

        $directory = WRITEPATH . 'uploads/rapports';
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new RuntimeException('Le répertoire privé des rapports ne peut pas être créé.');
        }
        $reference = 'RAP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $fileName = bin2hex(random_bytes(20)) . '.pdf';
        $path = $directory . DIRECTORY_SEPARATOR . $fileName;
        $written = file_put_contents($path, $content, LOCK_EX);
        if ($written === false || $written !== strlen($content)) {
            throw new RuntimeException('Le fichier PDF n’a pas été entièrement écrit.');
        }

        $version = (int) $db->table('rapports')->selectMax('numero_version')
            ->where('diagnostic_id', $diagnosticId)
            ->get()
            ->getRowArray()['numero_version'] + 1;
        $now = date('Y-m-d H:i:s');
        if (! $db->table('rapports')->insert([
            'reference' => $reference,
            'diagnostic_id' => $diagnosticId,
            'numero_version' => $version,
            'chemin_relatif' => 'uploads/rapports/' . $fileName,
            'empreinte' => hash('sha256', $content),
            'taille_octets' => strlen($content),
            'mention_validation' => $mentionValidation,
            'genere_par' => auth()->user()->id,
            'date_generation' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            unlink($path);
            throw new RuntimeException('L’enregistrement du rapport PDF a échoué.');
        }

        $rapportId = (int) $db->insertID();
        (new Audit())->enregistrer('rapport_genere', 'rapport', $rapportId, $dossierId, null, [
            'reference' => $reference,
            'diagnostic_id' => $diagnosticId,
            'mention_validation' => $mentionValidation,
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/diagnostics/{$diagnosticId}"))
            ->with('success', 'Rapport PDF généré.');
    }

    public function telecharger(int $rapportId)
    {
        $db = db_connect();
        $rapport = $db->table('rapports')
            ->select('rapports.*, diagnostics.dossier_id')
            ->join('diagnostics', 'diagnostics.id = rapports.diagnostic_id')
            ->where('rapports.id', $rapportId)
            ->get()
            ->getRowArray();
        if ($rapport === null || (new AccesDossier())->trouverDossierProprietaire((int) $rapport['dossier_id']) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $root = realpath(WRITEPATH . 'uploads/rapports');
        $path = realpath(WRITEPATH . $rapport['chemin_relatif']);
        if ($root === false || $path === false || ! str_starts_with($path, $root . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! hash_equals($rapport['empreinte'], hash_file('sha256', $path))) {
            throw new RuntimeException('L’empreinte du rapport PDF ne correspond pas au fichier stocké.');
        }

        return $this->response->download($path, null)->setFileName($rapport['reference'] . '.pdf');
    }
}
