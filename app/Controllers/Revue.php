<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;
use Throwable;

class Revue extends BaseController
{
    public function admin()
    {
        $db = db_connect();
        $diagnostics = $db->table('diagnostics d')
            ->select('d.id, d.reference, d.dossier_id, d.statut, d.revue_requise, dos.nom AS dossier_nom')
            ->join('dossiers dos', 'dos.id = d.dossier_id')
            ->whereIn('d.statut', ['genere', 'en_revue'])
            ->orderBy('d.date_generation', 'ASC')
            ->get()
            ->getResultArray();
        $diagnostics = array_values(array_filter($diagnostics, static function (array $diagnostic) use ($db): bool {
            $revueRequise = (bool) $diagnostic['revue_requise']
                || $db->table('diagnostic_motifs_revue')->where('diagnostic_id', $diagnostic['id'])->countAllResults() > 0;

            return $revueRequise
                && $db->table('consentements')
                ->where(['dossier_id' => $diagnostic['dossier_id'], 'type' => 'partage_juriste'])
                ->where('retire_le', null)
                ->countAllResults() > 0
                && $db->table('assignations_revue')
                    ->where('diagnostic_id', $diagnostic['id'])
                    ->whereIn('statut', ['en_attente', 'acceptee'])
                    ->countAllResults() === 0;
        }));
            $juristes = $db->table('auth_groups_users agu')
            ->select('u.id, u.username, ai.secret AS email')
            ->join('users u', 'u.id = agu.user_id')
            ->join('auth_identities ai', "ai.user_id = u.id AND ai.type = 'email_password'")
            ->where('agu.group', 'juriste')
            ->orderBy('u.username')
            ->get()
            ->getResultArray();

        return view('revue/admin', ['title' => 'Assignation des revues', 'diagnostics' => $diagnostics, 'juristes' => $juristes]);
    }

    public function file()
    {
        $userId = (int) auth()->user()->id;
        $assignations = db_connect()->table('assignations_revue a')
            ->select('a.*, d.reference AS diagnostic_reference, d.dossier_id, dos.nom AS dossier_nom')
            ->join('diagnostics d', 'd.id = a.diagnostic_id')
            ->join('dossiers dos', 'dos.id = d.dossier_id')
            ->where('a.juriste_id', $userId)
            ->whereIn('a.statut', ['en_attente', 'acceptee'])
            ->orderBy('a.date_assignation', 'DESC')
            ->get()
            ->getResultArray();
        $db = db_connect();
        $assignations = array_values(array_filter($assignations, static fn (array $assignation): bool => $db->table('consentements')
            ->where(['dossier_id' => $assignation['dossier_id'], 'type' => 'partage_juriste'])
            ->where('retire_le', null)
            ->countAllResults() > 0));

        return view('revue/file', ['title' => 'Mes revues', 'assignations' => $assignations]);
    }

    public function demander(int $dossierId, int $diagnosticId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $diagnostic = $db->table('diagnostics')->where(['id' => $diagnosticId, 'dossier_id' => $dossierId])->get()->getRowArray();
        $consentement = $db->table('consentements')
            ->where(['dossier_id' => $dossierId, 'user_id' => auth()->user()->id, 'type' => 'partage_juriste'])
            ->where('retire_le', null)
            ->get()
            ->getRowArray();
        if ($diagnostic === null || ! in_array($diagnostic['statut'], ['genere', 'en_revue'], true) || $consentement === null) {
            return redirect()->back()->with('error', 'Un consentement actif au partage avec un juriste est requis.');
        }

        $db->transException(true)->transBegin();
        try {
            if (! $db->table('diagnostic_motifs_revue')->ignore(true)->insert([
                'diagnostic_id' => $diagnosticId,
                'motif' => 'demande_utilisateur',
            ])) {
                throw new RuntimeException('La demande de revue n’a pas pu être enregistrée.');
            }
            if (! $db->table('diagnostics')->where('id', $diagnosticId)->update([
                'revue_requise' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ])) {
                throw new RuntimeException('Le diagnostic n’a pas pu être marqué comme nécessitant une revue.');
            }
            (new Audit($db))->enregistrer('revue_demandee', 'diagnostic', $diagnosticId, $dossierId, null, [
                'motif' => 'demande_utilisateur',
            ]);
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return redirect()->back()->with('success', 'Demande de revue enregistrée.');
    }

    public function assigner(int $diagnosticId)
    {
        $db = db_connect();
        $diagnostic = $db->table('diagnostics')->where('id', $diagnosticId)->get()->getRowArray();
        $juristeId = (int) $this->request->getPost('juriste_id');
        if ($diagnostic === null
            || ! in_array($diagnostic['statut'], ['genere', 'en_revue'], true)
            || ! $db->table('auth_groups_users')->where(['user_id' => $juristeId, 'group' => 'juriste'])->countAllResults()
            || $db->table('assignations_revue')->where('diagnostic_id', $diagnosticId)->whereIn('statut', ['en_attente', 'acceptee'])->countAllResults() > 0
        ) {
            return redirect()->back()->with('error', 'Diagnostic ou juriste invalide.');
        }
        $consentement = $db->table('consentements')
            ->where(['dossier_id' => $diagnostic['dossier_id'], 'type' => 'partage_juriste'])
            ->where('retire_le', null)
            ->get()
            ->getRowArray();
        if ($consentement === null) {
            return redirect()->back()->with('error', 'Aucun consentement actif au partage n’autorise cette assignation.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        if (! $db->table('assignations_revue')->insert([
            'diagnostic_id' => $diagnosticId,
            'juriste_id' => $juristeId,
            'assigne_par' => auth()->user()->id,
            'statut' => 'en_attente',
            'declaration_conflit' => 'aucun',
            'date_assignation' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            $db->transRollback();
            throw new RuntimeException('L’assignation de revue a échoué.');
        }

        $id = (int) $db->insertID();
        $db->transComplete();
        (new Audit())->enregistrer('revue_assignee', 'assignation_revue', $id, (int) $diagnostic['dossier_id'], null, [
            'diagnostic_id' => $diagnosticId,
            'juriste_id' => $juristeId,
        ]);

        return redirect()->back()->with('success', 'Revue assignée.');
    }

    public function repondreAssignation(int $assignationId)
    {
        $db = db_connect();
        $userId = (int) auth()->user()->id;
        $assignation = $db->table('assignations_revue')
            ->where(['id' => $assignationId, 'juriste_id' => $userId, 'statut' => 'en_attente'])
            ->get()
            ->getRowArray();
        if ($assignation === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $decision = (string) $this->request->getPost('decision');
        $conflit = (string) $this->request->getPost('declaration_conflit');
        $motif = trim((string) $this->request->getPost('motif_conflit'));
        if (! in_array($decision, ['acceptee', 'refusee'], true)
            || ! in_array($conflit, ['aucun', 'declare'], true)
            || ($conflit === 'declare' && $motif === '')
            || ($conflit === 'declare' && $decision !== 'refusee')
        ) {
            return redirect()->back()->withInput()->with('error', 'Un conflit déclaré doit entraîner le refus de cette assignation.');
        }
        if ($decision === 'acceptee') {
            $diagnostic = $db->table('diagnostics')->where('id', $assignation['diagnostic_id'])->get()->getRowArray();
            if ($diagnostic === null || ! $db->table('consentements')
                ->where(['dossier_id' => $diagnostic['dossier_id'], 'type' => 'partage_juriste'])
                ->where('retire_le', null)
                ->countAllResults()
            ) {
                return redirect()->back()->with('error', 'Le consentement au partage a été retiré ; la revue ne peut pas commencer.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        $db->table('assignations_revue')->where('id', $assignationId)->update([
            'statut' => $decision,
            'declaration_conflit' => $conflit,
            'motif_conflit' => $conflit === 'declare' ? $motif : null,
            'date_fin' => $decision === 'refusee' ? $now : null,
            'updated_at' => $now,
        ]);
        if ($decision === 'acceptee') {
            $db->table('diagnostics')->where(['id' => $assignation['diagnostic_id'], 'statut' => 'genere'])->update([
                'statut' => 'en_revue',
                'updated_at' => $now,
            ]);
        }
        $db->transComplete();

        (new Audit())->enregistrer('assignation_' . $decision, 'assignation_revue', $assignationId, null, [
            'statut' => 'en_attente',
        ], [
            'statut' => $decision,
            'declaration_conflit' => $conflit,
        ]);

        return redirect()->to(site_url('juriste/revues'))->with('success', 'Décision d’assignation enregistrée.');
    }

    public function valider(int $diagnosticId)
    {
        $db = db_connect();
        $userId = (int) auth()->user()->id;
        $assignation = $db->table('assignations_revue')
            ->where(['diagnostic_id' => $diagnosticId, 'juriste_id' => $userId, 'statut' => 'acceptee'])
            ->get()
            ->getRowArray();
        if ($assignation === null || $assignation['declaration_conflit'] === 'declare') {
            throw PageNotFoundException::forPageNotFound();
        }

        $decision = (string) $this->request->getPost('decision');
        $observations = trim((string) $this->request->getPost('observations'));
        if (! in_array($decision, ['valide', 'complements_demandes', 'rejete'], true)
            || mb_strlen($observations) > 10000
            || ($decision !== 'valide' && $observations === '')
        ) {
            return redirect()->back()->withInput()->with('error', 'Décision ou commentaire invalide.');
        }

        $diagnostic = $db->table('diagnostics')->where('id', $diagnosticId)->get()->getRowArray();
        if ($diagnostic === null || $diagnostic['statut'] !== 'en_revue') {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $db->table('consentements')
            ->where(['dossier_id' => $diagnostic['dossier_id'], 'type' => 'partage_juriste'])
            ->where('retire_le', null)
            ->countAllResults()
        ) {
            return redirect()->back()->with('error', 'Le consentement au partage a été retiré ; aucune décision ne peut être enregistrée.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        if (! $db->table('validations')->insert([
            'diagnostic_id' => $diagnosticId,
            'juriste_id' => $userId,
            'decision' => $decision,
            'observations' => $observations ?: null,
            'date_decision' => $now,
            'created_at' => $now,
        ])) {
            $db->transRollback();
            throw new RuntimeException('La décision juridique n’a pas été enregistrée.');
        }
        $validationId = (int) $db->insertID();
        if ($observations !== '') {
            $db->table('observations_juridiques')->insert([
                'diagnostic_id' => $diagnosticId,
                'auteur_id' => $userId,
                'texte' => $observations,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        if ($decision === 'valide') {
            $db->table('diagnostics')->where('id', $diagnosticId)->update([
                'statut' => 'valide',
                'updated_at' => $now,
            ]);
        }
        $db->table('assignations_revue')->where('id', $assignation['id'])->update([
            'statut' => 'terminee',
            'date_fin' => $now,
            'updated_at' => $now,
        ]);
        $proprietaireId = (int) $db->table('dossiers')->select('proprietaire_id')->where('id', $diagnostic['dossier_id'])->get()->getRow('proprietaire_id');
        if (! $db->table('notifications')->insert([
            'user_id' => $proprietaireId,
            'dossier_id' => $diagnostic['dossier_id'],
            'type' => 'validation',
            'titre' => 'Revue juridique terminée',
            'message' => 'La revue juridique de votre diagnostic est terminée : ' . $decision . '.',
            'canal' => 'interne',
            'statut' => 'en_attente',
            'cle_deduplication' => 'revue:' . $diagnosticId . ':' . $validationId,
            'date_planifiee' => $now,
            'tentatives' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            $db->transRollback();
            throw new RuntimeException('La notification de fin de revue n’a pas pu être créée.');
        }
        $db->transComplete();

        (new Audit())->enregistrer('decision_juridique', 'diagnostic', $diagnosticId, (int) $diagnostic['dossier_id'], null, [
            'decision' => $decision,
            'juriste_id' => $userId,
        ]);

        return redirect()->to(site_url('juriste/revues'))->with('success', 'Décision juridique enregistrée.');
    }
}
