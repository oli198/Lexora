<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonneModel extends Model
{
    protected $table = 'personne';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nom', 'prenom', 'email'];
}
