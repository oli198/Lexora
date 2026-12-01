<?php

/**
 * Aides du module Notifications (T2).
 *
 * Chargement : helper('notifications');
 */

use App\Models\NotificationModel;

if (! function_exists('notifications_non_lues')) {
    /**
     * Nombre de notifications internes non lues d'un utilisateur.
     * Utilisable dans n'importe quelle vue (menu, tableau de bord T9...).
     */
    function notifications_non_lues(int $userId): int
    {
        return (new NotificationModel())->compterNonLues($userId);
    }
}

if (! function_exists('notification_est_lue')) {
    function notification_est_lue(string $statut): bool
    {
        return $statut === 'lue';
    }
}

if (! function_exists('notification_type_infos')) {
    /**
     * Libellé et icône d'un type de notification.
     *
     * @return array{libelle: string, icone: string}
     */
    function notification_type_infos(string $type): array
    {
        $types = [
            'echeance'            => ['Échéance à venir', '⏰'],
            'document_manquant'   => ['Document manquant', '📄'],
            'dossier_a_completer' => ['Dossier à compléter', '✎'],
            'risque_eleve'        => ['Risque élevé', '⚠'],
            'action_non_realisee' => ['Action non réalisée', '⏳'],
            'rappel'              => ['Rappel', '🔔'],
            'validation'          => ['Revue juridique', '✔'],
        ];

        [$libelle, $icone] = $types[$type] ?? ['Notification', '🔔'];

        return ['libelle' => $libelle, 'icone' => $icone];
    }
}

if (! function_exists('notification_statut_infos')) {
    /**
     * Libellé et icône d'un statut : le statut n'est jamais transmis par la couleur seule.
     *
     * @return array{libelle: string, icone: string}
     */
    function notification_statut_infos(string $statut): array
    {
        $statuts = [
            'lue'        => ['Lue', '✓'],
            'en_attente' => ['Non lue', '●'],
            'envoyee'    => ['Non lue', '●'],
            'echec'      => ['Échec d’envoi', '⚠'],
        ];

        [$libelle, $icone] = $statuts[$statut] ?? ['Statut inconnu', '?'];

        return ['libelle' => $libelle, 'icone' => $icone];
    }
}
