<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Notifications internes d'un utilisateur (T2).
 *
 * Ce module LIT les notifications et ne modifie que « statut » et « date_lecture ».
 * La création des notifications appartient à la commande lexora:notifications (O9).
 * Toutes les requêtes sont limitées à l'utilisateur connecté (user_id).
 */
class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['statut', 'date_lecture'];
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /** Filtres acceptés dans l'URL (?filtre=...). */
    public const FILTRES = ['toutes', 'non_lues', 'lues'];

    /**
     * Restreint la requête aux notifications internes de l'utilisateur, selon le filtre.
     * Une notification est « non lue » tant que son statut n'est pas « lue ».
     */
    private function limiterA(int $userId, string $filtre): static
    {
        $this->where('user_id', $userId)->where('canal', 'interne');

        if ($filtre === 'non_lues') {
            $this->where('statut !=', 'lue');
        } elseif ($filtre === 'lues') {
            $this->where('statut', 'lue');
        }

        return $this;
    }

    /**
     * Prépare la liste (les plus récentes d'abord). À terminer par ->paginate().
     */
    public function pourUtilisateur(int $userId, string $filtre = 'toutes'): static
    {
        return $this->limiterA($userId, $filtre)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC');
    }

    public function compter(int $userId, string $filtre = 'toutes'): int
    {
        return $this->limiterA($userId, $filtre)->countAllResults();
    }

    public function compterNonLues(int $userId): int
    {
        return $this->compter($userId, 'non_lues');
    }

    /**
     * Une notification d'autrui (ou inexistante) renvoie null : le contrôleur répond alors 404.
     *
     * @return array<string, mixed>|null
     */
    public function trouverPourUtilisateur(int $id, int $userId): ?array
    {
        $notification = $this->where('user_id', $userId)
            ->where('canal', 'interne')
            ->where('id', $id)
            ->first();

        return $notification ?: null;
    }

    public function marquerLue(int $id, int $userId): bool
    {
        return $this->where('user_id', $userId)
            ->where('canal', 'interne')
            ->where('statut !=', 'lue')
            ->update($id, [
                'statut'       => 'lue',
                'date_lecture' => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * @return int Nombre de notifications qui viennent d'être marquées comme lues.
     */
    public function toutMarquerLues(int $userId): int
    {
        $this->where('user_id', $userId)
            ->where('canal', 'interne')
            ->where('statut !=', 'lue')
            ->update(null, [
                'statut'       => 'lue',
                'date_lecture' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows();
    }
}
