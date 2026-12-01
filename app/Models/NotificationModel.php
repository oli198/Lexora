<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = ['statut', 'date_lecture'];
    protected $useTimestamps    = false;
    protected $protectFields    = true;

    public function countUnread(int $userId): int
    {
        return db_connect()->table($this->table)
            ->where('user_id', $userId)
            ->where('statut !=', 'lue')
            ->countAllResults();
    }

    public function markReadForUser(int $notificationId, int $userId): bool
    {
        return db_connect()->table($this->table)
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->where('statut !=', 'lue')
            ->update(['statut' => 'lue', 'date_lecture' => date('Y-m-d H:i:s')]);
    }

    public function markAllReadForUser(int $userId): bool
    {
        return db_connect()->table($this->table)
            ->where('user_id', $userId)
            ->where('statut !=', 'lue')
            ->update(['statut' => 'lue', 'date_lecture' => date('Y-m-d H:i:s')]);
    }
}
