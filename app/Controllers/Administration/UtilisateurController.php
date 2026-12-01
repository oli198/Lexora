<?php

namespace App\Controllers\Administration;

use App\Controllers\BaseController;
use App\Libraries\Audit;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class UtilisateurController extends BaseController
{
    private const GROUPS = ['admin', 'juriste', 'utilisateur'];

    public function index(): string
    {
        $db = db_connect();
        $rows = $db->table('users u')
            ->select('u.id, u.username, u.active, i.secret AS email, g.group')
            ->join('auth_identities i', "i.user_id = u.id AND i.type = 'email_password'", 'left')
            ->join('auth_groups_users g', 'g.user_id = u.id', 'left')
            ->where('u.deleted_at', null)
            ->orderBy('u.id')
            ->get()->getResultArray();

        return view('administration/utilisateurs/index', [
            'title' => 'Gestion des utilisateurs',
            'users' => $rows,
        ]);
    }

    public function show(int $id): string
    {
        $user = auth()->getProvider()->findById($id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('administration/utilisateurs/show', [
            'title' => 'Compte utilisateur',
            'account' => $user,
            'groups' => self::GROUPS,
            'currentGroup' => $this->groupFor($id),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $provider = auth()->getProvider();
        $user = $provider->findById($id);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $group = (string) $this->request->getPost('group');
        $active = (string) $this->request->getPost('active');
        if (! in_array($group, self::GROUPS, true) || ! in_array($active, ['0', '1'], true)) {
            return redirect()->back()->withInput()->with('error', 'Groupe ou état de compte invalide.');
        }

        $actingUser = auth()->user();
        $isSelf = (int) $actingUser->id === $id;
        if ($isSelf && ($group !== 'admin' || $active !== '1')) {
            return redirect()->back()->withInput()->with('error', 'Vous ne pouvez ni retirer votre propre groupe admin ni désactiver votre compte.');
        }

        $old = ['group' => $this->groupFor($id), 'active' => (int) $user->active];
        $db = db_connect();
        $db->transStart();
        $user->syncGroups($group);
        if ($active === '1') {
            $user->activate();
        } else {
            $user->deactivate();
        }
        $new = ['group' => $group, 'active' => (int) $active];
        (new Audit())->enregistrer('modification', 'utilisateur', $id, null, $old, $new);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'La mise à jour et sa journalisation ont échoué.');
        }

        return redirect()->to(site_url('admin/utilisateurs/' . $id))->with('message', 'Compte mis à jour.');
    }

    private function groupFor(int $userId): string
    {
        $row = db_connect()->table('auth_groups_users')->where('user_id', $userId)->get()->getRowArray();

        return (string) ($row['group'] ?? '');
    }
}
