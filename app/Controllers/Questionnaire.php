<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use App\Libraries\ConditionsAffichage;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Questionnaire extends BaseController
{
    public function afficher(int $dossierId, int $actifId)
    {
        $this->verifierActif($dossierId, $actifId);

        $db = db_connect();
        $questionnaire = $db->table('questionnaires')
            ->where('actif', 1)
            ->orderBy('version', 'DESC')
            ->get()
            ->getRowArray();
        if ($questionnaire === null) {
            throw PageNotFoundException::forPageNotFound('Aucun questionnaire actif.');
        }

        $questions = $db->table('questions q')
            ->select('q.*, d.code AS fait_code')
            ->join('definitions_faits d', 'd.id = q.definition_fait_id')
            ->where('q.questionnaire_id', $questionnaire['id'])
            ->orderBy('q.ordre')
            ->get()
            ->getResultArray();
        foreach ($questions as &$question) {
            $question['options'] = $db->table('options_reponse')
                ->where('question_id', $question['id'])
                ->orderBy('ordre')
                ->get()
                ->getResultArray();
            $question['conditions'] = $db->table('conditions_affichage')
                ->where('question_id', $question['id'])
                ->get()
                ->getResultArray();
        }
        unset($question);

        $reponses = $db->table('reponses')
            ->where(['dossier_id' => $dossierId, 'actif_id' => $actifId])
            ->get()
            ->getResultArray();
        $parFait = [];
        foreach ($reponses as $reponse) {
            $parFait[$reponse['definition_fait_id']] = $reponse;
        }
        $faits = [];
        foreach ($parFait as $definitionId => $reponse) {
            $faits[(int) $definitionId] = [
                'etat' => $reponse['etat'],
                'valeur' => json_decode($reponse['valeur'] ?? 'null', true),
            ];
        }
        $conditions = new ConditionsAffichage();
        foreach ($questions as &$question) {
            $question['visible'] = $conditions->estVisible($question['conditions'], $faits);
            if (! $question['visible']) {
                unset($faits[(int) $question['definition_fait_id']]);
            }
        }
        unset($question);

        return view('questionnaire/actif', [
            'title' => 'Questionnaire de l’actif',
            'dossierId' => $dossierId,
            'actifId' => $actifId,
            'questionnaire' => $questionnaire,
            'questions' => $questions,
            'reponses' => $parFait,
        ]);
    }

    public function enregistrer(int $dossierId, int $actifId)
    {
        $this->verifierActif($dossierId, $actifId);
        $db = db_connect();
        $questionnaire = $db->table('questionnaires')
            ->where('actif', 1)
            ->orderBy('version', 'DESC')
            ->get()
            ->getRowArray();
        if ($questionnaire === null) {
            throw PageNotFoundException::forPageNotFound('Aucun questionnaire actif.');
        }
        $questions = $db->table('questions q')
            ->select('q.*, d.type_valeur')
            ->join('definitions_faits d', 'd.id = q.definition_fait_id')
            ->where('q.questionnaire_id', $questionnaire['id'])
            ->orderBy('q.ordre')
            ->get()
            ->getResultArray();
        $conditionsParQuestion = [];
        foreach ($questions as $question) {
            $conditionsParQuestion[$question['id']] = $db->table('conditions_affichage')
                ->where('question_id', $question['id'])
                ->get()
                ->getResultArray();
        }
        $submitted = (array) $this->request->getPost('reponses');
        $now = date('Y-m-d H:i:s');
        $userId = (int) auth()->user()->id;
        $writes = [];
        $faits = [];

        foreach ($db->table('reponses')
            ->where(['dossier_id' => $dossierId, 'actif_id' => $actifId])
            ->get()
            ->getResultArray() as $existingAnswer) {
            $faits[(int) $existingAnswer['definition_fait_id']] = [
                'etat' => $existingAnswer['etat'],
                'valeur' => json_decode($existingAnswer['valeur'] ?? 'null', true),
            ];
        }

        foreach ($questions as $question) {
            $input = $submitted[$question['id']] ?? null;
            if (! is_array($input)) {
                continue;
            }

            $etat = (string) ($input['etat'] ?? 'ne_sait_pas');
            if (! in_array($etat, ['repondu', 'ne_sait_pas', 'non_applicable'], true)) {
                return redirect()->back()->withInput()->with('error', 'État de réponse invalide.');
            }

            $value = null;
            if ($etat === 'repondu') {
                $raw = $input['valeur'] ?? null;
                if ($raw === null || $raw === '') {
                    return redirect()->back()->withInput()->with('error', 'Une réponse est requise pour cet état.');
                }
                $value = $this->normaliserValeur($question, $raw);
                if ($value === null) {
                    return redirect()->back()->withInput()->with('error', 'Une valeur de réponse est invalide.');
                }
            }

            $data = [
                'dossier_id' => $dossierId,
                'actif_id' => $actifId,
                'question_id' => $question['id'],
                'definition_fait_id' => $question['definition_fait_id'],
                'etat' => $etat,
                'valeur' => $value === null ? null : json_encode($value, JSON_THROW_ON_ERROR),
                'provenance' => 'declare',
                'document_id' => null,
                'verifie_par' => null,
                'date_verification' => null,
                'saisi_par' => $userId,
                'updated_at' => $now,
            ];
            $writes[(int) $question['id']] = $data;
            $faits[(int) $question['definition_fait_id']] = [
                'etat' => $etat,
                'valeur' => $value,
            ];
        }

        $conditions = new ConditionsAffichage();
        foreach ($questions as $question) {
            if (! $conditions->estVisible(
                $conditionsParQuestion[$question['id']],
                $faits,
            )) {
                unset($writes[(int) $question['id']], $faits[(int) $question['definition_fait_id']]);
            }
        }

        $db->transException(true)->transStart();
        foreach ($writes as $questionId => $data) {
            $where = [
                'dossier_id' => $data['dossier_id'],
                'actif_cle' => $actifId,
                'definition_fait_id' => $data['definition_fait_id'],
            ];
            $existing = $db->table('reponses')->where($where)->get()->getRowArray();
            if ($existing === null) {
                $data['created_at'] = $now;
                if (! $db->table('reponses')->insert($data)) {
                    throw new RuntimeException('L’enregistrement d’une réponse a échoué.');
                }
            } elseif (! $db->table('reponses')->where('id', $existing['id'])->update($data)) {
                throw new RuntimeException('La mise à jour d’une réponse a échoué.');
            }
        }
        $db->transComplete();

        (new Audit())->enregistrer('questionnaire_enregistre', 'actif', $actifId, $dossierId, null, [
            'questionnaire_id' => $questions[0]['questionnaire_id'] ?? null,
            'nombre_reponses' => count($writes),
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/actifs/{$actifId}/questionnaire"))
            ->with('success', 'Réponses enregistrées.');
    }

    /**
     * @param array<string, mixed> $question
     */
    private function normaliserValeur(array $question, mixed $raw): mixed
    {
        return match ($question['type_question']) {
            'booleen' => in_array((string) $raw, ['0', '1'], true) ? (int) $raw : null,
            'choix_unique' => $this->optionExiste((int) $question['id'], (string) $raw) ? (string) $raw : null,
            'choix_multiple' => $this->normaliserChoixMultiples((int) $question['id'], $raw),
            'date' => is_string($raw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1
                && \DateTimeImmutable::createFromFormat('!Y-m-d', $raw)?->format('Y-m-d') === $raw ? $raw : null,
            'nombre' => is_numeric($raw) ? (float) $raw : null,
            'texte' => is_string($raw) && mb_strlen($raw) <= 5000 ? trim($raw) : null,
            default => null,
        };
    }

    private function optionExiste(int $questionId, string $value): bool
    {
        return db_connect()->table('options_reponse')
            ->where(['question_id' => $questionId, 'valeur' => $value])
            ->countAllResults() > 0;
    }

    private function normaliserChoixMultiples(int $questionId, mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }
        foreach ($raw as $value) {
            if (! is_string($value) || ! $this->optionExiste($questionId, $value)) {
                return null;
            }
        }

        return array_values(array_unique($raw));
    }

    private function verifierActif(int $dossierId, int $actifId): void
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null
            || ! db_connect()->table('actifs')->where(['id' => $actifId, 'dossier_id' => $dossierId])->countAllResults()
        ) {
            throw PageNotFoundException::forPageNotFound();
        }
    }
}
