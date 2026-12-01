<?php

namespace App\Models;

use CodeIgniter\Model;

class OrganisationMembreModel extends Model
{
    protected $table         = 'organisation_membres';
    protected $primaryKey    = 'organisation_id';
    protected $returnType    = 'array';
    protected $allowedFields = ['organisation_id', 'user_id', 'droit'];
    protected $useTimestamps = true;
}
