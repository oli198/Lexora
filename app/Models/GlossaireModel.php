<?php

namespace App\Models;

use CodeIgniter\Model;

class GlossaireModel extends Model
{
    protected $table         = 'glossaire';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [];
    protected $protectFields = true;
    protected $useTimestamps = false;
}
