<?php

namespace App\Libraries\Notifications;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Crée la notification interne d'une échéance, avec les MÊMES règles que la commande
 * lexora:notifications (app/Commands/GenererNotifications.php) :
 *  - seulement si l'échéance est à venir, notifiée ou dépassée, et au plus tard dans 30 jours ;
 *  - type « echeance » (à venir) ou « action_non_realisee » (dépassée) ;
 *  - clé de déduplication « echeance:ID:AAAA-MM-JJ » : une notification par échéance et par jour,
 *    donc la commande planifiée et cette classe ne créent jamais de doublon.
 *
 * À appeler dans une transaction ouverte par l'appelant.
 */
class GenerateurNotifications
{
    public const HORIZON_JOURS = 30;

    /** Type d'échéance => type d'alerte des préférences (les autres types n'ont pas de réglage). */
    private const TYPE_ALERTE = [
        'renouvellement'     => 'renouvellement',
        'annuite'            => 'renouvellement',
        'expiration_licence' => 'expiration_licence',
        'expiration_contrat' => 'expiration_licence',
        'tache'              => 'tache',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array<string, mixed> $echeance Ligne de la table echeances (id, dossier_id, libelle, date_echeance, statut)
     *
     * @return bool true si une notification a été créée, false sinon (hors horizon, déjà notifiée, etc.)
     */
    public function pourEcheance(array $echeance, int $proprietaireId): bool
    {
        if (! in_array($echeance['statut'], ['a_venir', 'notifiee', 'depassee'], true)) {
            return false;
        }

        // Préférences de l'utilisateur (T4) : alerte désactivée ou délai personnalisé.
        $horizon  = self::HORIZON_JOURS;
        $typeAlerte = self::TYPE_ALERTE[$echeance['type_echeance'] ?? ''] ?? null;
        if ($typeAlerte !== null) {
            $pref = $this->db->table('preferences_notification')
                ->where(['user_id' => $proprietaireId, 'type_alerte' => $typeAlerte])
                ->get()->getRowArray();
            if ($pref !== null) {
                if ((int) $pref['actif'] === 0) {
                    return false;
                }
                if ($pref['canal'] === 'email') {
                    return false; // alerte par e-mail uniquement : l'envoi e-mail n'existe pas encore
                }
                $horizon = (int) $pref['jours_avant'];
            }
        }

        $aujourdhui = date('Y-m-d');
        $limite     = date('Y-m-d', strtotime('+' . $horizon . ' days'));

        if ($echeance['date_echeance'] > $limite) {
            return false;
        }

        $depassee      = $echeance['date_echeance'] < $aujourdhui;
        $deduplication = 'echeance:' . $echeance['id'] . ':' . $aujourdhui;

        if ($this->db->table('notifications')->where('cle_deduplication', $deduplication)->countAllResults() > 0) {
            return false;
        }

        $maintenant = date('Y-m-d H:i:s');

        $inseree = $this->db->table('notifications')->insert([
            'user_id'           => $proprietaireId,
            'dossier_id'        => $echeance['dossier_id'],
            'echeance_id'       => $echeance['id'],
            'type'              => $depassee ? 'action_non_realisee' : 'echeance',
            'titre'             => $depassee ? 'Échéance dépassée' : 'Échéance à venir',
            'message'           => $echeance['libelle'] . ' — ' . $echeance['date_echeance'],
            'canal'             => 'interne',
            'statut'            => 'en_attente',
            'cle_deduplication' => $deduplication,
            'date_planifiee'    => $maintenant,
            'tentatives'        => 0,
            'created_at'        => $maintenant,
            'updated_at'        => $maintenant,
        ]);

        if (! $inseree) {
            throw new RuntimeException('La notification de l’échéance n’a pas pu être créée.');
        }

        $this->db->table('echeances')->where('id', $echeance['id'])->update([
            'statut'     => $depassee ? 'depassee' : 'notifiee',
            'updated_at' => $maintenant,
        ]);

        return true;
    }
}