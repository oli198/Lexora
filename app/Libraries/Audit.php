<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

class Audit
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Append a single audit event. Changes to journal_audit must go through this library.
     *
     * @param array<string, mixed>|null $ancien
     * @param array<string, mixed>|null $nouveau
     */
    public function enregistrer(
        string $action,
        string $entite,
        ?int $entiteId = null,
        ?int $dossierId = null,
        ?array $ancien = null,
        ?array $nouveau = null,
    ): void {
        if ($action === '' || mb_strlen($action) > 60 || $entite === '' || mb_strlen($entite) > 60) {
            throw new InvalidArgumentException('L’action et l’entité d’audit doivent contenir entre 1 et 60 caractères.');
        }

        $user = auth()->user();
        $ip   = service('request')->getIPAddress();
        $ipBin = $ip !== '' ? inet_pton($ip) : false;

        $row = [
            'user_id'    => $user?->id,
            'dossier_id' => $dossierId,
            'action'     => $action,
            'entite'     => $entite,
            'entite_id'  => $entiteId,
            'ancien'     => $ancien === null ? null : json_encode($ancien, JSON_THROW_ON_ERROR),
            'nouveau'    => $nouveau === null ? null : json_encode($nouveau, JSON_THROW_ON_ERROR),
            'adresse_ip' => $ipBin === false ? null : $ipBin,
            'user_agent' => mb_substr((string) service('request')->getUserAgent(), 0, 255),
        ];

        if (! $this->db->table('journal_audit')->insert($row)) {
            $error = $this->db->error();
            throw new RuntimeException('Échec de l’écriture du journal d’audit : ' . ($error['message'] ?? 'erreur inconnue'));
        }
    }
}
