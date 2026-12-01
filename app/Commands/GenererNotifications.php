<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class GenererNotifications extends BaseCommand
{
    protected $group = 'Lexora';
    protected $name = 'lexora:notifications';
    protected $description = 'Génère les notifications internes des échéances.';

    public function run(array $params)
    {
        $db = db_connect();
        $today = date('Y-m-d');
        $preferences = [];
        foreach ($db->table('preferences_notification')->get()->getResultArray() as $preference) {
            $preferences[(int) $preference['user_id']][$preference['type_alerte']] = $preference;
        }
        $maxDays = 30;
        foreach ($preferences as $userPreferences) {
            foreach ($userPreferences as $preference) {
                if ((int) $preference['actif'] === 1) {
                    $maxDays = max($maxDays, (int) $preference['jours_avant']);
                }
            }
        }
        $limit = date('Y-m-d', strtotime('+' . $maxDays . ' days'));
        $echeances = $db->table('echeances e')
            ->select('e.*, d.proprietaire_id')
            ->join('dossiers d', 'd.id = e.dossier_id')
            ->whereIn('e.statut', ['a_venir', 'notifiee', 'depassee'])
            ->where('e.date_echeance <=', $limit)
            ->where('d.deleted_at', null)
            ->get()
            ->getResultArray();

        $created = 0;
        $skippedEmail = 0;
        foreach ($echeances as $echeance) {
            $preferenceType = match ($echeance['type_echeance']) {
                'renouvellement', 'annuite' => 'renouvellement',
                'expiration_licence', 'expiration_contrat' => 'expiration_licence',
                'tache' => 'tache',
                default => null,
            };
            $preference = $preferenceType === null
                ? ['actif' => 1, 'jours_avant' => 30, 'canal' => 'interne']
                : ($preferences[(int) $echeance['proprietaire_id']][$preferenceType]
                    ?? ['actif' => 1, 'jours_avant' => 30, 'canal' => 'interne']);
            $now = date('Y-m-d H:i:s');
            if ($echeance['date_echeance'] < $today) {
                $db->table('echeances')->where('id', $echeance['id'])->update([
                    'statut' => 'depassee',
                    'updated_at' => $now,
                ]);
            }
            if ((int) $preference['actif'] !== 1) {
                continue;
            }
            $daysUntil = (int) floor((strtotime($echeance['date_echeance']) - strtotime($today)) / 86400);
            if ($daysUntil > (int) $preference['jours_avant']) {
                continue;
            }
            if ($preference['canal'] === 'email') {
                $skippedEmail++;
                continue;
            }

            $type = $echeance['date_echeance'] < $today ? 'action_non_realisee' : 'echeance';
            $deduplication = 'echeance:' . $echeance['id'] . ':' . $today;
            if ($db->table('notifications')->where('cle_deduplication', $deduplication)->countAllResults() > 0) {
                continue;
            }

            $db->transException(true)->transStart();
            if (! $db->table('notifications')->insert([
                'user_id' => $echeance['proprietaire_id'],
                'dossier_id' => $echeance['dossier_id'],
                'echeance_id' => $echeance['id'],
                'type' => $type,
                'titre' => $type === 'echeance' ? 'Échéance à venir' : 'Échéance dépassée',
                'message' => $echeance['libelle'] . ' — ' . $echeance['date_echeance'],
                'canal' => 'interne',
                'statut' => 'en_attente',
                'cle_deduplication' => $deduplication,
                'date_planifiee' => $now,
                'tentatives' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Une notification d’échéance n’a pas pu être créée.');
            }
            if ($echeance['date_echeance'] >= $today) {
                $db->table('echeances')->where('id', $echeance['id'])->update(['statut' => 'notifiee', 'updated_at' => $now]);
            }
            $db->transComplete();
            $created++;
        }

        CLI::write("Notifications créées : {$created}");
        if ($skippedEmail > 0) {
            CLI::write("Alertes configurées uniquement par e-mail non envoyées : {$skippedEmail}", 'yellow');
        }
    }
}
