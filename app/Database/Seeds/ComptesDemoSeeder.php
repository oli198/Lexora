<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

/**
 * Comptes de démonstration (développement uniquement). Nécessite les migrations de Shield.
 */
class ComptesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (ENVIRONMENT === 'production') {
            echo "Refusé : comptes de démonstration interdits en production.\n";

            return;
        }

        $comptes = [
            ['username' => 'admin',   'email' => 'admin@lexora.local',       'groupe' => 'admin'],
            ['username' => 'juriste', 'email' => 'juriste@lexora.local',     'groupe' => 'juriste'],
            ['username' => 'membre',  'email' => 'utilisateur@lexora.local', 'groupe' => 'utilisateur'],
        ];

        $users = auth()->getProvider();

        foreach ($comptes as $c) {
            if ($users->findByCredentials(['email' => $c['email']]) !== null) {
                echo "Existe déjà : {$c['email']}\n";

                continue;
            }

            $user = new User([
                'username' => $c['username'],
                'email'    => $c['email'],
                'password' => 'Lexora#2026demo',
            ]);
            $users->save($user);

            $user = $users->findById($users->getInsertID());
            $user->activate();
            $user->addGroup($c['groupe']);

            echo "Créé : {$c['email']} ({$c['groupe']})\n";
        }
    }
}
