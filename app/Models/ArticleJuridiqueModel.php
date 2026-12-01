<?php

namespace App\Models;

use CodeIgniter\Model;

class ArticleJuridiqueModel extends Model
{
    protected $table         = 'articles_juridiques';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [];
    protected $protectFields = true;
    protected $useTimestamps = false;
}
