<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Types de risques, grille de notation 1 à 5 et seuils de niveau (à valider).
 * Rejouable sans danger : ne fait rien si les données sont déjà présentes.
 */
class GrilleRisquesSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('types_risques')->countAllResults() > 0) {
            echo "GrilleRisquesSeeder : données déjà présentes, rien à faire.\n";

            return;
        }

        $instructions = [
            <<<'SQL'
INSERT INTO types_risques (code, libelle, description, created_at) VALUES
('contrefacon',            'Contrefaçon',                         NULL, NOW()),
('plagiat',                'Plagiat',                             NULL, NOW()),
('conflit_droits_anterieurs','Conflit avec des droits antérieurs', NULL, NOW()),
('non_respect_licences',   'Non-respect des licences',            NULL, NOW()),
('exploitation_non_autorisee','Exploitation non autorisée',       NULL, NOW()),
('titularite',             'Risque lié à la titularité',          NULL, NOW()),
('contrats',               'Risque lié aux contrats',             NULL, NOW()),
('divulgation_invention',  'Divulgation d''une invention',        NULL, NOW()),
('echeances',              'Risque lié aux échéances',            NULL, NOW())
SQL,
            <<<'SQL'
INSERT INTO criteres_notation (type_risque_id, axe, niveau, libelle, critere, created_at)
SELECT t.id, g.axe, g.niveau, g.libelle, g.critere, NOW()
FROM types_risques t
CROSS JOIN (
  SELECT 'probabilite' AS axe, 1 AS niveau, 'Très improbable' AS libelle, 'Aucun élément déclaré ne rend la situation plausible.' AS critere
  UNION ALL SELECT 'probabilite', 2, 'Peu probable',   'Un élément isolé et non documenté laisse penser que la situation pourrait se produire.'
  UNION ALL SELECT 'probabilite', 3, 'Possible',       'Un élément déclaré rend la situation plausible, sans vérification.'
  UNION ALL SELECT 'probabilite', 4, 'Probable',       'Plusieurs éléments déclarés ou une lacune documentaire importante rendent la situation probable.'
  UNION ALL SELECT 'probabilite', 5, 'Quasi certaine', 'La situation est déclarée ou démontrée par les pièces du dossier.'
  UNION ALL SELECT 'impact', 1, 'Négligeable', 'Aucune conséquence juridique ou économique identifiée.'
  UNION ALL SELECT 'impact', 2, 'Limité',      'Conséquence corrigeable simplement, sans coût significatif.'
  UNION ALL SELECT 'impact', 3, 'Notable',     'Conséquence nécessitant une régularisation (contrat, démarche, autorisation).'
  UNION ALL SELECT 'impact', 4, 'Important',   'Conséquence pouvant interrompre l''exploitation ou engager une responsabilité.'
  UNION ALL SELECT 'impact', 5, 'Majeur',      'Conséquence pouvant faire perdre un droit essentiel ou engager gravement la responsabilité.'
) g
SQL,
            <<<'SQL'
INSERT INTO seuils_risque (niveau, score_min, score_max) VALUES
('faible', 1, 4), ('modere', 5, 9), ('eleve', 10, 15), ('critique', 16, 25)
SQL,
        ];

        $this->db->transException(true)->transStart();

        try {
            foreach ($instructions as $sql) {
                $this->db->query($sql);
            }
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        echo "GrilleRisquesSeeder : " . count($instructions) . " instructions exécutées.\n";
    }
}
