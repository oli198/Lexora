<?php

namespace App\Models;

use CodeIgniter\Model;

class OrganisationModel extends Model
{
    protected $table         = 'organisations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nom', 'forme_juridique', 'secteur_activite', 'adresse', 'juridiction_id', 'cree_par', 'deleted_at'];
    protected $useTimestamps = true;
}
