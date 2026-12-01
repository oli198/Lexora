<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class AccesDossier
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function trouverDossierProprietaire(int $dossierId): ?array
    {
        $userId = auth()->user()?->id;
        if ($userId === null) {
            return null;
        }

        $dossier = $this->db->table('dossiers')
            ->where('id', $dossierId)
            ->where('proprietaire_id', $userId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return $dossier ?: null;
    }
}
