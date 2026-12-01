<?php

namespace App\Controllers\Tableau;

use App\Controllers\BaseController;

class TableauController extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $userId = (int) auth()->id();
        $ownerDossiers = static function () use ($db, $userId) {
            return $db->table('dossiers')->select('id')
                ->where('proprietaire_id', $userId)->where('deleted_at', null);
        };
        $dossierCount = (clone $ownerDossiers())->countAllResults();
        $assets = $db->table('actifs a')
            ->join('dossiers d', 'd.id = a.dossier_id')
            ->where('d.proprietaire_id', $userId)->where('d.deleted_at', null)->where('a.deleted_at', null);
        $assetCount = (clone $assets)->countAllResults();

        $risks = ['faible' => 0, 'modere' => 0, 'eleve' => 0, 'critique' => 0, 'non_evalue' => 0, 'a_verifier' => 0];
        $riskRows = $db->table('risques r')
            ->select('r.niveau, COUNT(r.id) AS total')
            ->join('diagnostics dg', 'dg.id = r.diagnostic_id')
            ->join('dossiers d', 'd.id = dg.dossier_id')
            ->where('d.proprietaire_id', $userId)
            ->where('d.deleted_at', null)
            ->where('dg.statut !=', 'remplace')
            ->groupBy('r.niveau')->get()->getResultArray();
        foreach ($riskRows as $row) {
            $risks[$row['niveau']] = (int) $row['total'];
        }

        $diagnostics = $db->table('diagnostics dg')
            ->join('dossiers d', 'd.id = dg.dossier_id')
            ->where('d.proprietaire_id', $userId)->where('d.deleted_at', null)
            ->where('dg.statut !=', 'remplace');
        $pendingDiagnostics = (clone $diagnostics)->whereIn('dg.statut', ['genere', 'en_revue'])->countAllResults();
        $validatedDiagnostics = (clone $diagnostics)->where('dg.statut', 'valide')->countAllResults();

        $taskOwner = $db->table('taches t')
            ->join('plans_action p', 'p.id = t.plan_action_id')
            ->join('dossiers d', 'd.id = p.dossier_id')
            ->where('d.proprietaire_id', $userId)->where('d.deleted_at', null)
            ->where('p.statut', 'active');
        $activeTasks = (clone $taskOwner)->whereIn('t.statut', ['a_faire', 'en_cours'])->countAllResults();
        $overdueTasks = $db->table('taches t')
            ->join('echeances e', 'e.tache_id = t.id')
            ->join('plans_action p', 'p.id = t.plan_action_id')
            ->join('dossiers d', 'd.id = p.dossier_id')
            ->where('d.proprietaire_id', $userId)->where('d.deleted_at', null)
            ->where('p.statut', 'active')->whereIn('t.statut', ['a_faire', 'en_cours'])
            ->where('e.date_echeance <', date('Y-m-d'))->whereNotIn('e.statut', ['realisee', 'annulee'])
            ->countAllResults();

        $importantNotifications = $db->table('notifications')
            ->where('user_id', $userId)->where('statut !=', 'lue')
            ->whereIn('type', ['echeance', 'document_manquant', 'risque_eleve', 'action_non_realisee', 'validation'])
            ->countAllResults();

        return view('tableau/index', [
            'title' => 'Tableau de bord',
            'dossierCount' => $dossierCount,
            'assetCount' => $assetCount,
            'risks' => $risks,
            'hasRisks' => array_sum($risks) > 0,
            'pendingDiagnostics' => $pendingDiagnostics,
            'validatedDiagnostics' => $validatedDiagnostics,
            'activeTasks' => $activeTasks,
            'overdueTasks' => $overdueTasks,
            'importantNotifications' => $importantNotifications,
        ]);
    }
}
