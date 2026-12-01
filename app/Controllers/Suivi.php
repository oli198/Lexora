<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Suivi extends BaseController
{
    public function index(int $dossierId, int $diagnosticId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $diagnostic = $db->table('diagnostics')->where(['id' => $diagnosticId, 'dossier_id' => $dossierId])->get()->getRowArray();
        if ($diagnostic === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $plan = $db->table('plans_action')->where('diagnostic_id', $diagnosticId)->get()->getRowArray();
        $taches = [];
        if ($plan !== null) {
            $taches = $db->table('taches t')
                ->select('t.*, e.date_echeance, e.statut AS statut_echeance')
                ->join('echeances e', 'e.tache_id = t.id', 'left')
                ->where('t.plan_action_id', $plan['id'])
                ->orderBy('t.id')
                ->get()
                ->getResultArray();
        }

        return view('suivi/index', [
            'title' => 'Suivi du diagnostic',
            'dossierId' => $dossierId,
            'diagnostic' => $diagnostic,
            'plan' => $plan,
            'taches' => $taches,
            'recommandations' => $plan === null ? $db->table('recommandations')->where('diagnostic_id', $diagnosticId)->orderBy('ordre')->get()->getResultArray() : [],
        ]);
    }

    public function creerPlan(int $dossierId, int $diagnosticId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $diagnostic = $db->table('diagnostics')->where(['id' => $diagnosticId, 'dossier_id' => $dossierId])->get()->getRowArray();
        if ($diagnostic === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($db->table('plans_action')->where('diagnostic_id', $diagnosticId)->countAllResults() > 0) {
            return redirect()->to(site_url("dossiers/{$dossierId}/diagnostics/{$diagnosticId}/suivi"));
        }

        $recommendations = $db->table('recommandations')->where('diagnostic_id', $diagnosticId)->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        if (! $db->table('plans_action')->insert([
            'dossier_id' => $dossierId,
            'diagnostic_id' => $diagnosticId,
            'statut' => 'propose',
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('Le plan d’action n’a pas pu être créé.');
        }
        $planId = (int) $db->insertID();
        foreach ($recommendations as $recommendation) {
            if (! $db->table('taches')->insert([
                'plan_action_id' => $planId,
                'recommandation_id' => $recommendation['id'],
                'titre' => $recommendation['libelle'],
                'description' => $recommendation['description'],
                'priorite' => $recommendation['priorite'],
                'statut' => 'proposee',
                'created_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new RuntimeException('Une tâche du plan n’a pas pu être créée.');
            }
        }
        $db->transComplete();

        (new Audit())->enregistrer('plan_action_propose', 'plan_action', $planId, $dossierId, null, [
            'diagnostic_id' => $diagnosticId,
            'nombre_taches' => count($recommendations),
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/diagnostics/{$diagnosticId}/suivi"))
            ->with('success', 'Plan d’action proposé.');
    }

    public function activer(int $dossierId, int $planId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db = db_connect();
        $plan = $db->table('plans_action')->where(['id' => $planId, 'dossier_id' => $dossierId, 'statut' => 'propose'])->get()->getRowArray();
        if ($plan === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        $db->table('plans_action')->where('id', $planId)->update([
            'statut' => 'active',
            'active_par' => auth()->user()->id,
            'date_activation' => $now,
            'updated_at' => $now,
        ]);
        $db->table('taches')->where(['plan_action_id' => $planId, 'statut' => 'proposee'])->update([
            'statut' => 'a_faire',
            'updated_at' => $now,
        ]);
        $db->transComplete();

        (new Audit())->enregistrer('plan_action_active', 'plan_action', $planId, $dossierId, [
            'statut' => 'propose',
        ], [
            'statut' => 'active',
        ]);

        return redirect()->back()->with('success', 'Plan d’action activé.');
    }

    public function modifierTache(int $dossierId, int $tacheId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db = db_connect();
        $tache = $db->table('taches t')
            ->select('t.*, p.dossier_id, p.statut AS plan_statut')
            ->join('plans_action p', 'p.id = t.plan_action_id')
            ->where(['t.id' => $tacheId, 'p.dossier_id' => $dossierId, 'p.statut' => 'active'])
            ->get()
            ->getRowArray();
        if ($tache === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $statut = (string) $this->request->getPost('statut');
        $observation = trim((string) $this->request->getPost('observation'));
        if (! in_array($statut, ['a_faire', 'en_cours', 'realisee', 'abandonnee'], true) || mb_strlen($observation) > 5000) {
            return redirect()->back()->withInput()->with('error', 'Statut ou observation invalide.');
        }

        $now = date('Y-m-d H:i:s');
        if (! $db->table('taches')->where('id', $tacheId)->update([
            'statut' => $statut,
            'date_realisation' => $statut === 'realisee' ? date('Y-m-d') : null,
            'observation' => $observation ?: null,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('La mise à jour de la tâche a échoué.');
        }
        $db->table('echeances')->where('tache_id', $tacheId)->update([
            'statut' => $statut === 'realisee' ? 'realisee' : 'a_venir',
            'updated_at' => $now,
        ]);
        if ($statut === 'realisee' && $db->table('taches')->where(['plan_action_id' => $tache['plan_action_id']])->where('statut !=', 'realisee')->countAllResults() === 0) {
            $db->table('plans_action')->where('id', $tache['plan_action_id'])->update([
                'statut' => 'termine',
                'updated_at' => $now,
            ]);
        }
        (new Audit())->enregistrer('tache_modifiee', 'tache', $tacheId, $dossierId, [
            'statut' => $tache['statut'],
        ], [
            'statut' => $statut,
            'observation' => $observation,
        ]);

        return redirect()->back()->with('success', 'Tâche mise à jour.');
    }

    public function echeance(int $dossierId, int $tacheId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db = db_connect();
        $tache = $db->table('taches t')
            ->select('t.id, t.titre, p.dossier_id, p.diagnostic_id, p.statut AS plan_statut')
            ->join('plans_action p', 'p.id = t.plan_action_id')
            ->where(['t.id' => $tacheId, 'p.dossier_id' => $dossierId, 'p.statut' => 'active'])
            ->get()
            ->getRowArray();
        $date = (string) $this->request->getPost('date_echeance');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($tache === null || $date === '' || $parsed === false || $parsed->format('Y-m-d') !== $date) {
            return redirect()->back()->withInput()->with('error', 'Échéance invalide.');
        }
        if ($db->table('echeances')->where('tache_id', $tacheId)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Cette tâche a déjà une échéance enregistrée.');
        }

        $now = date('Y-m-d H:i:s');
        if (! $db->table('echeances')->insert([
            'dossier_id' => $dossierId,
            'tache_id' => $tacheId,
            'nature' => 'interne_recommandee',
            'type_echeance' => 'tache',
            'libelle' => $tache['titre'],
            'date_echeance' => $date,
            'statut' => 'a_venir',
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('L’échéance n’a pas pu être enregistrée.');
        }
        (new Audit())->enregistrer('echeance_creee', 'echeance', (int) $db->insertID(), $dossierId, null, [
            'tache_id' => $tacheId,
            'date_echeance' => $date,
        ]);

        return redirect()->back()->with('success', 'Échéance enregistrée.');
    }
}
