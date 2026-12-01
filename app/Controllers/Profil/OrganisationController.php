<?php

namespace App\Controllers\Profil;

use App\Controllers\BaseController;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class OrganisationController extends BaseController
{
    public function index(): string
    {
        $organizations = db_connect()->table('organisations o')
            ->select('o.*, om.droit')
            ->join('organisation_membres om', 'om.organisation_id = o.id')
            ->where('om.user_id', (int) auth()->id())
            ->where('o.deleted_at', null)
            ->orderBy('o.nom')
            ->get()->getResultArray();

        return view('organisations/index', [
            'title' => 'Mes organisations',
            'organizations' => $organizations,
        ]);
    }

    public function nouveau(): string
    {
        return $this->form(null);
    }

    public function creer(): RedirectResponse
    {
        $data = $this->validatedInput();
        if (isset($data['errors'])) {
            return redirect()->back()->withInput()->with('errors', $data['errors']);
        }

        $db = db_connect();
        $db->transStart();
        $db->table('organisations')->insert($data['values'] + [
            'cree_par' => (int) auth()->id(),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $organizationId = (int) $db->insertID();
        $db->table('organisation_membres')->insert([
            'organisation_id' => $organizationId,
            'user_id' => (int) auth()->id(),
            'droit' => 'gestion',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        (new Audit())->enregistrer('creation', 'organisation', $organizationId, null, null, $data['values']);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'La création de l’organisation a échoué.');
        }

        return redirect()->to(site_url('organisations'))->with('message', 'Organisation créée. Vous en êtes le gestionnaire.');
    }

    public function modifier(int $id): string
    {
        $this->requireRight($id, ['edition', 'gestion']);
        $record = db_connect()->table('organisations')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->form($record);
    }

    public function enregistrer(int $id): RedirectResponse
    {
        $this->requireRight($id, ['edition', 'gestion']);
        $record = db_connect()->table('organisations')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $data = $this->validatedInput();
        if (isset($data['errors'])) {
            return redirect()->back()->withInput()->with('errors', $data['errors']);
        }
        $db = db_connect();
        $db->transStart();
        $db->table('organisations')->where('id', $id)->update($data['values'] + ['updated_at' => date('Y-m-d H:i:s')]);
        (new Audit())->enregistrer('modification', 'organisation', $id, null, $record, array_merge($record, $data['values']));
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'La mise à jour et sa journalisation ont échoué.');
        }

        return redirect()->to(site_url('organisations'))->with('message', 'Organisation mise à jour.');
    }

    public function membres(int $id): string
    {
        $this->requireRight($id, ['lecture', 'edition', 'gestion']);
        $members = db_connect()->table('organisation_membres om')
            ->select('om.user_id, om.droit, u.username, i.secret AS email')
            ->join('users u', 'u.id = om.user_id')
            ->join('auth_identities i', "i.user_id = u.id AND i.type = 'email_password'", 'left')
            ->where('om.organisation_id', $id)->orderBy('u.username')
            ->get()->getResultArray();
        $organization = db_connect()->table('organisations')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($organization === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('organisations/membres', [
            'title' => 'Membres — ' . $organization['nom'],
            'organization' => $organization,
            'members' => $members,
            'canManage' => $this->right($id) === 'gestion',
        ]);
    }

    public function ajouterMembre(int $id): RedirectResponse
    {
        $this->requireRight($id, ['gestion']);
        $email = trim((string) $this->request->getPost('email'));
        $right = (string) $this->request->getPost('droit');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($right, ['lecture', 'edition', 'gestion'], true)) {
            return redirect()->back()->withInput()->with('error', 'Adresse e-mail ou droit invalide.');
        }
        $user = auth()->getProvider()->findByCredentials(['email' => $email]);
        if ($user === null) {
            return redirect()->back()->withInput()->with('error', 'Aucun compte existant ne correspond à cette adresse e-mail.');
        }
        $db = db_connect();
        $existing = $db->table('organisation_membres')->where('organisation_id', $id)->where('user_id', (int) $user->id)->get()->getRowArray();
        if ($existing !== null) {
            return redirect()->back()->withInput()->with('error', 'Cet utilisateur est déjà membre de l’organisation.');
        }
        $db->transStart();
        $db->table('organisation_membres')->insert([
            'organisation_id' => $id,
            'user_id' => (int) $user->id,
            'droit' => $right,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        (new Audit())->enregistrer('ajout_membre', 'organisation', $id, null, null, ['user_id' => (int) $user->id, 'droit' => $right]);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'L’ajout du membre et sa journalisation ont échoué.');
        }

        return redirect()->to(site_url('organisations/' . $id . '/membres'))->with('message', 'Membre ajouté.');
    }

    public function retirerMembre(int $id, int $userId): RedirectResponse
    {
        $this->requireRight($id, ['gestion']);
        $db = db_connect();
        $member = $db->table('organisation_membres')->where('organisation_id', $id)->where('user_id', $userId)->get()->getRowArray();
        if ($member === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($member['droit'] === 'gestion') {
            $managers = $db->table('organisation_membres')->where('organisation_id', $id)->where('droit', 'gestion')->countAllResults();
            if ($managers <= 1) {
                return redirect()->back()->with('error', 'Le dernier gestionnaire ne peut pas être retiré.');
            }
        }
        $db->transStart();
        $db->table('organisation_membres')->where('organisation_id', $id)->where('user_id', $userId)->delete();
        (new Audit())->enregistrer('retrait_membre', 'organisation', $id, null, $member, null);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Le retrait du membre et sa journalisation ont échoué.');
        }

        $destination = $userId === (int) auth()->id()
            ? site_url('organisations')
            : site_url('organisations/' . $id . '/membres');

        return redirect()->to($destination)->with('message', 'Membre retiré.');
    }

    public function supprimer(int $id): RedirectResponse
    {
        $this->requireRight($id, ['gestion']);
        $db = db_connect();
        $record = $db->table('organisations')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('organisations')->where('id', $id)->update(['deleted_at' => $now, 'updated_at' => $now]);
        (new Audit())->enregistrer('suppression_logique', 'organisation', $id, null, $record, ['deleted_at' => $now]);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'L’archivage et sa journalisation ont échoué.');
        }

        return redirect()->to(site_url('organisations'))->with('message', 'Organisation archivée. Aucune donnée n’a été supprimée physiquement.');
    }

    private function form(?array $record): string
    {
        return view('organisations/form', [
            'title' => $record === null ? 'Nouvelle organisation' : 'Modifier l’organisation',
            'organization' => $record,
            'juridictions' => db_connect()->table('juridictions')->orderBy('nom')->get()->getResultArray(),
        ]);
    }

    private function validatedInput(): array
    {
        $values = [
            'nom' => trim((string) $this->request->getPost('nom')),
            'forme_juridique' => trim((string) $this->request->getPost('forme_juridique')) ?: null,
            'secteur_activite' => trim((string) $this->request->getPost('secteur_activite')) ?: null,
            'adresse' => trim((string) $this->request->getPost('adresse')) ?: null,
            'juridiction_id' => filter_var($this->request->getPost('juridiction_id'), FILTER_VALIDATE_INT),
        ];
        $errors = [];
        if ($values['nom'] === '' || mb_strlen($values['nom']) > 190) {
            $errors['nom'] = 'Le nom est obligatoire et limité à 190 caractères.';
        }
        foreach (['forme_juridique' => 100, 'secteur_activite' => 150, 'adresse' => 255] as $field => $limit) {
            if ($values[$field] !== null && mb_strlen($values[$field]) > $limit) {
                $errors[$field] = 'Ce champ ne peut pas dépasser ' . $limit . ' caractères.';
            }
        }
        if ($values['juridiction_id'] === false || db_connect()->table('juridictions')->where('id', $values['juridiction_id'] ?: 0)->countAllResults() === 0) {
            $errors['juridiction_id'] = 'La juridiction sélectionnée est invalide.';
        }

        return $errors === [] ? ['values' => $values] : ['errors' => $errors];
    }

    private function right(int $id): ?string
    {
        $row = db_connect()->table('organisation_membres')
            ->where('organisation_id', $id)->where('user_id', (int) auth()->id())
            ->get()->getRowArray();

        return $row['droit'] ?? null;
    }

    private function requireRight(int $id, array $allowed): string
    {
        $organization = db_connect()->table('organisations')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        $right = $this->right($id);
        if ($organization === null || $right === null || ! in_array($right, $allowed, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $right;
    }
}
