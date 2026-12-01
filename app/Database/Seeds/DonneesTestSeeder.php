<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Ajoute un jeu cohérent de 250 enregistrements métier fictifs.
 */
class DonneesTestSeeder extends Seeder
{
    private const TARGET_TOTAL = 250;
    private const DOSSIER_COUNT = 20;
    private const ASSET_COUNT = 70;
    private const PARTY_COUNT = 70;
    private const TEST_EMAIL = 'utilisateur@lexora.local';
    private const REFERENCE_PREFIX = 'T250-LEXORA-';

    public function run(): void
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('DonneesTestSeeder est interdit en production.');
        }

        $existing = $this->findTestDossiers();
        if ($existing !== []) {
            $counts = $this->countTestRecords(array_column($existing, 'id'));
            if ($counts !== $this->expectedCounts()) {
                throw new RuntimeException(
                    'Un jeu de données T250 incomplet existe déjà. Aucune donnée n’a été modifiée; vérifiez la base avant toute action.'
                );
            }

            echo "Jeu T250 déjà présent : aucune donnée ajoutée (250 enregistrements vérifiés).\n";

            return;
        }

        $ownerId = $this->findTestOwnerId();
        $jurisdictionId = $this->findRequiredId('juridictions', 'code', 'MG');
        $categoryIds = $this->findActiveCategoryIds();
        $roleIds = $this->findRoleIds();
        $now = date('Y-m-d H:i:s');

        $this->db->transException(true);
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction des données de test.');
        }

        try {
            $dossierIds = [];
            $counts = [
                'dossiers' => 0,
                'dossier_historique_statuts' => 0,
                'actifs' => 0,
                'parties' => 0,
                'actif_parties' => 0,
            ];

            for ($i = 1; $i <= self::DOSSIER_COUNT; $i++) {
                $reference = self::REFERENCE_PREFIX . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                $this->insert('dossiers', [
                    'reference' => $reference,
                    'proprietaire_id' => $ownerId,
                    'organisation_id' => null,
                    'juridiction_id' => $jurisdictionId,
                    'nom' => sprintf('Projet fictif %02d — créations numériques', $i),
                    'description' => 'Dossier de démonstration utilisant exclusivement des données inventées.',
                    'nature_creations' => 'Identité visuelle, contenus et logiciel fictifs',
                    'objectifs' => 'Tester le recensement des actifs et des personnes contributrices.',
                    'secteur_activite' => 'Projet de démonstration',
                    'statut' => 'brouillon',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $dossierId = (int) $this->db->insertID();
                $dossierIds[] = $dossierId;
                $counts['dossiers']++;

                $this->insert('dossier_historique_statuts', [
                    'dossier_id' => $dossierId,
                    'ancien_statut' => null,
                    'nouveau_statut' => 'brouillon',
                    'motif' => 'Création du dossier de démonstration T250',
                    'change_par' => $ownerId,
                    'date_changement' => $now,
                ]);
                $counts['dossier_historique_statuts']++;
            }

            for ($i = 1; $i <= self::ASSET_COUNT; $i++) {
                $dossierId = $dossierIds[($i - 1) % self::DOSSIER_COUNT];
                $assetDate = date('Y-m-d', strtotime('-' . ($i % 45) . ' days'));

                $this->insert('actifs', [
                    'dossier_id' => $dossierId,
                    'categorie_id' => $categoryIds[($i - 1) % count($categoryIds)],
                    'nom' => sprintf('Création fictive %03d', $i),
                    'description' => 'Actif inventé pour vérifier les parcours de démonstration.',
                    'niveau_confidentialite' => 'standard',
                    'date_creation' => $assetDate,
                    'precision_date' => 'exacte',
                    'statut_publication' => 'non_publie',
                    'date_premiere_publication' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $assetId = (int) $this->db->insertID();
                $counts['actifs']++;

                $this->insert('parties', [
                    'dossier_id' => $dossierId,
                    'type_partie' => 'morale',
                    'nom' => sprintf('Organisation fictive %03d', $i),
                    'prenom' => null,
                    'email' => null,
                    'telephone' => null,
                    'adresse' => null,
                    'notes' => 'Entité de démonstration sans identité ni coordonnées réelles.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $partyId = (int) $this->db->insertID();
                $counts['parties']++;

                $this->insert('actif_parties', [
                    'dossier_id' => $dossierId,
                    'actif_id' => $assetId,
                    'partie_id' => $partyId,
                    'role_id' => $roleIds[($i - 1) % count($roleIds)],
                    'lien_emploi' => ['prestataire', 'independant', 'collaboration'][($i - 1) % 3],
                    'contrat_id' => null,
                    'observations' => 'Lien fictif créé pour les tests.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $counts['actif_parties']++;
            }

            if (array_sum($counts) !== self::TARGET_TOTAL) {
                throw new RuntimeException('Le seeder n’a pas préparé exactement 250 enregistrements.');
            }

            $verifiedCounts = $this->countTestRecords($dossierIds);
            if ($verifiedCounts !== $this->expectedCounts()) {
                throw new RuntimeException('La vérification des enregistrements T250 a échoué.');
            }

            if (! $this->db->transCommit()) {
                throw new RuntimeException('La validation de la transaction des données de test a échoué.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        foreach ($counts as $table => $count) {
            echo "{$table} : {$count}\n";
        }
        echo 'Total ajouté : ' . array_sum($counts) . "\n";
    }

    /**
     * @return list<array{id: int|string}>
     */
    private function findTestDossiers(): array
    {
        $references = [];
        for ($i = 1; $i <= self::DOSSIER_COUNT; $i++) {
            $references[] = self::REFERENCE_PREFIX . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
        }

        return $this->db->table('dossiers')
            ->select('id')
            ->whereIn('reference', $references)
            ->get()
            ->getResultArray();
    }

    /**
     * @param list<int|string> $dossierIds
     * @return array<string, int>
     */
    private function countTestRecords(array $dossierIds): array
    {
        if ($dossierIds === []) {
            return array_fill_keys(array_keys($this->expectedCounts()), 0);
        }

        $counts = [];
        foreach (array_keys($this->expectedCounts()) as $table) {
            $builder = $this->db->table($table);
            $builder = $table === 'dossiers'
                ? $builder->whereIn('id', $dossierIds)
                : $builder->whereIn('dossier_id', $dossierIds);
            $counts[$table] = (int) $builder->countAllResults();
        }

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private function expectedCounts(): array
    {
        return [
            'dossiers' => self::DOSSIER_COUNT,
            'dossier_historique_statuts' => self::DOSSIER_COUNT,
            'actifs' => self::ASSET_COUNT,
            'parties' => self::PARTY_COUNT,
            'actif_parties' => self::ASSET_COUNT,
        ];
    }

    private function findTestOwnerId(): int
    {
        $user = auth()->getProvider()->findByCredentials(['email' => self::TEST_EMAIL]);
        if ($user === null || ! $user->inGroup('utilisateur')) {
            throw new RuntimeException(
                'Le compte de test utilisateur@lexora.local (groupe utilisateur) est requis. Aucun compte n’a été créé.'
            );
        }

        return (int) $user->id;
    }

    private function findRequiredId(string $table, string $column, string $value): int
    {
        $row = $this->db->table($table)
            ->select('id')
            ->where($column, $value)
            ->get()
            ->getRowArray();

        if ($row === null) {
            throw new RuntimeException("Référentiel manquant : {$table}.{$column}={$value}.");
        }

        return (int) $row['id'];
    }

    /**
     * @return list<int>
     */
    private function findActiveCategoryIds(): array
    {
        $rows = $this->db->table('categories_actifs')
            ->select('id')
            ->where('actif', 1)
            ->orderBy('ordre')
            ->get()
            ->getResultArray();
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);

        if ($ids === []) {
            throw new RuntimeException('Aucune catégorie active n’est disponible pour les actifs de test.');
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    private function findRoleIds(): array
    {
        $rows = $this->db->table('roles_parties')
            ->select('id')
            ->whereIn('code', ['auteur', 'contributeur', 'prestataire'])
            ->orderBy('code')
            ->get()
            ->getResultArray();
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);

        if (count($ids) !== 3) {
            throw new RuntimeException('Les rôles de démonstration requis sont absents des référentiels.');
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insert(string $table, array $data): void
    {
        if (! $this->db->table($table)->insert($data)) {
            throw new RuntimeException("Insertion refusée dans {$table}.");
        }
    }
}
