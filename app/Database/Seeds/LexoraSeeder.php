<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Charge toutes les données de référence de LEXORA, dans l'ordre des dépendances.
 *
 * Les règles juridiques ne sont pas activées par défaut : elles doivent être
 * validées juridiquement avant qu'un diagnostic puisse être produit.
 */
class LexoraSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('ReferentielsSeeder');
        $this->call('GrilleRisquesSeeder');
        $this->call('TextesJuridiquesSeeder');
        $this->call('QuestionnaireBaseSeeder');
    }
}
