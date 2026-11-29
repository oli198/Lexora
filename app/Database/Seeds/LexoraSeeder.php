<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Charge toutes les données de référence de LEXORA, dans l'ordre des dépendances.
 *
 * Les règles juridiques, les définitions de faits et le questionnaire de base
 * ne sont pas encore inclus : ils seront ajoutés avec les modules O3 et O4.
 */
class LexoraSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('ReferentielsSeeder');
        $this->call('GrilleRisquesSeeder');
        $this->call('TextesJuridiquesSeeder');
    }
}
