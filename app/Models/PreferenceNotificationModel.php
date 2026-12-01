<?php

namespace App\Models;

use CodeIgniter\Model;

class PreferenceNotificationModel extends Model
{
    protected $table         = 'preferences_notification';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'type_alerte', 'jours_avant', 'canal', 'actif'];
    protected $useTimestamps = true;
}
