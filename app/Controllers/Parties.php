<?php

namespace App\Controllers;

use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class Parties extends BaseController
{
    public function index(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        $parties = $db->table('parties')->where('dossier_id', $dossierId)->where('deleted_at', null)->orderBy('nom')->get()->getResultArray();
        $actifs = $db->table('actifs')->where('dossier_id', $dossierId)->where('deleted_at', null)->orderBy('nom')->get()->getResultArray();
        $roles = $db->table('roles_parties')->orderBy('libelle')->get()->getResultArray();
        $liens = $db->table('actif_parties')->where('dossier_id', $dossierId)->get()->getResultArray();

        return view('parties/index', [
            'title' => 'Parties et titularité',
            'dossierId' => $dossierId,
            'parties' => $parties,
            'actifs' => $actifs,
            'roles' => $roles,
            'liens' => $liens,
        ]);
    }

    public function store(int $dossierId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate([
            'type_partie' => 'required|in_list[physique,morale]',
            'nom'         => 'required|max_length[190]',
            'prenom'      => 'permit_empty|max_length[100]',
            'email'       => 'permit_empty|valid_email|max_length[190]',
            'telephone'   => 'permit_empty|max_length[30]',
            'adresse'     => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'dossier_id' => $dossierId,
            'type_partie' => $this->request->getPost('type_partie'),
            'nom' => trim((string) $this->request->getPost('nom')),
            'prenom' => trim((string) $this->request->getPost('prenom')),
            'email' => trim((string) $this->request->getPost('email')),
            'telephone' => trim((string) $this->request->getPost('telephone')),
            'adresse' => trim((string) $this->request->getPost('adresse')),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        if (! $db->table('parties')->insert($data)) {
            throw new RuntimeException('La création de la partie a échoué.');
        }

        $partieId = (int) $db->insertID();
        (new Audit())->enregistrer('creation', 'partie', $partieId, $dossierId, null, [
            'nom' => $data['nom'],
            'type_partie' => $data['type_partie'],
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/parties"))->with('success', 'Partie ajoutée.');
    }

    public function lier(int $dossierId, int $actifId)
    {
        if ((new AccesDossier())->trouverDossierProprietaire($dossierId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate([
            'partie_id'   => 'required|is_natural_no_zero',
            'role_id'     => 'required|is_natural_no_zero',
            'lien_emploi' => 'required|in_list[salarie,prestataire,independant,collaboration,aucun,inconnu]',
            'observations' => 'permit_empty|max_length[5000]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        $partieId = (int) $this->request->getPost('partie_id');
        $roleId = (int) $this->request->getPost('role_id');
        if (! $db->table('actifs')->where(['id' => $actifId, 'dossier_id' => $dossierId])->countAllResults()
            || ! $db->table('parties')->where(['id' => $partieId, 'dossier_id' => $dossierId])->countAllResults()
            || ! $db->table('roles_parties')->where('id', $roleId)->countAllResults()
        ) {
            return redirect()->back()->withInput()->with('error', 'Actif, partie ou rôle invalide.');
        }

        $data = [
            'dossier_id' => $dossierId,
            'actif_id' => $actifId,
            'partie_id' => $partieId,
            'role_id' => $roleId,
            'lien_emploi' => $this->request->getPost('lien_emploi'),
            'contrat_id' => null,
            'observations' => trim((string) $this->request->getPost('observations')),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (! $db->table('actif_parties')->insert($data)) {
            throw new RuntimeException('Le rattachement de la partie à l’actif a échoué.');
        }

        (new Audit())->enregistrer('titularite_liee', 'actif', $actifId, $dossierId, null, [
            'partie_id' => $partieId,
            'role_id' => $roleId,
            'lien_emploi' => $data['lien_emploi'],
        ]);

        return redirect()->to(site_url("dossiers/{$dossierId}/parties"))->with('success', 'Titularité enregistrée.');
    }
}
