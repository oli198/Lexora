<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class QuestionnaireBaseSeeder extends Seeder
{
    public function run(): void
    {
        $db = $this->db;
        if ($db->table('questionnaires')->where('code', 'actifs-socle')->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        if (! $db->table('questionnaires')->insert([
            'code' => 'actifs-socle',
            'version' => 1,
            'libelle' => 'Faits généraux sur les actifs',
            'actif' => 1,
            'date_publication' => date('Y-m-d'),
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new \RuntimeException('Impossible de créer le questionnaire de base.');
        }
        $questionnaireId = (int) $db->insertID();

        $definitions = [
            ['code' => 'date_creation', 'libelle' => 'Date de création', 'type_valeur' => 'date'],
            ['code' => 'statut_publication', 'libelle' => 'État de publication', 'type_valeur' => 'enum'],
            ['code' => 'date_premiere_publication', 'libelle' => 'Date de première publication', 'type_valeur' => 'date'],
            ['code' => 'createur_identifie', 'libelle' => 'Les créateurs sont-ils identifiés ?', 'type_valeur' => 'boolean'],
            ['code' => 'preuve_creation_disponible', 'libelle' => 'Une preuve de création est-elle disponible ?', 'type_valeur' => 'boolean'],
        ];

        foreach ($definitions as $definition) {
            $db->table('definitions_faits')->insert([
                ...$definition,
                'portee' => 'actif',
                'origine' => 'question',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $faits = [];
        foreach ($definitions as $definition) {
            $faits[$definition['code']] = $db->table('definitions_faits')
                ->where('code', $definition['code'])
                ->get()
                ->getRowArray()['id'];
        }

        $questions = [
            ['code' => 'date_creation', 'libelle' => 'Quand cet actif a-t-il été créé ?', 'type_question' => 'date', 'fait' => 'date_creation', 'obligatoire' => 1],
            ['code' => 'statut_publication', 'libelle' => 'Quel est son état de publication ?', 'type_question' => 'choix_unique', 'fait' => 'statut_publication', 'obligatoire' => 1],
            ['code' => 'date_premiere_publication', 'libelle' => 'Quelle est la date de première publication ?', 'type_question' => 'date', 'fait' => 'date_premiere_publication', 'obligatoire' => 1],
            ['code' => 'createur_identifie', 'libelle' => 'Les créateurs sont-ils identifiés ?', 'type_question' => 'booleen', 'fait' => 'createur_identifie', 'obligatoire' => 1],
            ['code' => 'preuve_creation_disponible', 'libelle' => 'Une preuve de création est-elle disponible ?', 'type_question' => 'booleen', 'fait' => 'preuve_creation_disponible', 'obligatoire' => 1],
        ];

        $questionIds = [];
        foreach ($questions as $ordre => $question) {
            $db->table('questions')->insert([
                'questionnaire_id' => $questionnaireId,
                'code' => $question['code'],
                'libelle' => $question['libelle'],
                'type_question' => $question['type_question'],
                'definition_fait_id' => $faits[$question['fait']],
                'obligatoire' => $question['obligatoire'],
                'ordre' => $ordre + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $questionIds[$question['code']] = $db->insertID();
        }

        foreach ([
            ['non_publie', 'Non publié'],
            ['divulgue_confidentiel', 'Divulgué sous confidentialité'],
            ['publie', 'Publié'],
            ['inconnu', 'Inconnu'],
        ] as $ordre => [$valeur, $libelle]) {
            $db->table('options_reponse')->insert([
                'question_id' => $questionIds['statut_publication'],
                'valeur' => $valeur,
                'libelle' => $libelle,
                'ordre' => $ordre + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $db->table('conditions_affichage')->insert([
            'question_id' => $questionIds['date_premiere_publication'],
            'groupe' => 1,
            'definition_fait_id' => $faits['statut_publication'],
            'operateur' => 'egal',
            'valeur' => json_encode('publie', JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $db->transComplete();
    }
}
