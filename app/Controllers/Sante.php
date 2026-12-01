<?php

namespace App\Controllers;

use CodeIgniter\Database\Exceptions\DatabaseException;

class Sante extends BaseController
{
    public function index()
    {
        try {
            db_connect()->query('SELECT 1');
        } catch (DatabaseException $exception) {
            log_message('error', 'Contrôle de santé de la base de données en échec : {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response
                ->setJSON(['statut' => 'indisponible'])
                ->setStatusCode(503);
        }

        return $this->response->setJSON(['statut' => 'ok']);
    }
}
