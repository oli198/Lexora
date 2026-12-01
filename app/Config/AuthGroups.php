<?php

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'utilisateur';

    public array $groups = [
        'admin' => [
            'title'       => 'Administrateur',
            'description' => 'Administration complète de la plateforme.',
        ],
        'juriste' => [
            'title'       => 'Juriste',
            'description' => 'Accès aux dossiers et aux fonctions de revue juridique.',
        ],
        'utilisateur' => [
            'title'       => 'Utilisateur',
            'description' => 'Gestion de ses dossiers et de ses consentements.',
        ],
    ];

    public array $permissions = [
        'admin.access'       => 'Accéder aux fonctions d’administration.',
        'dossiers.read'      => 'Consulter les dossiers autorisés.',
        'dossiers.create'    => 'Créer et modifier ses dossiers.',
        'juridique.review'   => 'Réaliser les revues juridiques.',
        'consentements.manage' => 'Gérer ses propres consentements.',
        'referentiels.gerer' => 'Gérer les référentiels de la plateforme.',
        'journal.consulter'  => 'Consulter le journal d’audit.',
        'utilisateurs.gerer' => 'Gérer les comptes utilisateurs.',
    ];

    public array $matrix = [
        'admin' => [
            'admin.access',
            'dossiers.read',
            'dossiers.create',
            'juridique.review',
            'consentements.manage',
            'referentiels.gerer',
            'journal.consulter',
            'utilisateurs.gerer',
        ],
        'juriste' => [
            'dossiers.read',
            'juridique.review',
        ],
        'utilisateur' => [
            'dossiers.read',
            'dossiers.create',
            'consentements.manage',
        ],
    ];
}
