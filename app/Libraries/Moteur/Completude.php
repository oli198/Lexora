<?php

namespace App\Libraries\Moteur;

use App\Libraries\ConditionsAffichage;
use App\Libraries\Audit;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class Completude
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{statut: string, manquants: list<array{actif: string, question: string}>}
     */
    public function calculer(int $dossierId): array
    {
        $dossier = $this->db->table('dossiers')->where('id', $dossierId)->get()->getRowArray();
        if ($dossier === null) {
            throw new RuntimeException('Dossier introuvable.');
        }

        $assets = $this->db->table('actifs')
            ->where(['dossier_id' => $dossierId, 'deleted_at' => null])
            ->get()
            ->getResultArray();
        $questionnaire = $this->db->table('questionnaires')
            ->where('actif', 1)
            ->orderBy('version', 'DESC')
            ->get()
            ->getRowArray();
        $manquants = [];

        if ($assets === []) {
            $manquants[] = ['actif' => 'Dossier', 'question' => 'Déclarer au moins un actif.'];
        } elseif ($questionnaire !== null) {
            $questions = $this->db->table('questions')
                ->where(['questionnaire_id' => $questionnaire['id'], 'obligatoire' => 1])
                ->orderBy('ordre')
                ->get()
                ->getResultArray();
            $conditionsByQuestion = [];
            foreach ($questions as $question) {
                $conditionsByQuestion[$question['id']] = $this->db->table('conditions_affichage')
                    ->where('question_id', $question['id'])
                    ->get()
                    ->getResultArray();
            }

            foreach ($assets as $asset) {
                $answers = $this->db->table('reponses')
                    ->where(['dossier_id' => $dossierId, 'actif_id' => $asset['id']])
                    ->get()
                    ->getResultArray();
                $byFact = [];
                foreach ($answers as $answer) {
                    $byFact[(int) $answer['definition_fait_id']] = [
                        'etat' => $answer['etat'],
                        'valeur' => json_decode($answer['valeur'] ?? 'null', true),
                    ];
                }

                $conditions = new ConditionsAffichage();
                foreach ($questions as $question) {
                    if (! $conditions->estVisible($conditionsByQuestion[$question['id']], $byFact)) {
                        unset($byFact[(int) $question['definition_fait_id']]);
                        continue;
                    }

                    $answer = $byFact[(int) $question['definition_fait_id']] ?? null;
                    if ($answer === null || $answer['etat'] === 'ne_sait_pas') {
                        $manquants[] = [
                            'actif' => $asset['nom'],
                            'question' => $question['libelle'],
                        ];
                    }
                }
            }
        } else {
            $manquants[] = ['actif' => 'Dossier', 'question' => 'Aucun questionnaire actif n’est configuré.'];
        }

        return [
            'statut' => $manquants === [] ? 'pret_pour_analyse' : 'a_completer',
            'manquants' => $manquants,
        ];
    }

    public function enregistrerStatut(int $dossierId, string $statut): void
    {
        if (! in_array($statut, ['pret_pour_analyse', 'a_completer'], true)) {
            throw new RuntimeException('Statut de complétude invalide.');
        }

        $dossier = $this->db->table('dossiers')->where('id', $dossierId)->get()->getRowArray();
        if ($dossier === null) {
            throw new RuntimeException('Dossier introuvable.');
        }
        if ($dossier['statut'] === $statut) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();
        if (! $this->db->table('dossiers')->where('id', $dossierId)->update([
            'statut' => $statut,
            'updated_at' => $now,
        ])) {
            throw new RuntimeException('La mise à jour de la complétude du dossier a échoué.');
        }
        if (! $this->db->table('dossier_historique_statuts')->insert([
            'dossier_id' => $dossierId,
            'ancien_statut' => $dossier['statut'],
            'nouveau_statut' => $statut,
            'motif' => $statut === 'pret_pour_analyse' ? 'Vérification de complétude réussie' : 'Informations essentielles manquantes',
            'change_par' => auth()->user()->id,
            'date_changement' => $now,
        ])) {
            throw new RuntimeException('L’historique du changement de statut n’a pas été enregistré.');
        }
        $this->db->transComplete();

        (new Audit($this->db))->enregistrer('statut_modifie', 'dossier', $dossierId, $dossierId, [
            'statut' => $dossier['statut'],
        ], [
            'statut' => $statut,
        ]);
    }
}
