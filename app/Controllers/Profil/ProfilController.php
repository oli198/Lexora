<?php

namespace App\Controllers\Profil;

use App\Controllers\BaseController;
use App\Libraries\Audit;
use App\Models\ProfilModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProfilController extends BaseController
{
    private const TYPES = [
        'entrepreneur', 'startup', 'pme', 'grande_entreprise', 'developpeur',
        'artiste', 'createur_contenu', 'designer', 'inventeur', 'producteur',
        'juriste', 'autre',
    ];

    public function index(): string
    {
        $db = db_connect();
        $userId = (int) auth()->id();
        $profile = model(ProfilModel::class)->where('user_id', $userId)->first();

        return view('profil/index', [
            'title' => 'Mon profil',
            'profile' => $profile,
            'types' => self::TYPES,
            'juridictions' => $db->table('juridictions')->orderBy('nom')->get()->getResultArray(),
        ]);
    }

    public function enregistrer(): RedirectResponse
    {
        $userId = (int) auth()->id();
        $model = model(ProfilModel::class);
        $existing = $model->where('user_id', $userId)->first();
        $data = [
            'type_profil' => trim((string) $this->request->getPost('type_profil')),
            'nom' => trim((string) $this->request->getPost('nom')),
            'prenom' => trim((string) $this->request->getPost('prenom')),
            'telephone' => trim((string) $this->request->getPost('telephone')) ?: null,
            'secteur_activite' => trim((string) $this->request->getPost('secteur_activite')) ?: null,
            'juridiction_id' => filter_var($this->request->getPost('juridiction_id'), FILTER_VALIDATE_INT),
            'langue' => strtolower(trim((string) $this->request->getPost('langue'))),
        ];
        $errors = [];
        if (! in_array($data['type_profil'], self::TYPES, true)) {
            $errors['type_profil'] = 'Le type de profil est invalide.';
        }
        foreach (['nom' => 100, 'prenom' => 100, 'telephone' => 30, 'secteur_activite' => 150] as $field => $limit) {
            if ($field === 'nom' || $field === 'prenom') {
                if ($data[$field] === '' || mb_strlen($data[$field]) > $limit) {
                    $errors[$field] = 'Ce champ est obligatoire et ne peut pas dépasser ' . $limit . ' caractères.';
                }
            } elseif ($data[$field] !== null && mb_strlen($data[$field]) > $limit) {
                $errors[$field] = 'Ce champ ne peut pas dépasser ' . $limit . ' caractères.';
            }
        }
        if (! in_array($data['langue'], ['fr', 'mg', 'en'], true)) {
            $errors['langue'] = 'La langue doit être fr, mg ou en.';
        }
        $validJurisdiction = db_connect()->table('juridictions')
            ->where('id', $data['juridiction_id'] ?: 0)->countAllResults() > 0;
        if (! $validJurisdiction) {
            $errors['juridiction_id'] = 'La juridiction sélectionnée est invalide.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $audit = new Audit();
        $db = db_connect();
        $db->transStart();
        if ($existing === null) {
            $data['user_id'] = $userId;
            $saved = $model->insert($data);
            if ($saved === false) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer le profil.');
            }
            $audit->enregistrer('creation', 'profil', (int) $model->getInsertID(), null, null, $data);
        } else {
            if (! $model->update($existing['id'], $data)) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Impossible de mettre à jour le profil.');
            }
            $audit->enregistrer('modification', 'profil', (int) $existing['id'], null, $existing, $data);
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'La sauvegarde du profil et de son journal a échoué.');
        }

        return redirect()->to(site_url('profil'))->with('message', 'Profil enregistré.');
    }
}
