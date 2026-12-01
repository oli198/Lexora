<?php

namespace App\Controllers\Pages;

use App\Controllers\BaseController;

class Pages extends BaseController
{
    public function aPropos()
    {
        return view('pages/a_propos', ['title' => 'À propos de LEXORA']);
    }

    public function limites()
    {
        return view('pages/limites', ['title' => 'Limites de LEXORA']);
    }

    public function aide()
    {
        return view('pages/aide', ['title' => 'Aide et parcours']);
    }
}
