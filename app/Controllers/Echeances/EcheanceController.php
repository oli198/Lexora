<?php

namespace App\Controllers\Echeances;

use App\Controllers\BaseController;
use App\Libraries\AccesDossier;
use App\Libraries\Audit;
use App\Libraries\Notifications\GenerateurNotifications;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/**
 * Échéances d'un dossier : liste, création, marquage « réalisée ».
 *
 * Une échéance créée ici est « interne recommandée » (les délais légaux exigent un article
 * juridique vérifié et ne sont pas saisis à la main). Si elle tombe dans les 30 prochains jours
 * ou est déjà dépassée, sa notification est créée immédiatement : aucune commande à lancer.
 */
class EcheanceController extends BaseController
{
    /** @var array<string, string> */
    private const TYPES = [
        'renouvellement'     => 'Renouvellement',
        'annuite'            => 'Annuité',
        'expiration_contrat' => 'Expiration d’un contrat',
        'expiration_licence' => 'Expiration d’une licence',
        'usage_marque'       => 'Obligation d’usage d’une marque',
        'tache'              => 'Tâche à réaliser',
        'autre'              => 'Autre',
    ];

    /** @var array<string, array{0: string, 1: string}> libellé et icône */
    private const STATUTS = [
        'a_venir'   => ['À venir', '⏳'],
        'notifiee'  => ['Notifiée', '🔔'],
        'depassee'  => ['Dépassée', '⚠'],
        'realisee'  => ['Réalisée', '✓'],
        'annulee'   => ['Annulée', '✕'],
    ];

    public function index(int $dossierId): string
    {
        $dossier = $this->dossierDeLUtilisateur($dossierId);
        $db      = db_connect();

        $echeances = $db->table('echeances e')
            ->select('e.*, a.nom AS actif_nom')
            ->join('actifs a', 'a.id = e.actif_id AND a.dossier_id = e.dossier_id', 'left')
            ->where('e.dossier_id', $dossierId)
            ->orderBy('e.date_echeance', 'ASC')
            ->orderBy('e.id', 'ASC')
            ->get()
            ->getResultArray();

        $actifs = $db->table('actifs')
            ->select('id, nom')
            ->where('dossier_id', $dossierId)
            ->where('deleted_at', null)
            ->orderBy('nom')
            ->get()
            ->getResultArray();

        return view('echeances/index', [
            'title'     => 'Échéances — ' . $dossier['nom'],
            'dossier'   => $dossier,
            'echeances' => $echeances,
            'actifs'    => $actifs,
            'types'     => self::TYPES,
            'statuts'   => self::STATUTS,
            'horizon'   => GenerateurNotifications::HORIZON_JOURS,
        ]);
    }

    public function store(int $dossierId)
    {
        $dossier = $this->dossierDeLUtilisateur($dossierId);
        $db      = db_connect();

        $regles = [
            'libelle'        => 'required|max_length[190]',
            'type_echeance'  => 'required|in_list[' . implode(',', array_keys(self::TYPES)) . ']',
            'date_echeance'  => 'required|valid_date[Y-m-d]',
            'actif_id'       => 'permit_empty|is_natural_no_zero',
        ];
        $messages = [
            'libelle'       => ['required' => 'Le libellé est obligatoire.', 'max_length' => 'Le libellé ne doit pas dépasser 190 caractères.'],
            'type_echeance' => ['required' => 'Choisissez un type d’échéance.', 'in_list' => 'Le type d’échéance choisi n’est pas valide.'],
            'date_echeance' => ['required' => 'La date est obligatoire.', 'valid_date' => 'La date doit être valide (jour/mois/année).'],
            'actif_id'      => ['is_natural_no_zero' => 'L’actif choisi n’est pas valide.'],
        ];

        if (! $this->validate($regles, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $date = (string) $this->request->getPost('date_echeance');
        if ($date < '2000-01-01' || $date > '2100-12-31') {
            return redirect()->back()->withInput()->with('errors', ['date_echeance' => 'La date doit être comprise entre 2000 et 2100.']);
        }

        $actifId = $this->request->getPost('actif_id');
        $actifId = ($actifId === null || $actifId === '') ? null : (int) $actifId;
        if ($actifId !== null) {
            $existe = $db->table('actifs')
                ->where(['id' => $actifId, 'dossier_id' => $dossierId, 'deleted_at' => null])
                ->countAllResults() > 0;
            if (! $existe) {
                return redirect()->back()->withInput()->with('errors', ['actif_id' => 'L’actif choisi n’appartient pas à ce dossier.']);
            }
        }

        $maintenant = date('Y-m-d H:i:s');
        $donnees    = [
            'dossier_id'    => $dossierId,
            'actif_id'      => $actifId,
            'nature'        => 'interne_recommandee',
            'type_echeance' => (string) $this->request->getPost('type_echeance'),
            'libelle'       => trim((string) $this->request->getPost('libelle')),
            'date_echeance' => $date,
            'statut'        => 'a_venir',
            'created_at'    => $maintenant,
            'updated_at'    => $maintenant,
        ];

        $db->transException(true)->transStart();
        if (! $db->table('echeances')->insert($donnees)) {
            throw new RuntimeException('L’échéance n’a pas pu être enregistrée.');
        }
        $echeanceId = (int) $db->insertID();

        $donnees['id'] = $echeanceId;
        $notifiee      = (new GenerateurNotifications($db))->pourEcheance($donnees, (int) $dossier['proprietaire_id']);
        $db->transComplete();

        (new Audit())->enregistrer('creation', 'echeance', $echeanceId, $dossierId, null, [
            'libelle'       => $donnees['libelle'],
            'type_echeance' => $donnees['type_echeance'],
            'date_echeance' => $donnees['date_echeance'],
        ]);

        $message = 'L’échéance a été enregistrée.';
        if ($notifiee) {
            $message .= ' Une notification a été créée : consultez la page Notifications.';
        }

        return redirect()->to(site_url("dossiers/{$dossierId}/echeances"))->with('success', $message);
    }

    public function realiser(int $dossierId, int $echeanceId)
    {
        $this->dossierDeLUtilisateur($dossierId);
        $db = db_connect();

        $echeance = $db->table('echeances')->where(['id' => $echeanceId, 'dossier_id' => $dossierId])->get()->getRowArray();
        if ($echeance === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (in_array($echeance['statut'], ['a_venir', 'notifiee', 'depassee'], true)) {
            $db->table('echeances')->where('id', $echeanceId)->update([
                'statut'     => 'realisee',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            (new Audit())->enregistrer('changement_statut', 'echeance', $echeanceId, $dossierId, ['statut' => $echeance['statut']], ['statut' => 'realisee']);
        }

        return redirect()->to(site_url("dossiers/{$dossierId}/echeances"))->with('success', 'L’échéance a été marquée comme réalisée.');
    }

    /**
     * Un dossier d'autrui ou inexistant donne une 404.
     *
     * @return array<string, mixed>
     */
    private function dossierDeLUtilisateur(int $dossierId): array
    {
        $dossier = (new AccesDossier())->trouverDossierProprietaire($dossierId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $dossier;
    }
}
