<?php

namespace App\Controllers\Notifications;

use App\Controllers\BaseController;
use App\Models\NotificationModel;
use App\Models\PreferenceNotificationModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Exceptions\PageNotFoundException;

class NotificationController extends BaseController
{
    private const ALERT_TYPES = [
        'renouvellement',
        'expiration_licence',
        'tache',
        'document_manquant',
        'risque',
    ];

    public function index(): string
    {
        $userId = (int) auth()->id();
        $filter = (string) $this->request->getGet('etat');
        $model = model(NotificationModel::class);
        $unreadCount = $model->countUnread($userId);
        $model->where('user_id', $userId);

        if ($filter === 'lues') {
            $model->where('statut', 'lue');
        } elseif ($filter === 'non_lues') {
            $model->where('statut !=', 'lue');
        } else {
            $filter = 'toutes';
        }

        $notifications = $model->orderBy('created_at', 'DESC')
            ->paginate(15, 'notifications');

        return view('notifications/index', [
            'title' => 'Mes notifications',
            'notifications' => $notifications,
            'pager' => $model->pager,
            'filter' => $filter,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function marquerLue(int $id): RedirectResponse
    {
        $model = model(NotificationModel::class);
        $exists = $model->where('id', $id)->where('user_id', (int) auth()->id())->first();
        if ($exists === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model->markReadForUser($id, (int) auth()->id());

        return redirect()->to(site_url('notifications'))->with('message', 'Notification marquée comme lue.');
    }

    public function toutLire(): RedirectResponse
    {
        model(NotificationModel::class)->markAllReadForUser((int) auth()->id());

        return redirect()->to(site_url('notifications'))->with('message', 'Toutes vos notifications ont été marquées comme lues.');
    }

    public function preferences(): string
    {
        $model = model(PreferenceNotificationModel::class);
        $stored = $model->where('user_id', (int) auth()->id())->findAll();
        $preferences = [];
        foreach ($stored as $row) {
            $preferences[$row['type_alerte']] = $row;
        }

        return view('notifications/preferences', [
            'title' => 'Préférences de notification',
            'types' => self::ALERT_TYPES,
            'preferences' => $preferences,
        ]);
    }

    public function enregistrerPreferences(): RedirectResponse
    {
        $input = $this->request->getPost('preferences');
        if (! is_array($input)) {
            return redirect()->back()->withInput()->with('errors', ['preferences' => 'Les préférences reçues sont invalides.']);
        }

        $model = model(PreferenceNotificationModel::class);
        $db = db_connect();
        $userId = (int) auth()->id();
        $errors = [];
        $rows = [];
        foreach (self::ALERT_TYPES as $type) {
            $row = $input[$type] ?? null;
            if (! is_array($row)) {
                $errors[$type] = 'Une préférence est manquante.';
                continue;
            }

            $days = filter_var($row['jours_avant'] ?? null, FILTER_VALIDATE_INT);
            $channel = (string) ($row['canal'] ?? '');
            if ($days === false || $days < 0 || $days > 3650) {
                $errors[$type] = 'Le nombre de jours doit être compris entre 0 et 3650.';
            } elseif (! in_array($channel, ['interne', 'email', 'les_deux'], true)) {
                $errors[$type] = 'Le canal de notification sélectionné est invalide.';
            } else {
                $rows[] = [
                    'user_id' => $userId,
                    'type_alerte' => $type,
                    'jours_avant' => $days,
                    'canal' => $channel,
                    'actif' => isset($row['actif']) ? 1 : 0,
                ];
            }
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db->transStart();
        foreach ($rows as $row) {
            $existing = $db->table('preferences_notification')
                ->where('user_id', $userId)
                ->where('type_alerte', $row['type_alerte'])
                ->get()
                ->getRowArray();
            if ($existing === null) {
                $row['created_at'] = date('Y-m-d H:i:s');
                $row['updated_at'] = $row['created_at'];
                $db->table('preferences_notification')->insert($row);
            } else {
                $db->table('preferences_notification')->where('id', $existing['id'])->update([
                    'jours_avant' => $row['jours_avant'],
                    'canal' => $row['canal'],
                    'actif' => $row['actif'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer les préférences.');
        }

        return redirect()->to(site_url('notifications/preferences'))->with('message', 'Préférences enregistrées.');
    }
}
