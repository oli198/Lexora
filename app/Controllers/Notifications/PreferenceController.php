<?php

namespace App\Controllers\Notifications;

use App\Controllers\BaseController;
use App\Libraries\Audit;

/** T4 : préférences de notification de l'utilisateur connecté (alerte, délai, canal). */
class PreferenceController extends BaseController
{
    /** @var array<string, string> */
    private const ALERTES = [
        'renouvellement'     => 'Renouvellements et annuités',
        'expiration_licence' => 'Expirations de licences et de contrats',
        'tache'              => 'Tâches à réaliser',
        'document_manquant'  => 'Documents manquants',
        'risque'             => 'Risques élevés',
    ];

    /** @var array<string, string> */
    private const CANAUX = [
        'interne'   => 'Dans l’application',
        'email'     => 'Par e-mail',
        'les_deux'  => 'Application et e-mail',
    ];

    public function index(): string
    {
        $userId = (int) auth()->user()->id;
        $lignes = db_connect()->table('preferences_notification')->where('user_id', $userId)->get()->getResultArray();
        $prefs  = [];
        foreach ($lignes as $l) {
            $prefs[$l['type_alerte']] = $l;
        }

        return view('notifications/preferences', [
            'title'   => 'Préférences de notification',
            'alertes' => self::ALERTES,
            'canaux'  => self::CANAUX,
            'prefs'   => $prefs,
        ]);
    }

    public function enregistrer()
    {
        $userId = (int) auth()->user()->id;
        $db     = db_connect();
        $post   = (array) $this->request->getPost('pref');
        $erreurs = [];
        $a_ecrire = [];

        foreach (self::ALERTES as $type => $libelle) {
            $l     = (array) ($post[$type] ?? []);
            $actif = isset($l['actif']) ? 1 : 0;
            $jours = $l['jours_avant'] ?? '';
            $canal = (string) ($l['canal'] ?? 'interne');

            if (! ctype_digit((string) $jours) || (int) $jours < 1 || (int) $jours > 365) {
                $erreurs[$type . '_j'] = $libelle . ' : le délai doit être un nombre de jours entre 1 et 365.';
            }
            if (! isset(self::CANAUX[$canal])) {
                $erreurs[$type . '_c'] = $libelle . ' : le canal choisi n’est pas valide.';
            }
            $a_ecrire[$type] = ['actif' => $actif, 'jours_avant' => (int) $jours, 'canal' => $canal];
        }

        if ($erreurs !== []) {
            return redirect()->back()->withInput()->with('errors', $erreurs);
        }

        $avant = [];
        foreach ($db->table('preferences_notification')->where('user_id', $userId)->get()->getResultArray() as $l) {
            $avant[$l['type_alerte']] = $l;
        }

        $maintenant = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();
        foreach ($a_ecrire as $type => $v) {
            if (isset($avant[$type])) {
                $db->table('preferences_notification')->where('id', $avant[$type]['id'])->update($v + ['updated_at' => $maintenant]);
            } else {
                $db->table('preferences_notification')->insert($v + ['user_id' => $userId, 'type_alerte' => $type, 'created_at' => $maintenant, 'updated_at' => $maintenant]);
            }
        }
        $db->transComplete();

        (new Audit())->enregistrer('modification', 'preferences_notification', $userId, null, $avant === [] ? null : $avant, $a_ecrire);

        return redirect()->to(site_url('notifications/preferences'))->with('success', 'Vos préférences ont été enregistrées.');
    }
}
