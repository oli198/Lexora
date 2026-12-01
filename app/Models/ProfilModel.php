<?php

namespace App\Models;

use CodeIgniter\Model;

class ProfilModel extends Model
{
    protected $table         = 'profils';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id', 'type_profil', 'nom', 'prenom', 'telephone',
        'secteur_activite', 'juridiction_id', 'langue',
    ];
    protected $useTimestamps = true;
}
