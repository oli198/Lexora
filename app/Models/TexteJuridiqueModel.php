<?php

namespace App\Models;

use CodeIgniter\Model;

class TexteJuridiqueModel extends Model
{
    protected $table         = 'textes_juridiques';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [];
    protected $protectFields = true;
    protected $useTimestamps = false;
}
