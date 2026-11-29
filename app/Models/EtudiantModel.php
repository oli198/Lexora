<?php

namespace App\Models;

use CodeIgniter\Model;

class EtudiantModel extends Model
{
    protected $table = 'Etudiant';
    protected $primaryKey = 'id';
    protected $allowedFields = ['matricule', 'nom', 'prenom', 'email', 'filiere', 'niveau'];
}
