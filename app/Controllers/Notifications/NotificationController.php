<?php

namespace App\Controllers\Notifications;

use App\Controllers\BaseController;
use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * T2 : liste des notifications de l'utilisateur connecté, marquage comme lues.
 *
 * Ce contrôleur ne crée aucune notification (génération : O9, commande lexora:notifications).
 */
class NotificationController extends BaseController
{
    protected $helpers = ['notifications'];

    private const PAR_PAGE = 10;

    public function index(): string
    {
        $userId = (int) auth()->id();
        $filtre = $this->filtreValide($this->request->getGet('filtre'));
        $model  = new NotificationModel();

        $notifications = $model->pourUtilisateur($userId, $filtre)->paginate(self::PAR_PAGE);
        $pager         = $model->pager;

        $totaux = [];
        foreach (NotificationModel::FILTRES as $nom) {
            $totaux[$nom] = $model->compter($userId, $nom);
        }

        return view('notifications/index', [
            'title'         => 'Notifications',
            'notifications' => $notifications,
            'pager'         => $pager,
            'filtre'        => $filtre,
            'totaux'        => $totaux,
        ]);
    }

    /** Ouvre une notification : la marque comme lue puis mène à l'élément concerné. */
    public function ouvrir(int $id)
    {
        $userId       = (int) auth()->id();
        $model        = new NotificationModel();
        $notification = $model->trouverPourUtilisateur($id, $userId);
        if ($notification === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model->marquerLue($id, $userId);

        if (! empty($notification['dossier_id'])) {
            $suite = ! empty($notification['echeance_id']) ? 'echeances' : '';
            return redirect()->to(site_url('dossiers/' . (int) $notification['dossier_id'] . ($suite !== '' ? '/' . $suite : '')));
        }

        return redirect()->to(site_url('notifications'));
    }

    public function marquerLue(int $id)
    {
        $userId = (int) auth()->id();
        $model  = new NotificationModel();

        // Une notification d'autrui ou inexistante donne une 404.
        if ($model->trouverPourUtilisateur($id, $userId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model->marquerLue($id, $userId);

        return redirect()->to($this->urlRetour())->with('success', 'La notification a été marquée comme lue.');
    }

    public function toutLire()
    {
        $nombre = (new NotificationModel())->toutMarquerLues((int) auth()->id());

        $message = match (true) {
            $nombre === 0 => 'Aucune notification non lue.',
            $nombre === 1 => '1 notification a été marquée comme lue.',
            default       => $nombre . ' notifications ont été marquées comme lues.',
        };

        return redirect()->to($this->urlRetour())->with('success', $message);
    }

    private function filtreValide(mixed $valeur): string
    {
        return is_string($valeur) && in_array($valeur, NotificationModel::FILTRES, true) ? $valeur : 'toutes';
    }

    /**
     * Retour vers la liste en conservant le filtre choisi (valeur contrôlée, jamais une URL libre).
     */
    private function urlRetour(): string
    {
        $filtre = $this->filtreValide($this->request->getPost('filtre'));

        return site_url('notifications') . ($filtre === 'toutes' ? '' : '?filtre=' . $filtre);
    }
}
