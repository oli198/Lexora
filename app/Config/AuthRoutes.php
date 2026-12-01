<?php

namespace Config;

use CodeIgniter\Shield\Config\AuthRoutes as ShieldAuthRoutes;

class AuthRoutes extends ShieldAuthRoutes
{
    public function __construct()
    {
        parent::__construct();
        $this->routes['login'][1][4] = ['filter' => 'auth-rates'];
    }
}
