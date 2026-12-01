<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Dossiers extends BaseController
{
    public function index()
    {
        $dossiers = db_connect()->table('dossiers')
            ->where('proprietaire_id', auth()->user()->id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('dossiers/index', ['title' => 'Mes dossiers', 'dossiers' => $dossiers]);
    }

    public function create()
    {
        $juridictions = db_connect()->table('juridictions')->orderBy('nom')->get()->getResultArray();

        return view('dossiers/create', ['title' => 'Créer un dossier', 'juridictions' => $juridictions]);
    }

    public function store()
    {
        $rules = [
            'nom'            => 'required|max_length[190]',
            'juridiction_id' => 'required|is_natural_no_zero',
            'description'    => 'permit_empty|max_length[10000]',
            'nature_creations' => 'permit_empty|max_length[255]',
            'objectifs'      => 'permit_empty|max_length[10000]',
            'secteur_activite' => 'permit_empty|max_length[150]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        $userId = (int) auth()->user()->id;
        $now = date('Y-m-d H:i:s');
        $data = [
            'reference'        => 'LX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5))),
            'proprietaire_id'  => $userId,
            'organisation_id'  => null,
            'juridiction_id'   => (int) $this->request->getPost('juridiction_id'),
            'nom'              => trim((string) $this->request->getPost('nom')),
            'description'      => trim((string) $this->request->getPost('description')),
            'nature_creations' => trim((string) $this->request->getPost('nature_creations')),
            'objectifs'        => trim((string) $this->request->getPost('objectifs')),
            'secteur_activite' => trim((string) $this->request->getPost('secteur_activite')),
            'statut'           => 'brouillon',
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $db->transException(true)->transStart();
        if (! $db->table('dossiers')->insert($data)) {
            throw new RuntimeException('La création du dossier a échoué.');
        }
        $dossierId = (int) $db->insertID();
        $db->table('dossier_historique_statuts')->insert([
            'dossier_id'      => $dossierId,
            'ancien_statut'   => null,
            'nouveau_statut'  => 'brouillon',
            'motif'           => 'Création du dossier',
            'change_par'      => $userId,
            'date_changement' => $now,
        ]);
        $db->transComplete();

        (new Audit())->enregistrer('creation', 'dossier', $dossierId, $dossierId, null, [
            'reference' => $data['reference'],
            'nom'       => $data['nom'],
            'statut'    => $data['statut'],
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}"))->with('success', 'Dossier créé.');
    }

    public function show(int $id)
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($id);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $actifs = $db->table('actifs')
            ->where('dossier_id', $id)
            ->where('deleted_at', null)
            ->orderBy('id')
            ->get()
            ->getResultArray();
        $categories = $db->table('categories_actifs')
            ->where('actif', 1)
            ->orderBy('ordre')
            ->get()
            ->getResultArray();

        return view('dossiers/show', [
            'title'      => $dossier['nom'],
            'dossier'    => $dossier,
            'actifs'     => $actifs,
            'categories' => $categories,
        ]);
    }

    public function storeActif(int $dossierId)
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($dossierId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate([
            'nom'          => 'required|max_length[190]',
            'categorie_id' => 'required|is_natural_no_zero',
            'description'  => 'permit_empty|max_length[10000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'dossier_id'                => $dossierId,
            'categorie_id'              => (int) $this->request->getPost('categorie_id'),
            'nom'                       => trim((string) $this->request->getPost('nom')),
            'description'               => trim((string) $this->request->getPost('description')),
            'niveau_confidentialite'    => 'standard',
            'precision_date'            => 'inconnue',
            'statut_publication'        => 'inconnu',
            'created_at'                => date('Y-m-d H:i:s'),
            'updated_at'                => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        if (! $db->table('categories_actifs')->where(['id' => $data['categorie_id'], 'actif' => 1])->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Catégorie d’actif invalide.');
        }
        if (! $db->table('actifs')->insert($data)) {
            throw new RuntimeException('La création de l’actif a échoué.');
        }

        $actifId = (int) $db->insertID();
        (new Audit())->enregistrer('creation', 'actif', $actifId, $dossierId, null, [
            'nom' => $data['nom'],
            'categorie_id' => $data['categorie_id'],
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}"))->with('success', 'Actif ajouté au dossier.');
    }
}
